<?php
/**
 * DriveForHire - PaymentController
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/BookingController.php';

class PaymentController {

    // ── Submit Payment ────────────────────────────────────────────────────────
    public static function submit(int $bookingId, int $customerId): array {
        $errors  = [];
        $booking = db()->fetchOne("SELECT * FROM bookings WHERE id=? AND customer_id=?", [$bookingId, $customerId]);
        $isSecondPayment = false;
        if ($booking && $booking['booking_type'] === 'vehicle_only' && in_array($booking['status'], ['confirmed', 'assigned', 'in_progress'])) {
            $paymentCount = (int)db()->fetchColumn("SELECT COUNT(*) FROM payments WHERE booking_id = ? AND payment_status != 'rejected'", [$bookingId]);
            if ($paymentCount < 2) {
                $isSecondPayment = true;
            }
        }

        if (!$booking || ($booking['status'] !== 'awaiting_payment' && !$isSecondPayment)) {
            return ['success' => false, 'errors' => ['Invalid booking or payment not applicable.']];
        }

        $method = post('payment_method');
        if (!in_array($method, ['bank_transfer','cheque'])) {
            return ['success' => false, 'errors' => ['Invalid payment method.']];
        }

        $bankName   = Security::clean(post('bank_name',''));
        $acctName   = Security::clean(post('account_name',''));
        $acctNo     = Security::clean(post('account_number',''));
        $refNo      = Security::clean(post('reference_no',''));
        $chequeNo   = Security::clean(post('cheque_number',''));
        $payDate    = post('payment_date','');
        $amount     = $booking['booking_type'] === 'vehicle_only' ? (float)$booking['total_amount'] / 2 : (float)$booking['total_amount'];

        if ($method === 'bank_transfer') {
            if (!$bankName) $errors[] = 'Bank name is required.';
            if (!$acctName) $errors[] = 'Account name is required.';
            if (!$acctNo)   $errors[] = 'Account number is required.';
            if (!$refNo)    $errors[] = 'Reference number is required.';
        } else {
            if (!$chequeNo) $errors[] = 'Cheque number is required.';
            if (!$bankName) $errors[] = 'Bank name is required.';
            if (!$acctName) $errors[] = 'Account name is required.';
        }

        if (!$payDate)        $errors[] = 'Payment date is required.';
        if (empty($_FILES['payment_proof']['tmp_name'])) $errors[] = 'Payment proof file is required.';

        if ($errors) return ['success' => false, 'errors' => $errors];

        // Validate file
        $fileErrors = Security::validateUpload($_FILES['payment_proof'], ALLOWED_DOC_TYPES);
        if ($fileErrors) return ['success' => false, 'errors' => $fileErrors];

        try {
            db()->beginTransaction();

            // Save payment record
            $paymentId = db()->insert(
                "INSERT INTO payments (booking_id, payment_method, amount, payment_status, bank_name, account_name,
                 account_number, reference_no, cheque_number, payment_date, created_at)
                 VALUES (?,?,?,?,?,?,?,?,?,?,NOW())",
                [$bookingId, $method, $amount, 'pending', $bankName, $acctName, $acctNo, $refNo, $chequeNo, $payDate]
            );

            // Move proof file
            $proofPath = Security::moveUpload($_FILES['payment_proof'], 'payment-proofs', 'proof_' . $bookingId);
            if ($proofPath) {
                db()->execute(
                    "INSERT INTO payment_proofs (payment_id, proof_file_path, uploaded_at) VALUES (?,?,NOW())",
                    [$paymentId, $proofPath]
                );
                db()->execute("UPDATE payments SET payment_status='uploaded' WHERE id=?", [$paymentId]);
            }

            // Update booking
            if (!$isSecondPayment) {
                db()->execute("UPDATE bookings SET status='payment_verification', updated_at=NOW() WHERE id=?", [$bookingId]);
            }

            // Generate invoice if not exists
            $invoice = db()->fetchOne("SELECT id FROM invoices WHERE booking_id=?", [$bookingId]);
            if (!$invoice) {
                BookingController::generateInvoice($bookingId);
            }
            // Link payment to invoice
            db()->execute("UPDATE invoices SET payment_id=? WHERE booking_id=?", [$paymentId, $bookingId]);

            db()->commit();

            // Notify
            Notification::send($customerId, 'Payment Submitted',
                "Your payment proof for booking <strong>{$booking['booking_ref']}</strong> has been submitted for verification.",
                'info', $bookingId
            );

            return ['success' => true, 'payment_id' => $paymentId];
        } catch (Exception $e) {
            db()->rollback();
            error_log('Payment submit error: ' . $e->getMessage());
            return ['success' => false, 'errors' => ['Payment submission failed. Please try again.']];
        }
    }

    // ── Re-upload Proof ────────────────────────────────────────────────────────
    public static function reUploadProof(int $paymentId, int $customerId): array {
        $payment = db()->fetchOne(
            "SELECT p.*, b.customer_id, b.booking_ref, b.id AS booking_id FROM payments p
             JOIN bookings b ON b.id=p.booking_id
             WHERE p.id=? AND b.customer_id=?",
            [$paymentId, $customerId]
        );
        if (!$payment || $payment['payment_status'] !== 'rejected') {
            return ['success' => false, 'errors' => ['Cannot re-upload at this time.']];
        }

        if (empty($_FILES['payment_proof']['tmp_name'])) return ['success' => false, 'errors' => ['Proof file is required.']];
        $fileErrors = Security::validateUpload($_FILES['payment_proof'], ALLOWED_DOC_TYPES);
        if ($fileErrors) return ['success' => false, 'errors' => $fileErrors];

        $proofPath = Security::moveUpload($_FILES['payment_proof'], 'payment-proofs', 'proof_reup_' . $paymentId);
        if (!$proofPath) return ['success' => false, 'errors' => ['File upload failed.']];

        db()->execute("INSERT INTO payment_proofs (payment_id, proof_file_path, uploaded_at) VALUES (?,?,NOW())", [$paymentId, $proofPath]);
        db()->execute("UPDATE payments SET payment_status='uploaded', rejection_reason=NULL WHERE id=?", [$paymentId]);
        db()->execute("UPDATE bookings SET status='payment_verification', updated_at=NOW() WHERE id=?", [$payment['booking_id']]);

        return ['success' => true];
    }

    // ── Admin: Verify Payment ─────────────────────────────────────────────────
    public static function verify(int $paymentId, int $adminId, string $notes = ''): array {
        $payment = db()->fetchOne(
            "SELECT p.*, b.customer_id, b.booking_ref, b.id AS booking_id, b.booking_type, b.status AS booking_status
             FROM payments p JOIN bookings b ON b.id=p.booking_id WHERE p.id=?",
            [$paymentId]
        );
        if (!$payment) return ['success' => false, 'message' => 'Payment not found.'];

        db()->execute(
            "UPDATE payments SET payment_status='verified', verification_notes=?, verified_by=?, verified_at=NOW() WHERE id=?",
            [$notes, $adminId, $paymentId]
        );
        if ($payment['booking_status'] === 'payment_verification') {
            db()->execute("UPDATE bookings SET status='confirmed', updated_at=NOW() WHERE id=?", [$payment['booking_id']]);
        }

        $isFullyPaid = true;
        if ($payment['booking_type'] === 'vehicle_only') {
            $verifiedCount = (int)db()->fetchColumn("SELECT COUNT(*) FROM payments WHERE booking_id = ? AND payment_status = 'verified'", [$payment['booking_id']]);
            if ($verifiedCount < 2) {
                $isFullyPaid = false;
            }
        }

        if ($isFullyPaid) {
            db()->execute("UPDATE invoices SET status='paid' WHERE booking_id=?", [$payment['booking_id']]);
        }

        $customer = db()->fetchOne("SELECT u.email, up.full_name FROM users u LEFT JOIN user_profiles up ON up.user_id=u.id WHERE u.id=?", [$payment['customer_id']]);
        Notification::paymentVerified($payment['customer_id'], $payment['booking_ref'], $payment['booking_id']);
        if ($customer) Mailer::paymentStatus($customer['email'], $customer['full_name']??'', $payment['booking_ref'], 'verified');

        // Create Escrow Payment Record
        $platformFeeRate = defined('PLATFORM_FEE_RATE') ? PLATFORM_FEE_RATE : 0.10; // 10% default
        $amount = (float)$payment['amount'];
        $platformFee = $amount * $platformFeeRate;
        $sellerAmount = $amount - $platformFee;

        db()->execute(
            "INSERT INTO escrow_payments (booking_id, payment_id, total_amount, platform_fee, seller_amount, status, created_at)
             VALUES (?, ?, ?, ?, ?, 'held', NOW())",
            [$payment['booking_id'], $paymentId, $amount, $platformFee, $sellerAmount]
        );

        db()->execute(
            "INSERT INTO activity_logs (user_id, action, description, ip_address, created_at) VALUES (?,?,?,?,NOW())",
            [$adminId, 'verify_payment', "Verified payment {$paymentId} for {$payment['booking_ref']} and funds moved to escrow.", $_SERVER['REMOTE_ADDR']??'']
        );

        return ['success' => true];
    }

    // ── Admin: Reject Payment ─────────────────────────────────────────────────
    public static function reject(int $paymentId, int $adminId, string $reason): array {
        if (!$reason) return ['success' => false, 'message' => 'Rejection reason is required.'];

        $payment = db()->fetchOne(
            "SELECT p.*, b.customer_id, b.booking_ref, b.id AS booking_id
             FROM payments p JOIN bookings b ON b.id=p.booking_id WHERE p.id=?",
            [$paymentId]
        );
        if (!$payment) return ['success' => false, 'message' => 'Payment not found.'];

        db()->execute(
            "UPDATE payments SET payment_status='rejected', rejection_reason=?, verified_by=?, verified_at=NOW() WHERE id=?",
            [$reason, $adminId, $paymentId]
        );
        db()->execute("UPDATE bookings SET status='awaiting_payment', updated_at=NOW() WHERE id=?", [$payment['booking_id']]);

        $customer = db()->fetchOne("SELECT u.email, up.full_name FROM users u LEFT JOIN user_profiles up ON up.user_id=u.id WHERE u.id=?", [$payment['customer_id']]);
        Notification::paymentRejected($payment['customer_id'], $payment['booking_ref'], $reason, $payment['booking_id']);
        if ($customer) Mailer::paymentStatus($customer['email'], $customer['full_name']??'', $payment['booking_ref'], 'rejected', $reason);

        return ['success' => true];
    }

    // ── Get Pending Payments (Admin) ──────────────────────────────────────────
    public static function getPending(int $page = 1, array $filters = []): array {
        $where  = "WHERE p.payment_status IN ('uploaded','pending')";
        $params = [];
        if (!empty($filters['method'])) { $where .= " AND p.payment_method=?"; $params[] = $filters['method']; }
        if (!empty($filters['date_from'])) { $where .= " AND p.payment_date>=?"; $params[] = $filters['date_from']; }
        if (!empty($filters['date_to']))   { $where .= " AND p.payment_date<=?"; $params[] = $filters['date_to']; }

        $sql = "SELECT p.*, b.booking_ref, b.status AS booking_status, b.total_amount,
                       up.full_name AS customer_name, u.email AS customer_email,
                       pp.proof_file_path
                FROM payments p
                JOIN bookings b ON b.id=p.booking_id
                JOIN users u ON u.id=b.customer_id
                LEFT JOIN user_profiles up ON up.user_id=u.id
                LEFT JOIN payment_proofs pp ON pp.payment_id=p.id
                {$where} ORDER BY p.created_at DESC";
        return db()->paginate($sql, $params, $page, 15);
    }
}
