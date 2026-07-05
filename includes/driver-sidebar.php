<?php
$dashUrl = APP_URL . '/driver';
$active  = $activePage ?? '';
$nav = [
    ['href'=>'dashboard.php',     'icon'=>'fa-gauge-high',    'label'=>'Dashboard',     'key'=>'dashboard'],
    ['href'=>'bookings.php',      'icon'=>'fa-calendar-check','label'=>'My Assignments','key'=>'bookings'],
    ['href'=>'earnings.php',      'icon'=>'fa-wallet',        'label'=>'My Earnings',    'key'=>'earnings'],
    ['href'=>'ratings.php',       'icon'=>'fa-star',          'label'=>'My Ratings',    'key'=>'ratings'],
    ['href'=>'documents.php',     'icon'=>'fa-file-alt',      'label'=>'Documents',     'key'=>'documents'],
    ['href'=>'profile.php',       'icon'=>'fa-user-circle',   'label'=>'Profile',       'key'=>'profile'],
    ['href'=>'notifications.php', 'icon'=>'fa-bell',          'label'=>'Notifications', 'key'=>'notifications', 'badge'=>Notification::getUnreadCount(Auth::id())],
];
?>
<aside class="customer-sidebar" id="driverSidebar">
    <div class="sidebar-header">
        <a href="<?= APP_URL ?>/" class="sidebar-logo">
            <i class="fa-solid fa-car-side text-warning me-2"></i>
            <span>Drive<span class="text-warning">ForHire</span></span>
        </a>
        <button class="btn btn-link text-white d-lg-none p-0" id="drvrSidebarClose"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="sidebar-profile">
        <div class="d-flex align-items-center gap-2">
            <?= profilePic($_SESSION['profile_pic']??null, $_SESSION['full_name']??'Driver', 40) ?>
            <div>
                <div class="fw-semibold small text-white"><?= e($_SESSION['full_name']??'Driver') ?></div>
                <span class="badge" style="background:rgba(5,150,105,0.25);color:#34d399;font-size:10px;"><i class="fa-solid fa-id-badge me-1"></i>Driver</span>
            </div>
        </div>
    </div>
    <nav class="sidebar-nav">
        <?php foreach ($nav as $item): ?>
        <a href="<?= $dashUrl ?>/<?= $item['href'] ?>" class="sidebar-link <?= $active === $item['key'] ? 'active' : '' ?>">
            <i class="fa-solid <?= $item['icon'] ?> sidebar-icon"></i>
            <span class="sidebar-label"><?= $item['label'] ?></span>
            <?php if (!empty($item['badge']) && $item['badge'] > 0): ?>
            <span class="badge bg-danger ms-auto rounded-pill"><?= $item['badge'] ?></span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
        <a href="<?= APP_URL ?>/" class="sidebar-link">
            <i class="fa-solid fa-earth-africa sidebar-icon"></i>
            <span class="sidebar-label">Back to Home</span>
        </a>
        <a href="<?= APP_URL ?>/auth/logout.php" class="sidebar-link text-danger">
            <i class="fa-solid fa-right-from-bracket sidebar-icon"></i>
            <span class="sidebar-label">Logout</span>
        </a>
    </div>
</aside>
<div class="sidebar-overlay d-lg-none" id="drvrSidebarOverlay"></div>
<script>
document.getElementById('drvrSidebarClose')?.addEventListener('click',()=>{
    document.getElementById('driverSidebar').classList.remove('open');
    document.getElementById('drvrSidebarOverlay').classList.remove('active');
});
document.getElementById('drvrSidebarOverlay')?.addEventListener('click',()=>{
    document.getElementById('driverSidebar').classList.remove('open');
    document.getElementById('drvrSidebarOverlay').classList.remove('active');
});
</script>
