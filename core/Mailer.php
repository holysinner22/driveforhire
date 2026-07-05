<?php
/**
 * DriveForHire - Mailer (logs to file on localhost)
 */

class Mailer {

    private static string $logFile = '';

    private static function getLogFile(): string {
        if (!self::$logFile) {
            self::$logFile = LOG_PATH . '/email.log';
        }
        return self::$logFile;
    }

    /**
     * Send email (logs to file - replace with PHPMailer for production)
     */
    public static function send(string $to, string $subject, string $body, string $fromName = APP_NAME): bool {
        $logEntry = "\n" . str_repeat('=', 70) . "\n";
        $logEntry .= 'DATE:    ' . date('Y-m-d H:i:s') . "\n";
        $logEntry .= 'TO:      ' . $to . "\n";
        $logEntry .= 'SUBJECT: ' . $subject . "\n";
        $logEntry .= 'FROM:    ' . $fromName . " <noreply@driveforhire.co.tz>\n";
        $logEntry .= "BODY:\n" . strip_tags($body) . "\n";
        $logEntry .= str_repeat('-', 70) . "\n";

        file_put_contents(self::getLogFile(), $logEntry, FILE_APPEND | LOCK_EX);

        // Attempt real mail() as fallback
        $headers  = "From: {$fromName} <noreply@driveforhire.co.tz>\r\n";
        $headers .= "Reply-To: noreply@driveforhire.co.tz\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        @mail($to, $subject, $body, $headers);

        return true;
    }

    // ── Email Templates ───────────────────────────────────────────────────────

    public static function registrationConfirmation(string $to, string $name): void {
        $body = self::wrap("Welcome to DriveForHire, {$name}!", "
            <p>Thank you for registering with <strong>DriveForHire</strong> — Dar es Salaam's premier executive transport service.</p>
            <p>Your account has been created successfully. You can now log in and start booking.</p>
            <p><a href='" . APP_URL . "/auth/login.php' style='background:#1a365d;color:#d4af37;padding:10px 24px;border-radius:6px;text-decoration:none;display:inline-block;margin-top:10px;font-weight:bold;'>Login Now</a></p>
            <p>If you have any questions, contact us at <a href='mailto:support@driveforhire.co.tz'>support@driveforhire.co.tz</a></p>
        ");
        self::send($to, 'Welcome to DriveForHire!', $body);
    }

    public static function driverRegistered(string $to, string $name): void {
        $body = self::wrap("Driver Application Received — {$name}", "
            <p>Thank you for applying to become a <strong>DriveForHire</strong> driver.</p>
            <p>Your application is currently under review. Our admin team will verify your documents within <strong>2-3 business days</strong>.</p>
            <p>You will be notified via email once your account is approved or if we need additional documents.</p>
        ");
        self::send($to, 'Driver Application Received', $body);
    }

    public static function driverApproved(string $to, string $name): void {
        $body = self::wrap("Application Approved — {$name}", "
            <p>Congratulations! Your driver application has been <strong style='color:#059669;'>APPROVED</strong>.</p>
            <p>You can now log in to your driver dashboard and start accepting bookings.</p>
            <p><a href='" . APP_URL . "/auth/login.php' style='background:#1a365d;color:#d4af37;padding:10px 24px;border-radius:6px;text-decoration:none;display:inline-block;margin-top:10px;font-weight:bold;'>Login to Dashboard</a></p>
        ");
        self::send($to, 'Driver Application Approved!', $body);
    }

    public static function bookingConfirmation(string $to, string $name, string $bookingRef, array $details): void {
        $bookingType = $details['booking_type'] ?? '';
        $pickupRow = '';
        if ($bookingType === 'driver_vehicle') {
            $pickupRow = "<tr><td style='padding:8px;border:1px solid #e5e7eb;background:#f9fafb;font-weight:bold;'>Pickup</td><td style='padding:8px;border:1px solid #e5e7eb;'>" . e($details['pickup_location'] ?? '') . "</td></tr>";
        }
        $body = self::wrap("Booking Confirmed — {$bookingRef}", "
            <p>Dear {$name}, your booking has been <strong style='color:#059669;'>CONFIRMED</strong>.</p>
            <table style='width:100%;border-collapse:collapse;margin:15px 0;'>
                <tr><td style='padding:8px;border:1px solid #e5e7eb;background:#f9fafb;font-weight:bold;'>Booking Reference</td><td style='padding:8px;border:1px solid #e5e7eb;'>{$bookingRef}</td></tr>
                <tr><td style='padding:8px;border:1px solid #e5e7eb;background:#f9fafb;font-weight:bold;'>Service Type</td><td style='padding:8px;border:1px solid #e5e7eb;'>" . e($details['booking_type'] ?? '') . "</td></tr>
                <tr><td style='padding:8px;border:1px solid #e5e7eb;background:#f9fafb;font-weight:bold;'>Travel Date</td><td style='padding:8px;border:1px solid #e5e7eb;'>" . e($details['travel_date'] ?? '') . "</td></tr>
                {$pickupRow}
                <tr><td style='padding:8px;border:1px solid #e5e7eb;background:#f9fafb;font-weight:bold;'>Amount</td><td style='padding:8px;border:1px solid #e5e7eb;'>TZS " . number_format((float)($details['total_amount'] ?? 0)) . "</td></tr>
            </table>
            <p><a href='" . APP_URL . "/customer/bookings.php' style='background:#1a365d;color:#d4af37;padding:10px 24px;border-radius:6px;text-decoration:none;display:inline-block;font-weight:bold;'>View My Bookings</a></p>
        ");
        self::send($to, "Booking Confirmed — {$bookingRef}", $body);
    }

    public static function paymentStatus(string $to, string $name, string $bookingRef, string $status, string $reason = ''): void {
        $color  = $status === 'verified' ? '#059669' : '#dc2626';
        $label  = strtoupper($status);
        $extra  = $reason ? "<p><strong>Reason:</strong> {$reason}</p>" : '';
        $body = self::wrap("Payment {$label} — {$bookingRef}", "
            <p>Dear {$name}, your payment for booking <strong>{$bookingRef}</strong> has been <strong style='color:{$color};'>{$label}</strong>.</p>
            {$extra}
            <p><a href='" . APP_URL . "/customer/bookings.php' style='background:#1a365d;color:#d4af37;padding:10px 24px;border-radius:6px;text-decoration:none;display:inline-block;font-weight:bold;'>View Booking</a></p>
        ");
        self::send($to, "Payment {$label} — {$bookingRef}", $body);
    }

    public static function passwordReset(string $to, string $name, string $token): void {
        $link = APP_URL . '/auth/reset-password.php?token=' . $token;
        $body = self::wrap('Password Reset Request', "
            <p>Dear {$name}, we received a request to reset your password.</p>
            <p>Click the button below to reset your password. This link expires in <strong>1 hour</strong>.</p>
            <p><a href='{$link}' style='background:#1a365d;color:#d4af37;padding:10px 24px;border-radius:6px;text-decoration:none;display:inline-block;font-weight:bold;'>Reset Password</a></p>
            <p>If you did not request this, please ignore this email.</p>
        ");
        self::send($to, 'Password Reset Request', $body);
    }

    // ── HTML Email Wrapper ─────────────────────────────────────────────────────
    private static function wrap(string $title, string $content): string {
        return "<!DOCTYPE html><html><head><meta charset='UTF-8'></head><body style='margin:0;padding:0;background:#f3f4f6;font-family:Arial,sans-serif;'>
        <table width='100%' cellpadding='0' cellspacing='0' style='background:#f3f4f6;padding:30px 0;'>
          <tr><td align='center'>
            <table width='600' cellpadding='0' cellspacing='0' style='background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.08);'>
              <tr><td style='background:linear-gradient(135deg,#1a365d,#2d4a7a);padding:30px 40px;text-align:center;'>
                <h1 style='margin:0;color:#d4af37;font-size:26px;letter-spacing:1px;'>DriveForHire</h1>
                <p style='color:rgba(255,255,255,0.8);margin:5px 0 0;font-size:13px;'>Executive Transport Management</p>
              </td></tr>
              <tr><td style='padding:35px 40px;'>
                <h2 style='color:#1a365d;font-size:20px;margin:0 0 20px;'>{$title}</h2>
                {$content}
                <hr style='border:none;border-top:1px solid #e5e7eb;margin:25px 0;'>
                <p style='color:#9ca3af;font-size:12px;margin:0;'>DriveForHire Executive Transport &bull; Dar es Salaam, Tanzania<br>© " . date('Y') . " DriveForHire. All rights reserved.</p>
              </td></tr>
            </table>
          </td></tr>
        </table></body></html>";
    }
}
