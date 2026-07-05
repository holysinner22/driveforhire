<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/BookingController.php';

Auth::requireRole('customer');

$userId    = Auth::id();
$bookingId = (int)get('id', get('booking_id', 0));
$booking   = BookingController::getById($bookingId);

if (!$booking || $booking['customer_id'] !== $userId) {
    flash('Booking not found.', 'danger');
    redirect(APP_URL . '/customer/bookings.php');
}

// Payment can be submitted if booking status is 'awaiting_payment'
// Or if payment status is 'rejected' (in which case they re-upload)
$isReupload = false;
$payment = null;
$isFinal = (get('type') === 'final' || get('payment_type') === 'final');

if ($booking['payment_status'] === 'rejected' && $booking['payment_id']) {
    $isReupload = true;
    $payment = db()->fetchOne("SELECT * FROM payments WHERE id=?", [$booking['payment_id']]);
} elseif ($booking['status'] !== 'awaiting_payment' && !($isFinal && $booking['booking_type'] === 'vehicle_only' && in_array($booking['status'], ['confirmed','assigned','in_progress']))) {
    flash('This booking does not require payment at this time.', 'info');
    redirect(APP_URL . '/customer/booking-detail.php?id=' . $bookingId);
}

$activePage = 'bookings';
$pageTitle  = "Submit Payment — DriveForHire";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/admin.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/booking.css" rel="stylesheet">
</head>
<body class="admin-body">
<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/customer-sidebar.php'; ?>
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="btn btn-link text-dark p-0 me-3 d-lg-none" onclick="document.getElementById('customerSidebar').classList.toggle('open');document.getElementById('custSidebarOverlay').classList.toggle('active');">
                <i class="fa-solid fa-bars fa-lg"></i>
            </button>
            <div class="topbar-title">
                <h1 class="h5 mb-0 fw-bold"><?= $isReupload ? 'Re-upload Payment Proof' : 'Submit Payment' ?></h1>
                <small class="text-muted">Booking Ref: <?= e($booking['booking_ref']) ?></small>
            </div>
            <div class="ms-auto d-flex gap-2">
                <a href="<?= APP_URL ?>/customer/booking-detail.php?id=<?= $bookingId ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="fa-solid fa-arrow-left me-1"></i>Back
                </a>
            </div>
        </header>

        <div class="admin-content">
            <?= renderFlash() ?>

            <!-- Rejection Alert -->
            <?php if ($isReupload && !empty($payment['rejection_reason'])): ?>
            <div class="alert alert-danger d-flex align-items-center mb-4" role="alert">
                <i class="fa-solid fa-triangle-exclamation fa-lg me-2"></i>
                <div>
                    <strong>Previous Payment Rejected:</strong> <?= e($payment['rejection_reason']) ?><br>
                    <small>Please review the details and upload a valid proof of payment.</small>
                </div>
            </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Payment details and upload form -->
                <div class="col-lg-7">
                    <div class="p-4 rounded-xl border bg-white shadow-sm mb-4">
                        <h5 class="fw-bold mb-4 text-navy">
                            <i class="fa-solid fa-file-invoice-dollar me-2 text-warning"></i>Payment Form
                        </h5>

                        <form method="POST" action="<?= APP_URL ?>/api/payments.php" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="<?= $isReupload ? 'reupload' : 'pay' ?>">
                            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                            <input type="hidden" name="booking_id" value="<?= $bookingId ?>">
                            <?php if ($isReupload): ?>
                            <input type="hidden" name="payment_id" value="<?= $payment['id'] ?>">
                            <?php endif; ?>

                            <!-- Payment Method Toggle -->
                            <div class="mb-4">
                                <label class="form-label fw-bold">Select Payment Method</label>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <input type="radio" class="btn-check" name="payment_method" id="pay_bank" value="bank_transfer" checked autocomplete="off">
                                        <label class="btn btn-outline-navy w-100 py-3 d-flex flex-column align-items-center justify-content-center" for="pay_bank">
                                            <i class="fa-solid fa-building-columns fa-2x mb-2"></i>
                                            <span class="fw-bold">Bank Transfer</span>
                                        </label>
                                    </div>
                                    <div class="col-md-6">
                                        <input type="radio" class="btn-check" name="payment_method" id="pay_cheque" value="cheque" autocomplete="off">
                                        <label class="btn btn-outline-navy w-100 py-3 d-flex flex-column align-items-center justify-content-center" for="pay_cheque">
                                            <i class="fa-solid fa-money-check fa-2x mb-2"></i>
                                            <span class="fw-bold">Cheque Payment</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Common details -->
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label" id="lbl_bank_name">Bank Name *</label>
                                        <input type="text" name="bank_name" class="form-control" required placeholder="e.g. CRDB Bank, NMB Bank" value="<?= e($payment['bank_name'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label" id="lbl_account_name">Sender Account Name *</label>
                                        <input type="text" name="account_name" class="form-control" required placeholder="e.g. John Doe, Corporate Ltd" value="<?= e($payment['account_name'] ?? '') ?>">
                                    </div>
                                </div>
                            </div>

                            <!-- Bank Transfer fields -->
                            <div id="section_bank_transfer">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Sender Account Number *</label>
                                            <input type="text" name="account_number" id="inp_account_number" class="form-control" required placeholder="e.g. 015XXXXXXXX" value="<?= e($payment['account_number'] ?? '') ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Transaction Reference Number *</label>
                                            <input type="text" name="reference_no" id="inp_reference_no" class="form-control" required placeholder="e.g. TXN1039872" value="<?= e($payment['reference_no'] ?? '') ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Cheque fields -->
                            <div id="section_cheque" style="display:none;">
                                <div class="mb-3">
                                    <label class="form-label">Cheque Number *</label>
                                    <input type="text" name="cheque_number" id="inp_cheque_number" class="form-control" placeholder="e.g. CHQ003984" value="<?= e($payment['cheque_number'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- Date and upload -->
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Payment Date *</label>
                                        <input type="date" name="payment_date" class="form-control" required value="<?= e($payment['payment_date'] ?? date('Y-m-d')) ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Upload Proof *</label>
                                        <input type="file" name="payment_proof" class="form-control" required accept="image/*,application/pdf">
                                        <small class="text-muted">Allowed: Image (PNG, JPG, JPEG) or PDF. Max: 5MB</small>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold text-white mt-3" style="background:#1a365d;">
                                <i class="fa-solid fa-paper-plane me-1"></i>Submit Payment Details
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Bank Instructions & Summary -->
                <div class="col-lg-5">
                    <!-- Bill Summary -->
                    <div class="p-4 rounded-xl border bg-white shadow-sm mb-4">
                        <h5 class="fw-bold mb-3 text-navy">Booking Summary</h5>
                        <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                            <span class="text-muted">Booking Reference</span>
                            <span class="fw-bold"><?= e($booking['booking_ref']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                            <span class="text-muted">Service Type</span>
                            <span><?= bookingTypeLabel($booking['booking_type']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                            <span class="text-muted">Travel Date</span>
                            <span><?= formatDate($booking['travel_date']) ?></span>
                        </div>
                        <?php 
                        $amountDue = $booking['total_amount'];
                        $isVehicleOnly = ($booking['booking_type'] === 'vehicle_only');
                        if ($isVehicleOnly) {
                            $amountDue = $booking['total_amount'] / 2;
                        }
                        ?>
                        <?php if ($isVehicleOnly): ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Total Rental Cost</span>
                            <span><?= formatCurrency((float)$booking['total_amount']) ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between mt-3 text-navy">
                            <h5 class="fw-bold"><?= $isVehicleOnly ? ($isFinal ? 'Remaining Amount (50%)' : 'Deposit Due Now (50%)') : 'Total Amount Due' ?></h5>
                            <h5 class="fw-bold"><?= formatCurrency((float)$amountDue) ?></h5>
                        </div>
                    </div>

                    <!-- Payment instructions -->
                    <div class="p-4 rounded-xl border bg-white shadow-sm text-navy" style="background:rgba(26,54,93,0.02);">
                        <h5 class="fw-bold mb-3 text-navy"><i class="fa-solid fa-bank me-2 text-warning"></i>Corporate Account Info</h5>
                        <p class="small text-muted">Please transfer the total amount due to one of our corporate bank accounts or present a cheque at our corporate offices in Dar es Salaam.</p>
                        
                        <div class="mb-4">
                            <h6 class="fw-bold text-navy mb-1">CRDB Bank PLC</h6>
                            <div class="small">
                                <strong>Account Name:</strong> DriveForHire Transport Ltd<br>
                                <strong>Account Number:</strong> 0150-3882-99100<br>
                                <strong>Branch:</strong> Tower Branch, Dar es Salaam
                            </div>
                        </div>

                        <div class="mb-4">
                            <h6 class="fw-bold text-navy mb-1">NMB Bank PLC</h6>
                            <div class="small">
                                <strong>Account Name:</strong> DriveForHire Transport Ltd<br>
                                <strong>Account Number:</strong> 2201-9988-33451<br>
                                <strong>Branch:</strong> Oysterbay Branch, Dar es Salaam
                            </div>
                        </div>

                        <div class="alert alert-warning small mb-0 d-flex align-items-start gap-2">
                            <i class="fa-solid fa-info-circle mt-1" style="flex-shrink:0;"></i>
                            <div>Your booking will be confirmed immediately after our accounts team verifies your transfer reference or cheque deposit proof. Verification usually takes less than 2 hours during business hours.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const isTransfer = this.value === 'bank_transfer';
        document.getElementById('section_bank_transfer').style.display = isTransfer ? 'block' : 'none';
        document.getElementById('section_cheque').style.display = isTransfer ? 'none' : 'block';

        const acctNo = document.getElementById('inp_account_number');
        const refNo = document.getElementById('inp_reference_no');
        const chqNo = document.getElementById('inp_cheque_number');

        if (isTransfer) {
            acctNo.setAttribute('required', '');
            refNo.setAttribute('required', '');
            chqNo.removeAttribute('required');
        } else {
            acctNo.removeAttribute('required');
            refNo.removeAttribute('required');
            chqNo.setAttribute('required', '');
        }
    });
});
</script>
</body>
</html>
