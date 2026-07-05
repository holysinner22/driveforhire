<?php
/**
 * DriveForHire - Notification Core Class
 */

class Notification {

    public static function send(int $userId, string $title, string $message, string $type = 'info', ?int $relatedId = null): bool {
        try {
            db()->execute(
                "INSERT INTO notifications (user_id, title, message, type, is_read, related_id, created_at)
                 VALUES (?, ?, ?, ?, 0, ?, NOW())",
                [$userId, $title, $message, $type, $relatedId]
            );
            return true;
        } catch (Exception $e) {
            error_log('Notification error: ' . $e->getMessage());
            return false;
        }
    }

    public static function sendBulk(array $userIds, string $title, string $message, string $type = 'info'): void {
        foreach ($userIds as $uid) {
            self::send($uid, $title, $message, $type);
        }
    }

    public static function getUnread(int $userId, int $limit = 10): array {
        return db()->fetchAll(
            "SELECT * FROM notifications WHERE user_id=? AND is_read=0 ORDER BY created_at DESC LIMIT ?",
            [$userId, $limit]
        );
    }

    public static function getAll(int $userId, int $page = 1, int $perPage = 20): array {
        $offset = ($page - 1) * $perPage;
        return db()->fetchAll(
            "SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT ? OFFSET ?",
            [$userId, $perPage, $offset]
        );
    }

    public static function getUnreadCount(int $userId): int {
        return (int)db()->fetchColumn(
            "SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0",
            [$userId]
        );
    }

    public static function markRead(int $notifId, int $userId): bool {
        return (bool)db()->execute(
            "UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?",
            [$notifId, $userId]
        );
    }

    public static function markAllRead(int $userId): void {
        db()->execute("UPDATE notifications SET is_read=1 WHERE user_id=?", [$userId]);
    }

    // ── Booking-specific helpers ──────────────────────────────────────────────
    public static function bookingConfirmed(int $customerId, string $bookingRef, int $bookingId): void {
        self::send($customerId,
            'Booking Confirmed ✓',
            "Your booking <strong>{$bookingRef}</strong> has been confirmed. Payment verified successfully.",
            'success', $bookingId
        );
    }

    public static function paymentVerified(int $customerId, string $bookingRef, int $bookingId): void {
        self::send($customerId,
            'Payment Verified',
            "Payment for booking <strong>{$bookingRef}</strong> has been verified.",
            'success', $bookingId
        );
    }

    public static function paymentRejected(int $customerId, string $bookingRef, string $reason, int $bookingId): void {
        self::send($customerId,
            'Payment Rejected',
            "Payment for booking <strong>{$bookingRef}</strong> was rejected. Reason: {$reason}. Please re-upload proof.",
            'danger', $bookingId
        );
    }

    public static function driverAssigned(int $customerId, string $bookingRef, string $driverName, int $bookingId): void {
        self::send($customerId,
            'Driver Assigned',
            "Driver <strong>{$driverName}</strong> has been assigned to your booking <strong>{$bookingRef}</strong>.",
            'info', $bookingId
        );
    }

    public static function tripStarted(int $customerId, string $bookingRef, int $bookingId): void {
        self::send($customerId,
            'Trip Started',
            "Your trip for booking <strong>{$bookingRef}</strong> has started. Have a safe journey!",
            'info', $bookingId
        );
    }

    public static function tripCompleted(int $customerId, string $bookingRef, int $bookingId): void {
        self::send($customerId,
            'Trip Completed',
            "Your trip for booking <strong>{$bookingRef}</strong> is complete. Please rate your experience.",
            'success', $bookingId
        );
    }

    public static function bookingAssignedToDriver(int $driverId, string $bookingRef, int $bookingId): void {
        self::send($driverId,
            'New Booking Assigned',
            "You have been assigned to booking <strong>{$bookingRef}</strong>. Please review and accept.",
            'info', $bookingId
        );
    }
}
