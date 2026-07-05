<?php
/**
 * DriveForHire - Global Helper Functions
 */

// ── Redirect ─────────────────────────────────────────────────────────────────
function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

// ── Flash Messages ────────────────────────────────────────────────────────────
function flash(string $message, string $type = 'info'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function renderFlash(): string {
    $f = getFlash();
    if (!$f) return '';
    $icons = [
        'success' => 'fa-circle-check',
        'danger'  => 'fa-circle-xmark',
        'warning' => 'fa-triangle-exclamation',
        'info'    => 'fa-circle-info',
    ];
    $icon = $icons[$f['type']] ?? 'fa-circle-info';
    return "<div class='alert alert-{$f['type']} alert-dismissible fade show d-flex align-items-center gap-2' role='alert'>
        <i class='fa-solid {$icon}'></i>
        <div>" . e($f['message']) . "</div>
        <button type='button' class='btn-close ms-auto' data-bs-dismiss='alert'></button>
    </div>";
}

// ── flashMessage alias (backward-compatible alias for renderFlash) ─────────────
function flashMessage(): string {
    return renderFlash();
}

// ── Reference Generation ──────────────────────────────────────────────────────
function generateBookingRef(): string {
    return BOOKING_PREFIX . '/' . date('Y') . '/' . str_pad((string)random_int(1, 99999), 5, '0', STR_PAD_LEFT);
}

function generateInvoiceNo(): string {
    return INVOICE_PREFIX . '/' . date('Y') . '/' . str_pad((string)random_int(1, 99999), 5, '0', STR_PAD_LEFT);
}

// ── Currency Formatting ───────────────────────────────────────────────────────
function formatCurrency(float $amount, string $currency = 'TZS'): string {
    return $currency . ' ' . number_format($amount, 0, '.', ',');
}

// ── Date/Time ─────────────────────────────────────────────────────────────────
function timeAgo(string $datetime): string {
    $now  = new DateTime();
    $past = new DateTime($datetime);
    $diff = $now->diff($past);
    if ($diff->y > 0)  return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0)  return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0)  return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0)  return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0)  return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'just now';
}

function formatDate(string $date, string $format = 'M d, Y'): string {
    if (!$date || $date === '0000-00-00') return 'N/A';
    return date($format, strtotime($date));
}

function formatDateTime(string $datetime, string $format = 'M d, Y H:i'): string {
    if (!$datetime) return 'N/A';
    return date($format, strtotime($datetime));
}

// ── Status Badges ─────────────────────────────────────────────────────────────
function bookingStatusBadge(string $status): string {
    $map = [
        'pending'              => ['secondary', 'fa-clock', 'Pending'],
        'awaiting_payment'     => ['warning',   'fa-credit-card', 'Awaiting Payment'],
        'payment_verification' => ['info',      'fa-search-dollar', 'Verifying Payment'],
        'confirmed'            => ['primary',   'fa-circle-check', 'Confirmed'],
        'assigned'             => ['info',      'fa-user-check', 'Assigned'],
        'in_progress'          => ['warning',   'fa-car', 'In Progress'],
        'completed'            => ['success',   'fa-flag-checkered', 'Completed'],
        'cancelled'            => ['danger',    'fa-ban', 'Cancelled'],
    ];
    $d = $map[$status] ?? ['secondary', 'fa-question', ucfirst($status)];
    return "<span class='badge bg-{$d[0]}'><i class='fa-solid {$d[1]} me-1'></i>{$d[2]}</span>";
}

function paymentStatusBadge(string $status): string {
    $map = [
        'pending'  => ['warning',   'Pending'],
        'uploaded' => ['info',      'Proof Uploaded'],
        'verified' => ['success',   'Verified'],
        'rejected' => ['danger',    'Rejected'],
    ];
    $d = $map[$status] ?? ['secondary', ucfirst($status)];
    return "<span class='badge bg-{$d[0]}'>{$d[1]}</span>";
}

function paymentMethodBadge(string $method): string {
    $map = [
        'bank_transfer' => ['primary', 'fa-building-columns', 'Bank Transfer'],
        'cheque'        => ['secondary','fa-money-check-dollar','Cheque'],
    ];
    $d = $map[$method] ?? ['secondary', 'fa-credit-card', ucfirst(str_replace('_',' ',$method))];
    return "<span class='badge bg-{$d[0]}'><i class='fa-solid {$d[1]} me-1'></i>{$d[2]}</span>";
}

function driverStatusBadge(string $status): string {
    $map = [
        'pending'  => ['warning', 'Pending Approval'],
        'approved' => ['success', 'Approved'],
        'rejected' => ['danger',  'Rejected'],
        'suspended'=> ['secondary','Suspended'],
    ];
    $d = $map[$status] ?? ['secondary', ucfirst($status)];
    return "<span class='badge bg-{$d[0]}'>{$d[1]}</span>";
}

function availabilityBadge(string $status): string {
    $map = [
        'available' => ['success', 'Available'],
        'busy'      => ['warning', 'Busy'],
        'offline'   => ['secondary','Offline'],
        'vacation'  => ['info',   'On Vacation'],
    ];
    $d = $map[$status] ?? ['secondary', ucfirst($status)];
    return "<span class='badge bg-{$d[0]}'>{$d[1]}</span>";
}

// ── Star Rating Render ────────────────────────────────────────────────────────
function renderStars(float $rating, int $fontSize = 0, int $max = 5): string {
    $sizeStyle = $fontSize ? "font-size:{$fontSize}px;" : '';
    $html = "<span style='{$sizeStyle}'>";
    for ($i = 1; $i <= $max; $i++) {
        if ($rating >= $i)         $html .= '<i class="fa-solid fa-star text-warning"></i>';
        elseif ($rating >= $i-0.5) $html .= '<i class="fa-solid fa-star-half-stroke text-warning"></i>';
        else                        $html .= '<i class="fa-regular fa-star text-muted"></i>';
    }
    $html .= '</span>';
    return $html;
}

// ── Format Number ─────────────────────────────────────────────────────────────
function formatNumber(int|float $n): string {
    return number_format($n);
}

// ── Pagination HTML ────────────────────────────────────────────────────────────
function renderPagination(int $currentPage, int $totalPages, string $baseUrl = ''): string {
    if ($totalPages <= 1) return '';
    // Use & if baseUrl already has query params, otherwise use ?
    $sep  = str_contains($baseUrl, '?') ? '&' : '?';
    $html = '<nav aria-label="Page navigation"><ul class="pagination pagination-sm justify-content-center flex-wrap gap-1 mt-3">';
    // Prev
    if ($currentPage > 1) {
        $prev = $currentPage - 1;
        $html .= "<li class='page-item'><a class='page-link' href='{$baseUrl}{$sep}page={$prev}'><i class='fa-solid fa-chevron-left'></i></a></li>";
    }
    // Pages
    $start = max(1, $currentPage - 2);
    $end   = min($totalPages, $currentPage + 2);
    if ($start > 1) $html .= "<li class='page-item disabled'><span class='page-link'>1</span></li><li class='page-item disabled'><span class='page-link'>...</span></li>";
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $currentPage ? ' active' : '';
        $html  .= "<li class='page-item{$active}'><a class='page-link' href='{$baseUrl}{$sep}page={$i}'>{$i}</a></li>";
    }
    if ($end < $totalPages) $html .= "<li class='page-item disabled'><span class='page-link'>...</span></li><li class='page-item'><a class='page-link' href='{$baseUrl}{$sep}page={$totalPages}'>{$totalPages}</a></li>";
    // Next
    if ($currentPage < $totalPages) {
        $next = $currentPage + 1;
        $html .= "<li class='page-item'><a class='page-link' href='{$baseUrl}{$sep}page={$next}'><i class='fa-solid fa-chevron-right'></i></a></li>";
    }
    $html .= '</ul></nav>';
    return $html;
}


// ── Booking Price Calculation ─────────────────────────────────────────────────
function calculateBookingAmount(array $data): array {
    $duration = max(1, (int)($data['duration_hours'] ?? 1));
    $durationType = $data['duration_type'] ?? 'hours';
    $vip    = !empty($data['vip_required']) && $data['vip_required'] === 'yes';
    
    if ($durationType === 'days') {
        $base = BASE_FARE + (PRICE_PER_DAY * $duration);
    } else {
        $base = BASE_FARE + (PRICE_PER_HOUR * $duration);
    }
    
    $vipFee = $vip ? ($base * VIP_SURCHARGE) : 0;
    $sub    = $base + $vipFee;
    $tax    = $sub * TAX_RATE;
    $total  = $sub + $tax;
    return [
        'base_fare'  => $base,
        'vip_fee'    => $vipFee,
        'subtotal'   => $sub,
        'tax'        => $tax,
        'total'      => $total,
    ];
}

// ── Truncate ──────────────────────────────────────────────────────────────────
function truncate(?string $str, int $len = 60): string {
    $str = $str ?? '';
    return strlen($str) > $len ? substr($str, 0, $len) . '…' : $str;
}

// ── Booking Type Label ────────────────────────────────────────────────────────
function bookingTypeLabel(string $type): string {
    return match($type) {
        'driver_only'      => '<span class="badge" style="background:#1a365d;"><i class="fa-solid fa-user-tie me-1"></i>Driver Only</span>',
        'vehicle_only'     => '<span class="badge" style="background:#7c3aed;"><i class="fa-solid fa-car me-1"></i>Vehicle Only</span>',
        'driver_vehicle'   => '<span class="badge" style="background:#d4af37;color:#1a365d;"><i class="fa-solid fa-car-side me-1"></i>Driver + Vehicle</span>',
        default            => '<span class="badge bg-secondary">' . e($type) . '</span>',
    };
}

// ── Profile picture ───────────────────────────────────────────────────────────
function profilePic(?string $path, string $name = '', int $size = 40, string $extraStyle = ''): string {
    if ($path && file_exists(ROOT_PATH . '/' . $path)) {
        return "<img src='" . APP_URL . "/" . e($path) . "' class='rounded-circle' width='{$size}' height='{$size}' style='object-fit:cover;{$extraStyle}' alt='" . e($name) . "'>";
    }
    $initials = strtoupper(substr($name, 0, 1) ?: 'U');
    $fs = round($size / 2.5);
    return "<div class='rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0' style='width:{$size}px;height:{$size}px;min-width:{$size}px;background:linear-gradient(135deg,#1a365d,#d4af37);font-size:{$fs}px;{$extraStyle}'>{$initials}</div>";
}

// ── Escape alias ──────────────────────────────────────────────────────────────
if (!function_exists('e')) {
    function e(?string $str): string {
        if ($str === null) return '';
        return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

// ── POST/GET helpers ──────────────────────────────────────────────────────────
function post(string $key, mixed $default = ''): mixed {
    return $_POST[$key] ?? $default;
}
function get(string $key, mixed $default = ''): mixed {
    return $_GET[$key] ?? $default;
}
function isPost(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }
function isAjax(): bool { return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'; }

// ── Require config & database ─────────────────────────────────────────────────
function requireConfig(): void {
    static $loaded = false;
    if (!$loaded) {
        require_once __DIR__ . '/../config/database.php';
        $loaded = true;
    }
}

// ── Allowed upload types (if not defined in config) ───────────────────────────
if (!defined('ALLOWED_IMAGE_TYPES')) {
    define('ALLOWED_IMAGE_TYPES', ['image/jpeg','image/jpg','image/png','image/webp']);
}
if (!defined('ALLOWED_DOC_TYPES')) {
    define('ALLOWED_DOC_TYPES', ['image/jpeg','image/jpg','image/png','image/webp','application/pdf']);
}
