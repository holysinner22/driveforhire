<?php
/**
 * DriveForHire - Security Helper
 */

class Security {

    // ── XSS Protection ────────────────────────────────────────────────────────
    public static function escape(mixed $value): string {
        if (is_null($value)) return '';
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public static function clean(string $input): string {
        return trim(strip_tags($input));
    }

    // ── Input Sanitization ────────────────────────────────────────────────────
    public static function sanitizeString(string $input): string {
        return self::escape(self::clean($input));
    }

    public static function sanitizeEmail(string $input): string|false {
        return filter_var(trim($input), FILTER_SANITIZE_EMAIL);
    }

    public static function sanitizeInt(mixed $input): int {
        return (int)filter_var($input, FILTER_SANITIZE_NUMBER_INT);
    }

    public static function sanitizeFloat(mixed $input): float {
        return (float)filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    }

    // ── Validation ────────────────────────────────────────────────────────────
    public static function validateEmail(string $email): bool {
        return (bool)filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    public static function validatePhone(string $phone): bool {
        return (bool)preg_match('/^[\+]?[0-9\s\-\(\)]{7,20}$/', $phone);
    }

    public static function validatePassword(string $password): array {
        $errors = [];
        if (strlen($password) < 8)                        $errors[] = 'At least 8 characters required';
        if (!preg_match('/[A-Z]/', $password))             $errors[] = 'At least one uppercase letter required';
        if (!preg_match('/[0-9]/', $password))             $errors[] = 'At least one number required';
        if (!preg_match('/[^A-Za-z0-9]/', $password))      $errors[] = 'At least one special character required';
        return $errors;
    }

    public static function validateDate(string $date, string $format = 'Y-m-d'): bool {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }

    public static function validateAge(string $dob, int $minAge = 21): bool {
        $birth = new DateTime($dob);
        $today = new DateTime();
        return $today->diff($birth)->y >= $minAge;
    }

    // ── File Upload Validation ────────────────────────────────────────────────
    public static function validateUpload(array $file, array $allowedTypes = [], int $maxSize = 0): array {
        $errors = [];
        if ($maxSize === 0) $maxSize = MAX_FILE_SIZE;
        if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'File upload error. Please try again.';
            return $errors;
        }
        if ($file['size'] > $maxSize) {
            $errors[] = 'File size exceeds ' . ($maxSize / 1024 / 1024) . 'MB limit.';
        }
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        if (!empty($allowedTypes) && !in_array($mimeType, $allowedTypes)) {
            $errors[] = 'Invalid file type. Allowed: ' . implode(', ', $allowedTypes);
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_EXTENSIONS)) {
            $errors[] = 'Invalid file extension.';
        }
        return $errors;
    }

    public static function moveUpload(array $file, string $dir, string $prefix = ''): string|false {
        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destDir  = UPLOAD_PATH . '/' . trim($dir, '/');
        if (!is_dir($destDir)) mkdir($destDir, 0755, true);
        $dest = $destDir . '/' . $filename;
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            return 'uploads/' . trim($dir, '/') . '/' . $filename;
        }
        return false;
    }

    // ── Password Hashing ──────────────────────────────────────────────────────
    public static function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }

    // ── Token Generation ──────────────────────────────────────────────────────
    public static function generateToken(int $length = 32): string {
        return bin2hex(random_bytes($length));
    }

    // ── JSON Response ────────────────────────────────────────────────────────
    public static function jsonResponse(array $data, int $code = 200): void {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    // ── Redirect with flash ───────────────────────────────────────────────────
    public static function flashAndRedirect(string $message, string $type, string $url): void {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
        header('Location: ' . $url);
        exit;
    }
}

// ── Global shorthand ─────────────────────────────────────────────────────────
if (!function_exists('e')) {
    function e(mixed $v): string { return Security::escape($v); }
}
if (!function_exists('clean')) {
    function clean(string $v): string { return Security::clean($v); }
}

