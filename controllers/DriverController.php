<?php
/**
 * DriveForHire - DriverController
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

class DriverController {

    public static function getDriverByUserId(int $userId): ?array {
        return db()->fetchOne(
            "SELECT d.*, da.is_available, da.current_location
             FROM drivers d LEFT JOIN driver_availability da ON da.driver_id=d.id
             WHERE d.user_id=?",
            [$userId]
        );
    }

    public static function getAssignedBookings(int $driverId, int $page = 1, string $status = ''): array {
        $where  = "WHERE bs.driver_id=?";
        $params = [$driverId];
        if ($status) { $where .= " AND b.status=?"; $params[] = $status; }
        $sql = "SELECT b.*, bs.vip_required, bs.security_escort, bs.accepted_by_driver,
                       bs.assigned_at, bs.started_at, bs.completed_at,
                       v.make, v.model, v.registration_no,
                       up.full_name AS customer_name, u.email AS customer_email
                FROM booking_services bs
                JOIN bookings b ON b.id=bs.booking_id
                LEFT JOIN vehicles v ON v.id=bs.vehicle_id
                JOIN users u ON u.id=b.customer_id
                LEFT JOIN user_profiles up ON up.user_id=u.id
                {$where} ORDER BY b.travel_date DESC, b.travel_time DESC";
        return db()->paginate($sql, $params, $page, 10);
    }

    public static function updateAvailability(int $driverId, string $status, string $location = ''): bool {
        $allowed = ['available','busy','offline','vacation'];
        if (!in_array($status, $allowed)) return false;
        return (bool)db()->execute(
            "UPDATE driver_availability SET is_available=?, current_location=?, last_location_update=NOW() WHERE driver_id=?",
            [$status, $location, $driverId]
        );
    }

    public static function acceptBooking(int $bookingId, int $driverId): array {
        $bs = db()->fetchOne("SELECT * FROM booking_services WHERE booking_id=? AND driver_id=?", [$bookingId, $driverId]);
        if (!$bs) return ['success' => false, 'message' => 'Assignment not found.'];
        db()->execute("UPDATE booking_services SET accepted_by_driver=1 WHERE booking_id=?", [$bookingId]);
        return ['success' => true];
    }

    public static function startTrip(int $bookingId, int $driverId): array {
        $bs = db()->fetchOne(
            "SELECT bs.*, b.status FROM booking_services bs JOIN bookings b ON b.id=bs.booking_id WHERE bs.booking_id=? AND bs.driver_id=?",
            [$bookingId, $driverId]
        );
        if (!$bs || $bs['status'] !== 'assigned') return ['success' => false, 'message' => 'Trip cannot be started.'];
        db()->execute("UPDATE booking_services SET started_at=NOW() WHERE booking_id=?", [$bookingId]);
        db()->execute("UPDATE bookings SET status='in_progress', updated_at=NOW() WHERE id=?", [$bookingId]);
        db()->execute("UPDATE driver_availability SET is_available='busy' WHERE driver_id=?", [$driverId]);
        $booking = db()->fetchOne("SELECT * FROM bookings WHERE id=?", [$bookingId]);
        Notification::tripStarted($booking['customer_id'], $booking['booking_ref'], $bookingId);
        return ['success' => true];
    }

    public static function completeTrip(int $bookingId, int $driverId): array {
        $bs = db()->fetchOne(
            "SELECT bs.*, b.status, b.customer_id, b.booking_ref FROM booking_services bs JOIN bookings b ON b.id=bs.booking_id WHERE bs.booking_id=? AND bs.driver_id=?",
            [$bookingId, $driverId]
        );
        if (!$bs || $bs['status'] !== 'in_progress') return ['success' => false, 'message' => 'Trip cannot be completed.'];
        db()->execute("UPDATE booking_services SET completed_at=NOW() WHERE booking_id=?", [$bookingId]);
        db()->execute("UPDATE bookings SET status='completed', updated_at=NOW() WHERE id=?", [$bookingId]);
        db()->execute("UPDATE driver_availability SET is_available='available' WHERE driver_id=?", [$driverId]);
        db()->execute("UPDATE drivers SET total_trips=total_trips+1 WHERE id=?", [$driverId]);
        Notification::tripCompleted($bs['customer_id'], $bs['booking_ref'], $bookingId);
        return ['success' => true];
    }

    public static function getEarnings(int $driverId): array {
        $rows = db()->fetchAll(
            "SELECT MONTH(b.travel_date) AS month, YEAR(b.travel_date) AS year,
                    COUNT(*) AS trips,
                    SUM(b.total_amount * 0.20) AS earnings
             FROM booking_services bs
             JOIN bookings b ON b.id=bs.booking_id
             WHERE bs.driver_id=? AND b.status='completed' AND b.travel_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
             GROUP BY YEAR(b.travel_date), MONTH(b.travel_date) ORDER BY year, month",
            [$driverId]
        );
        $total = db()->fetchColumn(
            "SELECT COALESCE(SUM(b.total_amount * 0.20),0) FROM booking_services bs
             JOIN bookings b ON b.id=bs.booking_id WHERE bs.driver_id=? AND b.status='completed'",
            [$driverId]
        );
        return ['monthly' => $rows, 'total' => (float)$total];
    }

    public static function getRatings(int $driverId, int $page = 1): array {
        $sql = "SELECT r.*, b.booking_ref, b.travel_date, up.full_name AS reviewer_name
                FROM ratings r JOIN bookings b ON b.id=r.booking_id
                LEFT JOIN user_profiles up ON up.user_id=r.reviewer_id
                WHERE r.driver_id=? ORDER BY r.created_at DESC";
        return db()->paginate($sql, [$driverId], $page, 10);
    }

    public static function updateProfile(int $driverId, int $userId, array $data): array {
        $errors = [];
        if (strlen($data['full_name']??'') < 2) $errors[] = 'Full name required.';
        if (!Security::validatePhone($data['phone']??''))  $errors[] = 'Invalid phone.';
        if ($errors) return ['success' => false, 'errors' => $errors];

        $picPath = null;
        if (!empty($_FILES['profile_pic']['tmp_name'])) {
            $fileErrors = Security::validateUpload($_FILES['profile_pic'], ALLOWED_IMAGE_TYPES, 2*1024*1024);
            if ($fileErrors) return ['success' => false, 'errors' => $fileErrors];
            $picPath = Security::moveUpload($_FILES['profile_pic'], 'profiles', 'driver_' . $driverId);
        }

        db()->execute(
            "UPDATE drivers SET full_name=?, phone=?, address=?, nationality=? WHERE id=?",
            [$data['full_name'], $data['phone'], $data['address']??'', $data['nationality']??'', $driverId]
        );

        $upd = "UPDATE user_profiles SET full_name=?, phone=?";
        $params = [$data['full_name'], $data['phone']];
        if ($picPath) { $upd .= ", profile_pic=?"; $params[] = $picPath; }
        $upd .= " WHERE user_id=?"; $params[] = $userId;
        db()->execute($upd, $params);
        if ($picPath) $_SESSION['profile_pic'] = $picPath;
        return ['success' => true];
    }
}
