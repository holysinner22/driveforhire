<?php
/**
 * DriveForHire - CustomerController
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

class CustomerController {

    public static function getDashboardStats(int $userId): array {
        return [
            'total_bookings'    => db()->fetchColumn("SELECT COUNT(*) FROM bookings WHERE customer_id=?", [$userId]),
            'active_bookings'   => db()->fetchColumn("SELECT COUNT(*) FROM bookings WHERE customer_id=? AND status IN ('confirmed','assigned','in_progress')", [$userId]),
            'completed_trips'   => db()->fetchColumn("SELECT COUNT(*) FROM bookings WHERE customer_id=? AND status='completed'", [$userId]),
            'pending_payments'  => db()->fetchColumn("SELECT COUNT(*) FROM bookings WHERE customer_id=? AND status IN ('awaiting_payment','payment_verification')", [$userId]),
        ];
    }

    public static function getUpcomingBookings(int $userId, int $limit = 5): array {
        return db()->fetchAll(
            "SELECT b.*, p.payment_status FROM bookings b
             LEFT JOIN payments p ON p.booking_id=b.id
             WHERE b.customer_id=? AND b.travel_date >= CURDATE() AND b.status NOT IN ('cancelled','completed')
             ORDER BY b.travel_date ASC, b.travel_time ASC LIMIT ?",
            [$userId, $limit]
        );
    }

    public static function getRecentActivity(int $userId, int $limit = 8): array {
        return db()->fetchAll(
            "SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT ?",
            [$userId, $limit]
        );
    }

    public static function updateProfile(int $userId, array $data): array {
        $errors = [];
        if (strlen($data['full_name']??'') < 2) $errors[] = 'Full name is required.';
        if (!Security::validatePhone($data['phone']??''))  $errors[] = 'Invalid phone number.';

        $picPath = null;
        if (!empty($_FILES['profile_pic']['tmp_name'])) {
            $fErr = Security::validateUpload($_FILES['profile_pic'], ALLOWED_IMAGE_TYPES, 2*1024*1024);
            if ($fErr) $errors = array_merge($errors, $fErr);
            else $picPath = Security::moveUpload($_FILES['profile_pic'], 'profiles', 'cust_' . $userId);
        }
        if ($errors) return ['success' => false, 'errors' => $errors];

        $sql    = "UPDATE user_profiles SET full_name=?, phone=?, organization=?, address=?";
        $params = [$data['full_name'], $data['phone'], $data['organization']??'', $data['address']??''];
        if ($picPath) { $sql .= ', profile_pic=?'; $params[] = $picPath; }
        $sql .= " WHERE user_id=?"; $params[] = $userId;
        db()->execute($sql, $params);

        if (!empty($data['notify_email'])) {
            db()->execute("UPDATE user_profiles SET notify_email=? WHERE user_id=?", [(int)(bool)$data['notify_email'], $userId]);
        }
        if ($picPath) $_SESSION['profile_pic'] = $picPath;
        $_SESSION['full_name'] = $data['full_name'];
        return ['success' => true];
    }

    public static function changePassword(int $userId, string $current, string $newPw, string $confirm): array {
        $errors = [];
        $user   = db()->fetchOne("SELECT password_hash FROM users WHERE id=?", [$userId]);
        if (!$user || !Security::verifyPassword($current, $user['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        }
        $pwErrors = Security::validatePassword($newPw);
        $errors   = array_merge($errors, $pwErrors);
        if ($newPw !== $confirm) $errors[] = 'New passwords do not match.';
        if ($errors) return ['success' => false, 'errors' => $errors];

        $hash = Security::hashPassword($newPw);
        db()->execute("UPDATE users SET password_hash=?, updated_at=NOW() WHERE id=?", [$hash, $userId]);
        return ['success' => true];
    }

    public static function submitRating(int $bookingId, int $userId): array {
        $booking = db()->fetchOne(
            "SELECT b.*, bs.driver_id, bs.vehicle_id FROM bookings b
             LEFT JOIN booking_services bs ON bs.booking_id=b.id
             WHERE b.id=? AND b.customer_id=? AND b.status='completed'",
            [$bookingId, $userId]
        );
        if (!$booking) return ['success' => false, 'errors' => ['Booking not found or not completed.']];

        $existing = db()->fetchOne("SELECT id FROM ratings WHERE booking_id=?", [$bookingId]);
        if ($existing) {
            // Allow edit within 7 days
            $rating = db()->fetchOne("SELECT * FROM ratings WHERE booking_id=?", [$bookingId]);
            if (strtotime($rating['created_at']) < strtotime('-7 days')) {
                return ['success' => false, 'errors' => ['Rating can no longer be edited (7-day limit passed).']];
            }
        }

        $dRating  = Security::sanitizeInt(post('driver_rating', 0));
        $vClean   = Security::sanitizeInt(post('vehicle_cleanliness', 0));
        $vComfort = Security::sanitizeInt(post('vehicle_comfort', 0));
        $vCond    = Security::sanitizeInt(post('vehicle_condition', 0));
        $comment  = Security::clean(post('comment',''));

        foreach ([$dRating,$vClean,$vComfort,$vCond] as $r) {
            if ($r && ($r < 1 || $r > 5)) return ['success' => false, 'errors' => ['Rating must be between 1 and 5.']];
        }

        if ($existing) {
            db()->execute(
                "UPDATE ratings SET driver_rating=?, vehicle_rating_cleanliness=?, vehicle_rating_comfort=?,
                 vehicle_rating_condition=?, comment=?, updated_at=NOW() WHERE booking_id=?",
                [$dRating, $vClean, $vComfort, $vCond, $comment, $bookingId]
            );
        } else {
            db()->execute(
                "INSERT INTO ratings (booking_id, reviewer_id, driver_id, vehicle_id, driver_rating,
                 vehicle_rating_cleanliness, vehicle_rating_comfort, vehicle_rating_condition, comment)
                 VALUES (?,?,?,?,?,?,?,?,?)",
                [$bookingId, $userId, $booking['driver_id'], $booking['vehicle_id'], $dRating, $vClean, $vComfort, $vCond, $comment]
            );
            // Update driver average rating
            if ($booking['driver_id'] && $dRating) {
                $avg = db()->fetchColumn(
                    "SELECT AVG(driver_rating) FROM ratings WHERE driver_id=? AND driver_rating IS NOT NULL",
                    [$booking['driver_id']]
                );
                db()->execute("UPDATE drivers SET rating=? WHERE id=?", [round((float)$avg, 2), $booking['driver_id']]);
            }
        }
        return ['success' => true];
    }
}
