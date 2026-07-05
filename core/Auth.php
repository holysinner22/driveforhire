<?php
/**
 * DriveForHire - Authentication Core Class
 */

class Auth {

    // ── Login ─────────────────────────────────────────────────────────────────
    public static function login(string $identifier, string $password, string $ip): array {
        // Check lockout
        if (self::isLockedOut($ip)) {
            $remaining = self::lockoutRemaining($ip);
            return ['success' => false, 'message' => "Too many failed attempts. Try again in {$remaining} minutes."];
        }

        $user = db()->fetchOne(
            "SELECT u.*, up.full_name, up.phone, up.profile_pic 
             FROM users u 
             LEFT JOIN user_profiles up ON up.user_id = u.id
             WHERE (u.email = ? OR u.username = ?) AND u.status != 'deleted'
             LIMIT 1",
            [$identifier, $identifier]
        );

        if (!$user || !password_verify($password, $user['password_hash'])) {
            self::recordFailedAttempt($ip);
            $attempts = self::getFailedAttempts($ip);
            $left     = MAX_LOGIN_ATTEMPTS - $attempts;
            if ($left > 0) {
                return ['success' => false, 'message' => "Invalid credentials. {$left} attempt(s) remaining."];
            }
            return ['success' => false, 'message' => 'Account temporarily locked due to too many failed attempts.'];
        }

        if ($user['status'] === 'suspended') {
            return ['success' => false, 'message' => 'Your account has been suspended. Contact support.'];
        }
        if ($user['status'] === 'inactive') {
            return ['success' => false, 'message' => 'Your account is inactive. Please verify your email.'];
        }

        // Clear failed attempts
        self::clearFailedAttempts($ip);

        // Regenerate session
        session_regenerate_id(true);

        // Set session
        $_SESSION['user_id']    = $user['id'];
        $_SESSION['username']   = $user['username'];
        $_SESSION['email']      = $user['email'];
        $_SESSION['role']       = $user['role'];
        $_SESSION['full_name']  = $user['full_name'] ?? $user['username'];
        $_SESSION['profile_pic']= $user['profile_pic'] ?? null;
        $_SESSION['login_time'] = time();

        // Log activity
        db()->execute(
            "INSERT INTO activity_logs (user_id, action, description, ip_address, created_at) VALUES (?,?,?,?,NOW())",
            [$user['id'], 'login', 'User logged in', $ip]
        );

        // Update last login
        db()->execute("UPDATE users SET updated_at=NOW() WHERE id=?", [$user['id']]);

        return ['success' => true, 'role' => $user['role'], 'user' => $user];
    }

    // ── Logout ────────────────────────────────────────────────────────────────
    public static function logout(): void {
        if (isset($_SESSION['user_id'])) {
            db()->execute(
                "INSERT INTO activity_logs (user_id, action, description, ip_address, created_at) VALUES (?,?,?,?,NOW())",
                [$_SESSION['user_id'], 'logout', 'User logged out', $_SERVER['REMOTE_ADDR'] ?? '']
            );
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    // ── Check if logged in ─────────────────────────────────────────────────────
    public static function check(): bool {
        if (!isset($_SESSION['user_id'], $_SESSION['login_time'])) return false;
        if (time() - $_SESSION['login_time'] > SESSION_LIFETIME) {
            self::logout();
            return false;
        }
        // Refresh time
        $_SESSION['login_time'] = time();
        return true;
    }

    // ── Require role ──────────────────────────────────────────────────────────
    public static function requireLogin(string $redirect = '/auth/login.php'): void {
        if (!self::check()) {
            $_SESSION['intended'] = $_SERVER['REQUEST_URI'];
            redirect(APP_URL . $redirect);
        }
    }

    public static function requireRole(string|array $roles, string $redirect = '/auth/login.php'): void {
        self::requireLogin($redirect);
        $allowed = is_array($roles) ? $roles : [$roles];
        if (!in_array($_SESSION['role'], $allowed)) {
            if (in_array('driver', $allowed) && $_SESSION['role'] === 'owner' && self::isDriver()) {
                // Allow owner who is also a driver
            } else {
                redirect(self::getDashboard());
            }
        }
    }

    public static function getDashboard(string $role = ''): string {
        $r = $role ?: ($_SESSION['role'] ?? '');
        return match($r) {
            'admin'    => APP_URL . '/admin/dashboard.php',
            'driver'   => APP_URL . '/driver/dashboard.php',
            'customer' => APP_URL . '/customer/dashboard.php',
            'owner'    => APP_URL . '/owner/dashboard.php',
            default    => APP_URL . '/auth/login.php',
        };
    }

    // ── Current user ──────────────────────────────────────────────────────────
    public static function user(): ?array {
        if (!self::check()) return null;
        return db()->fetchOne(
            "SELECT u.*, up.full_name, up.phone, up.organization, up.profile_pic, up.address
             FROM users u LEFT JOIN user_profiles up ON up.user_id = u.id
             WHERE u.id = ?",
            [$_SESSION['user_id']]
        );
    }

    public static function id(): int   { return (int)($_SESSION['user_id'] ?? 0); }
    public static function role(): string { return $_SESSION['role'] ?? ''; }
    public static function isAdmin(): bool    { return self::role() === 'admin'; }
    public static function isDriver(): bool   { 
        if (self::role() === 'driver') return true;
        if (self::role() === 'owner') {
            return (bool)db()->fetchOne("SELECT id FROM drivers WHERE user_id = ?", [self::id()]);
        }
        return false;
    }
    public static function isCustomer(): bool { return self::role() === 'customer'; }

    // ── CSRF ──────────────────────────────────────────────────────────────────
    public static function csrfToken(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(string $token): bool {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function csrfField(): string {
        return '<input type="hidden" name="csrf_token" value="' . self::csrfToken() . '">';
    }

    // ── Password Reset ────────────────────────────────────────────────────────
    public static function generateResetToken(string $email): ?string {
        $user = db()->fetchOne("SELECT id FROM users WHERE email=? AND status='active'", [$email]);
        if (!$user) return null;
        $token = bin2hex(random_bytes(32));
        db()->execute("DELETE FROM password_resets WHERE user_id=?", [$user['id']]);
        db()->execute(
            "INSERT INTO password_resets (user_id, token, expires_at, created_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 1 HOUR),NOW())",
            [$user['id'], hash('sha256', $token)]
        );
        return $token;
    }

    public static function validateResetToken(string $token): ?array {
        return db()->fetchOne(
            "SELECT pr.*, u.email FROM password_resets pr JOIN users u ON u.id=pr.user_id
             WHERE pr.token=? AND pr.expires_at > NOW() AND pr.used=0",
            [hash('sha256', $token)]
        );
    }

    public static function resetPassword(string $token, string $password): bool {
        $reset = self::validateResetToken($token);
        if (!$reset) return false;
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        db()->execute("UPDATE users SET password_hash=?, updated_at=NOW() WHERE id=?", [$hash, $reset['user_id']]);
        db()->execute("UPDATE password_resets SET used=1 WHERE token=?", [hash('sha256', $token)]);
        return true;
    }

    // ── Rate Limiting ─────────────────────────────────────────────────────────
    private static function isLockedOut(string $ip): bool {
        if (!isset($_SESSION['login_attempts'][$ip])) return false;
        $data = $_SESSION['login_attempts'][$ip];
        if ($data['count'] >= MAX_LOGIN_ATTEMPTS) {
            if (time() < $data['lockout_until']) return true;
            unset($_SESSION['login_attempts'][$ip]);
        }
        return false;
    }

    private static function lockoutRemaining(string $ip): int {
        $data = $_SESSION['login_attempts'][$ip] ?? null;
        if (!$data) return 0;
        return (int)ceil(($data['lockout_until'] - time()) / 60);
    }

    private static function recordFailedAttempt(string $ip): void {
        if (!isset($_SESSION['login_attempts'][$ip])) {
            $_SESSION['login_attempts'][$ip] = ['count' => 0, 'lockout_until' => 0];
        }
        $_SESSION['login_attempts'][$ip]['count']++;
        if ($_SESSION['login_attempts'][$ip]['count'] >= MAX_LOGIN_ATTEMPTS) {
            $_SESSION['login_attempts'][$ip]['lockout_until'] = time() + LOCKOUT_DURATION;
        }
    }

    private static function getFailedAttempts(string $ip): int {
        return $_SESSION['login_attempts'][$ip]['count'] ?? 0;
    }

    private static function clearFailedAttempts(string $ip): void {
        unset($_SESSION['login_attempts'][$ip]);
    }
}
