<?php
/**
 * Admin Top Header Bar
 * @var string $pageTitle
 */
if (!isset($pageTitle)) $pageTitle = 'Admin Panel';
$unread = Notification::getUnreadCount(Auth::id());
?>
<header class="admin-topbar" id="adminTopbar">
    <!-- Mobile toggle -->
    <button class="btn btn-link text-dark p-0 me-3 d-lg-none" id="sidebarToggle">
        <i class="fa-solid fa-bars fa-lg"></i>
    </button>

    <!-- Page title -->
    <div class="topbar-title">
        <h1 class="h5 mb-0 fw-bold"><?= e($pageTitle) ?></h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/admin/dashboard.php" class="text-muted text-decoration-none">Admin</a></li>
                <li class="breadcrumb-item active text-muted small"><?= e($pageTitle) ?></li>
            </ol>
        </nav>
    </div>

    <div class="ms-auto d-flex align-items-center gap-3">

        <!-- Global Search -->
        <div class="admin-search d-none d-md-block">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light border-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" id="globalSearch" class="form-control bg-light border-0" placeholder="Search bookings, drivers, customers...">
            </div>
            <div class="global-search-results" id="searchResults" style="display:none;"></div>
        </div>

        <!-- Notifications -->
        <div class="dropdown">
            <button class="btn btn-light btn-sm position-relative rounded-pill px-3" data-bs-toggle="dropdown">
                <i class="fa-solid fa-bell text-muted"></i>
                <?php if ($unread > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:9px;"><?= $unread > 9 ? '9+' : $unread ?></span>
                <?php endif; ?>
            </button>
            <div class="dropdown-menu dropdown-menu-end p-0 shadow" style="width:320px;max-height:380px;overflow-y:auto;">
                <div class="p-3 bg-primary text-white d-flex justify-content-between">
                    <strong class="small"><i class="fa-solid fa-bell me-1"></i>Notifications</strong>
                    <a href="#" class="text-white text-decoration-none small" onclick="fetch('<?= APP_URL ?>/api/notifications.php?action=mark_all')">Mark all read</a>
                </div>
                <?php
                $adminNotifs = Notification::getUnread(Auth::id(), 5);
                foreach ($adminNotifs as $n): ?>
                <a class="dropdown-item border-bottom py-2 px-3 small notif-item <?= !$n['is_read'] ? 'bg-light' : '' ?>" href="#" data-id="<?= $n['id'] ?>">
                    <div class="fw-semibold"><?= e($n['title']) ?></div>
                    <div class="text-muted"><?= e(strip_tags($n['message'])) ?></div>
                    <div class="text-muted" style="font-size:11px;"><?= timeAgo($n['created_at']) ?></div>
                </a>
                <?php endforeach; ?>
                <?php if (!$adminNotifs): ?>
                <div class="text-center text-muted py-3 small">No new notifications</div>
                <?php endif; ?>
                <div class="p-2 text-center border-top">
                    <a href="<?= APP_URL ?>/admin/notifications.php" class="small text-primary">View all</a>
                </div>
            </div>
        </div>

        <!-- Theme toggle -->
        <button class="btn btn-light btn-sm rounded-pill px-3" id="themeToggle" title="Toggle dark mode">
            <i class="fa-solid fa-circle-half-stroke text-muted"></i>
        </button>

        <!-- Admin user dropdown -->
        <div class="dropdown">
            <button class="btn btn-light btn-sm d-flex align-items-center gap-2 rounded-pill px-3" data-bs-toggle="dropdown">
                <?= profilePic($_SESSION['profile_pic']??null, $_SESSION['full_name']??'A', 28) ?>
                <span class="d-none d-md-inline small fw-semibold"><?= e(explode(' ', $_SESSION['full_name']??'Admin')[0]) ?></span>
                <i class="fa-solid fa-chevron-down fa-xs text-muted"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
                <li class="dropdown-header">
                    <div class="fw-semibold"><?= e($_SESSION['full_name']??'Admin') ?></div>
                    <div class="text-muted small"><?= e($_SESSION['email']??'') ?></div>
                </li>
                <li><hr class="dropdown-divider m-1"></li>
                <li><a class="dropdown-item" href="<?= APP_URL ?>/admin/settings.php"><i class="fa-solid fa-gear me-2 text-muted"></i>Settings</a></li>
                <li><a class="dropdown-item text-danger" href="<?= APP_URL ?>/auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
            </ul>
        </div>
    </div>
</header>

<script>
// Global search
const gsInput = document.getElementById('globalSearch');
const gsResults = document.getElementById('searchResults');
if(gsInput) {
    let gsTimer;
    gsInput.addEventListener('input', function() {
        clearTimeout(gsTimer);
        const q = this.value.trim();
        if(q.length < 2) { gsResults.style.display='none'; return; }
        gsTimer = setTimeout(() => {
            fetch(`<?= APP_URL ?>/api/search.php?q=${encodeURIComponent(q)}`)
                .then(r=>r.json()).then(data => {
                    let html = '';
                    if(data.bookings?.length) {
                        html += '<div class="p-2 small text-muted fw-semibold border-bottom">Bookings</div>';
                        data.bookings.forEach(b => {
                            html += `<a href="<?= APP_URL ?>/admin/booking-detail.php?id=${b.id}" class="dropdown-item small py-1">${b.booking_ref} — ${b.customer_name||''} <span class="float-end">${b.status}</span></a>`;
                        });
                    }
                    if(data.drivers?.length) {
                        html += '<div class="p-2 small text-muted fw-semibold border-bottom">Drivers</div>';
                        data.drivers.forEach(d => {
                            html += `<a href="<?= APP_URL ?>/admin/driver-detail.php?id=${d.id}" class="dropdown-item small py-1">${d.full_name} — ${d.phone}</a>`;
                        });
                    }
                    if(data.customers?.length) {
                        html += '<div class="p-2 small text-muted fw-semibold border-bottom">Customers</div>';
                        data.customers.forEach(c => {
                            html += `<a href="<?= APP_URL ?>/admin/customers.php?id=${c.id}" class="dropdown-item small py-1">${c.full_name||c.email}</a>`;
                        });
                    }
                    if(!html) html = '<div class="p-3 text-muted small text-center">No results found</div>';
                    gsResults.innerHTML = html;
                    gsResults.style.display='block';
                });
        }, 300);
    });
    document.addEventListener('click', e => { if(!gsInput.contains(e.target)) gsResults.style.display='none'; });
}

// Sidebar toggle
const sidebarToggle = document.getElementById('sidebarToggle');
const sidebarClose  = document.getElementById('sidebarToggleClose');
const overlay       = document.getElementById('sidebarOverlay');
const sidebar       = document.getElementById('adminSidebar');
if(sidebarToggle) sidebarToggle.addEventListener('click', () => { sidebar.classList.toggle('open'); overlay.classList.toggle('active'); });
if(sidebarClose)  sidebarClose.addEventListener('click',  () => { sidebar.classList.remove('open'); overlay.classList.remove('active'); });
if(overlay)       overlay.addEventListener('click', () => { sidebar.classList.remove('open'); overlay.classList.remove('active'); });

// Theme toggle
const themeBtn = document.getElementById('themeToggle');
if(themeBtn) {
    const saved = localStorage.getItem('dfh-theme');
    if(saved === 'dark') document.body.classList.add('dark-mode');
    themeBtn.addEventListener('click', () => {
        document.body.classList.toggle('dark-mode');
        localStorage.setItem('dfh-theme', document.body.classList.contains('dark-mode') ? 'dark' : 'light');
    });
}

// Notif click
document.querySelectorAll('.notif-item[data-id]').forEach(el => {
    el.addEventListener('click', () => {
        fetch(`<?= APP_URL ?>/api/notifications.php?action=mark_read&id=${el.dataset.id}`);
        el.classList.remove('bg-light');
    });
});
</script>
