<?php
$dashUrl = APP_URL . '/owner';
$active  = $activePage ?? '';
$nav = [
    ['href'=>'dashboard.php',     'icon'=>'fa-gauge-high',    'label'=>'Dashboard',     'key'=>'dashboard'],
    ['href'=>'vehicles.php',      'icon'=>'fa-car',           'label'=>'My Vehicles',    'key'=>'vehicles'],
    ['href'=>'earnings.php',      'icon'=>'fa-wallet',        'label'=>'My Earnings',    'key'=>'earnings'],
    ['href'=>'disputes.php',      'icon'=>'fa-gavel',         'label'=>'Disputes',       'key'=>'disputes'],
    ['href'=>'profile.php',       'icon'=>'fa-user-circle',   'label'=>'Profile',       'key'=>'profile'],
    ['href'=>'notifications.php', 'icon'=>'fa-bell',          'label'=>'Notifications', 'key'=>'notifications', 'badge'=>Notification::getUnreadCount(Auth::id())],
];
?>
<aside class="customer-sidebar" id="ownerSidebar">
    <div class="sidebar-header">
        <a href="<?= APP_URL ?>/" class="sidebar-logo">
            <i class="fa-solid fa-car-side text-warning me-2"></i>
            <span>Drive<span class="text-warning">ForHire</span></span>
        </a>
        <button class="btn btn-link text-white d-lg-none p-0" id="ownSidebarClose"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="sidebar-profile">
        <div class="d-flex align-items-center gap-2">
            <?= profilePic($_SESSION['profile_pic']??null, $_SESSION['full_name']??'Owner', 40) ?>
            <div>
                <div class="fw-semibold small text-white"><?= e($_SESSION['full_name']??'Owner') ?></div>
                <span class="badge bg-warning text-dark" style="font-size:10px;"><i class="fa-solid fa-user-tie me-1"></i>Owner</span>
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

        <?php if (Auth::isDriver()): ?>
        <div class="px-3 py-2 text-white-50 small fw-bold text-uppercase" style="font-size:10px;margin-top:20px;">Role Switch</div>
        <a href="<?= APP_URL ?>/driver/dashboard.php" class="sidebar-link text-success">
            <i class="fa-solid fa-id-badge sidebar-icon text-success"></i>
            <span class="sidebar-label">Switch to Driver</span>
        </a>
        <?php endif; ?>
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
<div class="sidebar-overlay d-lg-none" id="ownSidebarOverlay"></div>
<script>
document.getElementById('ownSidebarClose')?.addEventListener('click',()=>{
    document.getElementById('ownerSidebar').classList.remove('open');
    document.getElementById('ownSidebarOverlay').classList.remove('active');
});
document.getElementById('ownSidebarOverlay')?.addEventListener('click',()=>{
    document.getElementById('ownerSidebar').classList.remove('open');
    document.getElementById('ownSidebarOverlay').classList.remove('active');
});
</script>
