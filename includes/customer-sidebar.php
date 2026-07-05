<?php
/**
 * Customer Dashboard Sidebar
 */
$dashUrl  = APP_URL . '/customer';
$active   = $activePage ?? '';
$unreadN  = Notification::getUnreadCount(Auth::id());
$nav = [
    ['href'=>'dashboard.php',     'icon'=>'fa-gauge-high',      'label'=>'Dashboard',       'key'=>'dashboard'],
    ['href'=>'book.php',          'icon'=>'fa-plus-circle',     'label'=>'New Booking',     'key'=>'book'],
    ['href'=>'bookings.php',      'icon'=>'fa-calendar-check',  'label'=>'My Bookings',     'key'=>'bookings'],
    ['href'=>'disputes.php',      'icon'=>'fa-gavel',           'label'=>'Disputes',        'key'=>'disputes'],
    ['href'=>'notifications.php', 'icon'=>'fa-bell',            'label'=>'Notifications',   'key'=>'notifications', 'badge'=>$unreadN],
    ['href'=>'ratings.php',       'icon'=>'fa-star',            'label'=>'My Reviews',      'key'=>'ratings'],
    ['href'=>'profile.php',       'icon'=>'fa-user-circle',     'label'=>'Profile',         'key'=>'profile'],
];
?>
<aside class="customer-sidebar" id="customerSidebar">
    <div class="sidebar-header">
        <a href="<?= APP_URL ?>/" class="sidebar-logo">
            <i class="fa-solid fa-car-side text-warning me-2"></i>
            <span>Drive<span class="text-warning">ForHire</span></span>
        </a>
        <button class="btn btn-link text-white d-lg-none p-0" id="custSidebarClose"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="sidebar-profile">
        <div class="d-flex align-items-center gap-2">
            <?= profilePic($_SESSION['profile_pic']??null, $_SESSION['full_name']??'Customer', 40) ?>
            <div>
                <div class="fw-semibold small text-white"><?= e($_SESSION['full_name']??'Customer') ?></div>
                <span class="badge" style="background:rgba(212,175,55,0.2);color:#d4af37;font-size:10px;"><i class="fa-solid fa-user me-1"></i>Customer</span>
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
<div class="sidebar-overlay d-lg-none" id="custSidebarOverlay"></div>
<script>
document.getElementById('custSidebarClose')?.addEventListener('click',()=>{
    document.getElementById('customerSidebar').classList.remove('open');
    document.getElementById('custSidebarOverlay').classList.remove('active');
});
document.getElementById('custSidebarOverlay')?.addEventListener('click',()=>{
    document.getElementById('customerSidebar').classList.remove('open');
    document.getElementById('custSidebarOverlay').classList.remove('active');
});
</script>
