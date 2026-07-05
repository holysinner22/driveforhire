<?php
/**
 * DriveForHire - Main Configuration File
 * Executive Transport Management System
 */

// ─── Environment ────────────────────────────────────────────────────────────
define('APP_ENV', 'development'); // 'development' | 'production'
define('APP_NAME', 'DriveForHire');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/driveforhire');
define('APP_TIMEZONE', 'Africa/Dar_es_Salaam');

date_default_timezone_set(APP_TIMEZONE);

// ─── Database ────────────────────────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'driveforhire_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ─── Paths ───────────────────────────────────────────────────────────────────
define('ROOT_PATH',    dirname(__DIR__));
define('CONFIG_PATH',  ROOT_PATH . '/config');
define('CORE_PATH',    ROOT_PATH . '/core');
define('HELPERS_PATH', ROOT_PATH . '/helpers');
define('CTRL_PATH',    ROOT_PATH . '/controllers');
define('UPLOAD_PATH',  ROOT_PATH . '/uploads');
define('LOG_PATH',     ROOT_PATH . '/logs');
define('VENDOR_PATH',  ROOT_PATH . '/vendor');
define('TEMPLATE_PATH',ROOT_PATH . '/templates');

// ─── Upload Settings ─────────────────────────────────────────────────────────
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/jpg']);
define('ALLOWED_DOC_TYPES',   ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf']);
define('ALLOWED_EXTENSIONS',  ['jpg', 'jpeg', 'png', 'pdf']);

// ─── Session Settings ─────────────────────────────────────────────────────────
define('SESSION_LIFETIME',   3600);      // 1 hour
define('SESSION_NAME',       'dfh_session');
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION',   900);       // 15 minutes

// ─── Pricing (TZS) ───────────────────────────────────────────────────────────
define('BASE_FARE',        5000);
define('PRICE_PER_KM',     1000);
define('PRICE_PER_HOUR',   15000);
define('PRICE_PER_DAY',    200000);
define('TAX_RATE',         0.18);       // 18% VAT
define('VIP_SURCHARGE',    0.25);       // 25% extra for VIP
define('PLATFORM_FEE_RATE',0.10);       // 10% platform commission

// ─── Invoice ─────────────────────────────────────────────────────────────────
define('INVOICE_PREFIX', 'INV');
define('BOOKING_PREFIX', 'BK');

// ─── Error Handling ──────────────────────────────────────────────────────────
if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}
ini_set('log_errors', 1);
ini_set('error_log', LOG_PATH . '/error.log');

// ─── Session Start ────────────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => false, // true in production with HTTPS
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// ─── Auto-create upload directories ──────────────────────────────────────────
$upload_dirs = [
    UPLOAD_PATH,
    UPLOAD_PATH . '/profiles',
    UPLOAD_PATH . '/driver-docs',
    UPLOAD_PATH . '/driver-certs',
    UPLOAD_PATH . '/payment-proofs',
    UPLOAD_PATH . '/vehicle-images',
    UPLOAD_PATH . '/vehicle-docs',
    LOG_PATH,
];
foreach ($upload_dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// ─── Autoload helpers & core ──────────────────────────────────────────────────
require_once CONFIG_PATH  . '/database.php';
require_once HELPERS_PATH . '/functions.php';
require_once CORE_PATH    . '/Security.php';
require_once CORE_PATH    . '/Auth.php';
require_once CORE_PATH    . '/Mailer.php';
require_once CORE_PATH    . '/Notification.php';

// ─── Auto-run migrations ──────────────────────────────────────────────────────
if (file_exists(ROOT_PATH . '/database/ecommerce_migrations.sql')) {
    try {
        $sql = file_get_contents(ROOT_PATH . '/database/ecommerce_migrations.sql');
        db()->getConnection()->exec($sql);
        rename(ROOT_PATH . '/database/ecommerce_migrations.sql', ROOT_PATH . '/database/ecommerce_migrations_done.sql');
    } catch (Exception $e) {
        error_log("Migration failed: " . $e->getMessage());
    }
}
