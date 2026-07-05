<?php
/**
 * DriveForHire - BookingController
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

class BookingController {

    // ── Create Booking ─────────────────────────────────────────────────────────
    public static function create(int $customerId): array {
        $errors = [];
        $type   = post('booking_type');

        if (!in_array($type, ['driver_only','vehicle_only','driver_vehicle'])) {
            return ['success' => false, 'errors' => ['Invalid booking type.']];
        }

        // Common fields
        $fullName   = Security::clean(post('full_name'));
        $phone      = Security::clean(post('phone'));
        $email      = Security::sanitizeEmail(post('email'));
        $org        = Security::clean(post('organization',''));
        $pickup     = Security::clean(post('pickup_location'));
        $dest       = Security::clean(post('destination'));
        $date       = post('travel_date');
        $time       = post('travel_time');
        $duration   = Security::sanitizeInt(post('duration_hours', 1));
        $durationType = Security::clean(post('duration_type', 'hours'));
        if (!in_array($durationType, ['hours', 'days'])) {
            $durationType = 'hours';
        }
        $passengers = Security::sanitizeInt(post('passenger_count', 1));
        $notes      = Security::clean(post('special_instructions',''));

        // Validation
        if (strlen($fullName) < 2) $errors[] = 'Full name is required.';
        if (!Security::validatePhone($phone)) $errors[] = 'Invalid phone number.';
        if (!Security::validateEmail($email)) $errors[] = 'Invalid email.';
        if ($type === 'driver_vehicle') {
            if (strlen($pickup) < 3)   $errors[] = 'Pickup location is required.';
            if (strlen($dest) < 3)     $errors[] = 'Destination is required.';
        } else {
            $pickup = 'N/A';
            $dest   = 'N/A';
        }
        if (!$date || !Security::validateDate($date)) $errors[] = 'Valid travel date is required.';
        if (strtotime($date) < strtotime('today'))    $errors[] = 'Travel date cannot be in the past.';
        if (!$time)                 $errors[] = 'Travel time is required.';
        
        if ($durationType === 'days') {
            if ($duration < 1) $errors[] = 'Duration must be at least 1 day.';
        } else {
            if ($duration < 1) $errors[] = 'Duration must be at least 1 hour.';
        }
        if ($passengers < 1)        $errors[] = 'Passenger count must be at least 1.';

        if ($errors) return ['success' => false, 'errors' => $errors];

        // Calculate amount
        $vipRequired = post('vip_required','no') === 'yes' || post('vip_requirement','no') === 'yes';
        $amounts     = calculateBookingAmount([
            'duration_hours' => $duration,
            'duration_type'  => $durationType,
            'vip_required'   => $vipRequired ? 'yes' : 'no'
        ]);

        try {
            db()->beginTransaction();

            $ref = self::generateUniqueRef();
            $bookingId = db()->insert(
                "INSERT INTO bookings (booking_ref, customer_id, booking_type, full_name, phone, email, organization,
                 pickup_location, destination, travel_date, travel_time, duration_hours, duration_type, passenger_count,
                 special_instructions, status, total_amount, created_at)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'pending',?,NOW())",
                [$ref, $customerId, $type, $fullName, $phone, $email, $org,
                 $pickup, $dest, $date, $time, $duration, $durationType, $passengers, $notes, $amounts['total']]
            );

            // Booking services
            $vipInt    = $vipRequired ? 1 : 0;
            $secEscort = post('security_escort','no') === 'yes' ? 1 : 0;
            $genderPref= post('driver_gender_preference','no_preference');
            db()->execute(
                "INSERT INTO booking_services (booking_id, driver_gender_preference, vip_required, security_escort)
                 VALUES (?,?,?,?)",
                [$bookingId, $genderPref, $vipInt, $secEscort]
            );

            // Type-specific details
            if ($type === 'driver_only') {
                db()->execute(
                    "INSERT INTO booking_driver_only_details (booking_id, vehicle_type_owned, driver_gender_selected, vip_service, preferred_language)
                     VALUES (?,?,?,?,?)",
                    [$bookingId, Security::clean(post('vehicle_type_owned','')), $genderPref, $vipInt, Security::clean(post('preferred_language',''))]
                );
            } elseif ($type === 'vehicle_only') {
                db()->execute(
                    "INSERT INTO booking_vehicle_only_details (booking_id, vehicle_category, dropoff_location, special_requirements)
                     VALUES (?,?,?,?)",
                    [$bookingId, Security::clean(post('vehicle_category','')), Security::clean(post('dropoff_location','')), Security::clean(post('special_requirements',''))]
                );
            } elseif ($type === 'driver_vehicle') {
                db()->execute(
                    "INSERT INTO booking_driver_vehicle_details (booking_id, vehicle_category, security_escort, special_occasion, additional_notes)
                     VALUES (?,?,?,?,?)",
                    [$bookingId, Security::clean(post('vehicle_category','')), $secEscort, Security::clean(post('special_occasion','')), Security::clean(post('additional_notes',''))]
                );
            }

            db()->commit();

            // Notification
            Notification::send($customerId, 'Booking Received', "Your booking <strong>{$ref}</strong> has been received.", 'info', $bookingId);

            return ['success' => true, 'booking_id' => $bookingId, 'booking_ref' => $ref, 'amount' => $amounts];
        } catch (Exception $e) {
            db()->rollback();
            error_log('Booking create error: ' . $e->getMessage());
            return ['success' => false, 'errors' => ['Booking failed. Please try again.']];
        }
    }

    // ── Get Booking ───────────────────────────────────────────────────────────
    public static function getById(int $id): ?array {
        return db()->fetchOne(
            "SELECT b.*, bs.driver_id, bs.vehicle_id, bs.vip_required, bs.security_escort,
                    bs.accepted_by_driver, bs.assigned_at, bs.started_at, bs.completed_at,
                    d.full_name AS driver_name, d.phone AS driver_phone, d.rating AS driver_rating,
                    v.make, v.model, v.registration_no, v.color,
                    p.id AS payment_id, p.payment_method, p.payment_status, p.amount AS payment_amount,
                    i.id AS invoice_id, i.invoice_no, i.total_amount AS invoice_total
             FROM bookings b
             LEFT JOIN booking_services bs ON bs.booking_id = b.id
             LEFT JOIN drivers d ON d.id = bs.driver_id
             LEFT JOIN vehicles v ON v.id = bs.vehicle_id
             LEFT JOIN payments p ON p.booking_id = b.id
             LEFT JOIN invoices i ON i.booking_id = b.id
             WHERE b.id = ?",
            [$id]
        );
    }

    // ── Update Status ─────────────────────────────────────────────────────────
    public static function updateStatus(int $bookingId, string $newStatus, string $reason = ''): bool {
        $allowed = ['pending','awaiting_payment','payment_verification','confirmed','assigned','in_progress','completed','cancelled'];
        if (!in_array($newStatus, $allowed)) return false;

        $extra = '';
        $params = [$newStatus, $bookingId];
        if ($newStatus === 'cancelled' && $reason) {
            $extra = ', cancellation_reason=?, cancelled_at=NOW()';
            array_splice($params, 1, 0, [$reason]);
        }

        return (bool)db()->execute(
            "UPDATE bookings SET status=?, updated_at=NOW(){$extra} WHERE id=?",
            $newStatus === 'cancelled' && $reason
                ? [$newStatus, $reason, $bookingId]
                : [$newStatus, $bookingId]
        );
    }

    // ── Proceed to Payment ────────────────────────────────────────────────────
    public static function proceedToPayment(int $bookingId, int $customerId): bool {
        $booking = db()->fetchOne("SELECT * FROM bookings WHERE id=? AND customer_id=?", [$bookingId, $customerId]);
        if (!$booking || $booking['status'] !== 'pending') return false;
        return self::updateStatus($bookingId, 'awaiting_payment');
    }

    // ── Cancel Booking ────────────────────────────────────────────────────────
    public static function cancel(int $bookingId, int $customerId, string $reason): array {
        $booking = db()->fetchOne("SELECT * FROM bookings WHERE id=? AND customer_id=?", [$bookingId, $customerId]);
        if (!$booking) return ['success' => false, 'message' => 'Booking not found.'];
        $cancellable = ['pending','awaiting_payment','payment_verification'];
        if (!in_array($booking['status'], $cancellable)) {
            return ['success' => false, 'message' => 'This booking cannot be cancelled.'];
        }
        db()->execute(
            "UPDATE bookings SET status='cancelled', cancellation_reason=?, cancelled_at=NOW() WHERE id=?",
            [$reason, $bookingId]
        );
        return ['success' => true];
    }

    // ── Customer Bookings ─────────────────────────────────────────────────────
    public static function getCustomerBookings(int $customerId, int $page = 1, string $status = ''): array {
        $where  = "WHERE b.customer_id=?";
        $params = [$customerId];
        if ($status) { $where .= " AND b.status=?"; $params[] = $status; }
        $sql = "SELECT b.*, MAX(p.payment_status) AS payment_status, MAX(i.invoice_no) AS invoice_no
                FROM bookings b
                LEFT JOIN payments p ON p.booking_id=b.id
                LEFT JOIN invoices i ON i.booking_id=b.id
                {$where} GROUP BY b.id ORDER BY b.created_at DESC";
        return db()->paginate($sql, $params, $page, 10);
    }


    // ── Generate Invoice ──────────────────────────────────────────────────────
    public static function generateInvoice(int $bookingId): ?array {
        $existing = db()->fetchOne("SELECT * FROM invoices WHERE booking_id=?", [$bookingId]);
        if ($existing) return $existing;

        $booking = self::getById($bookingId);
        if (!$booking) return null;

        $invoiceNo = generateInvoiceNo();
        $subtotal  = $booking['total_amount'] / (1 + TAX_RATE);
        $tax       = $booking['total_amount'] - $subtotal;
        $dueDate   = date('Y-m-d', strtotime('+7 days'));

        $invoiceId = db()->insert(
            "INSERT INTO invoices (invoice_no, booking_id, issue_date, due_date, subtotal, tax, total_amount, status)
             VALUES (?,?,NOW(),?,?,?,?,'sent')",
            [$invoiceNo, $bookingId, $dueDate, round($subtotal, 2), round($tax, 2), $booking['total_amount']]
        );

        return db()->fetchOne("SELECT * FROM invoices WHERE id=?", [$invoiceId]);
    }

    // ── Admin: Assign Driver & Vehicle ────────────────────────────────────────
    public static function assignResources(int $bookingId, ?int $driverId, ?int $vehicleId, int $adminId): array {
        $booking = self::getById($bookingId);
        if (!$booking) return ['success' => false, 'message' => 'Booking not found.'];
        if (!in_array($booking['status'], ['confirmed','assigned'])) {
            return ['success' => false, 'message' => 'Can only assign to confirmed bookings.'];
        }
        // Conflict check
        if ($driverId) {
            $conflict = db()->fetchOne(
                "SELECT b.booking_ref FROM booking_services bs
                 JOIN bookings b ON b.id=bs.booking_id
                 WHERE bs.driver_id=? AND b.status IN ('assigned','in_progress')
                 AND b.id!=? AND b.travel_date=?",
                [$driverId, $bookingId, $booking['travel_date']]
            );
            if ($conflict) return ['success' => false, 'message' => "Driver already assigned to {$conflict['booking_ref']} on that date."];
        }

        db()->execute(
            "UPDATE booking_services SET driver_id=?, vehicle_id=?, assigned_at=NOW() WHERE booking_id=?",
            [$driverId, $vehicleId, $bookingId]
        );
        db()->execute("UPDATE bookings SET status='assigned', updated_at=NOW() WHERE id=?", [$bookingId]);

        if ($driverId) {
            $driver = db()->fetchOne("SELECT * FROM drivers WHERE id=?", [$driverId]);
            Notification::bookingAssignedToDriver($driver['user_id'], $booking['booking_ref'], $bookingId);
            Notification::driverAssigned($booking['customer_id'], $booking['booking_ref'], $driver['full_name'], $bookingId);
        }

        db()->execute(
            "INSERT INTO activity_logs (user_id, action, description, ip_address, created_at) VALUES (?,?,?,?,NOW())",
            [$adminId, 'assign_booking', "Assigned driver={$driverId}/vehicle={$vehicleId} to booking {$booking['booking_ref']}", $_SERVER['REMOTE_ADDR']??'']
        );

        return ['success' => true];
    }

    private static function generateUniqueRef(): string {
        do {
            $ref = generateBookingRef();
        } while (db()->fetchOne("SELECT id FROM bookings WHERE booking_ref=?", [$ref]));
        return $ref;
    }
}
