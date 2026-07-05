<?php
/**
 * Admin Sidebar Include
 * @var string $activePage
 */
if (!isset($activePage)) $activePage = '';
$adminUrl = APP_URL . '/admin';
$sidebarPendingDrivers  = (int)db()->fetchColumn("SELECT COUNT(*) FROM drivers WHERE status='pending'");
$sidebarPendingPayments = (int)db()->fetchColumn("SELECT COUNT(*) FROM payments WHERE payment_status IN ('uploaded','pending')");

$nav = [
    ['href'=>'dashboard.php',    'icon'=>'fa-gauge-high',     'label'=>'Dashboard',        'key'=>'dashboard'],
    ['href'=>'bookings.php',     'icon'=>'fa-calendar-check', 'label'=>'Bookings',         'key'=>'bookings'],
    ['href'=>'drivers.php',      'icon'=>'fa-id-badge',       'label'=>'Drivers',          'key'=>'drivers',  'badge'=>$sidebarPendingDrivers],
    ['href'=>'vehicles.php',     'icon'=>'fa-car',            'label'=>'Vehicles',         'key'=>'vehicles'],
    ['href'=>'payments.php',     'icon'=>'fa-money-bill-wave','label'=>'Payments',         'key'=>'payments', 'badge'=>$sidebarPendingPayments],
    ['href'=>'customers.php',    'icon'=>'fa-users',          'label'=>'Customers',        'key'=>'customers'],
    ['href'=>'corporate.php',    'icon'=>'fa-building',       'label'=>'Corporate',        'key'=>'corporate'],
    ['href'=>'escrow.php',       'icon'=>'fa-vault',          'label'=>'Escrow',           'key'=>'escrow'],
    ['href'=>'disputes.php',     'icon'=>'fa-gavel',          'label'=>'Disputes',         'key'=>'disputes'],
    ['href'=>'reports.php',      'icon'=>'fa-chart-line',     'label'=>'Reports',          'key'=>'reports'],
    ['href'=>'notifications.php','icon'=>'fa-bell',           'label'=>'Notifications',    'key'=>'notifications'],
    ['href'=>'settings.php',     'icon'=>'fa-gear',           'label'=>'Settings',         'key'=>'settings'],
    ['href'=>'users.php',        'icon'=>'fa-user-shield',    'label'=>'Admin Users',      'key'=>'users'],
];
?>
<aside class="admin-sidebar" id="adminSidebar">
    <!-- Sidebar Header -->
    <div class="sidebar-header">
        <a href="<?= $adminUrl ?>/dashboard.php" class="sidebar-logo">
            <i class="fa-solid fa-car-side text-warning me-2"></i>
            <span>Drive<span class="text-warning">ForHire</span></span>
        </a>
        <button class="sidebar-toggle-btn d-lg-none btn btn-link text-white" id="sidebarToggleClose">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <!-- Admin Profile -->
    <div class="sidebar-profile">
        <div class="d-flex align-items-center gap-2">
            <?= profilePic($_SESSION['profile_pic']??null, $_SESSION['full_name']??'Admin', 40) ?>
            <div>
                <div class="fw-semibold small text-white"><?= e($_SESSION['full_name']??'Administrator') ?></div>
                <span class="badge bg-warning text-dark" style="font-size:10px;"><i class="fa-solid fa-shield-halved me-1"></i>Admin</span>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">
        <?php foreach ($nav as $item): ?>
        <a href="<?= $adminUrl ?>/<?= $item['href'] ?>"
           class="sidebar-link <?= $activePage === $item['key'] ? 'active' : '' ?>"
           id="nav-<?= $item['key'] ?>">
            <i class="fa-solid <?= $item['icon'] ?> sidebar-icon"></i>
            <span class="sidebar-label"><?= $item['label'] ?></span>
            <?php if (!empty($item['badge']) && $item['badge'] > 0): ?>
            <span class="badge bg-danger ms-auto rounded-pill"><?= $item['badge'] ?></span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="<?= APP_URL ?>" target="_blank" class="sidebar-link">
            <i class="fa-solid fa-earth-africa sidebar-icon"></i>
            <span class="sidebar-label">View Website</span>
        </a>
        <a href="<?= APP_URL ?>/auth/logout.php" class="sidebar-link text-danger">
            <i class="fa-solid fa-right-from-bracket sidebar-icon"></i>
            <span class="sidebar-label">Logout</span>
        </a>
    </div>
</aside>

<!-- Overlay for mobile -->
<div class="sidebar-overlay d-lg-none" id="sidebarOverlay"></div>
