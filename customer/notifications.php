<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

Auth::requireRole('customer');

$userId = Auth::id();
$page   = max(1, (int)get('page', 1));

// Mark all as read if requested
if (get('action') === 'mark_all') {
    db()->execute("UPDATE notifications SET is_read=1 WHERE user_id=?", [$userId]);
    flash('All notifications marked as read.', 'success');
    redirect(APP_URL . '/customer/notifications.php');
}

// Mark single as read if requested
$markId = (int)get('read', 0);
if ($markId > 0) {
    db()->execute("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?", [$markId, $userId]);
    flash('Notification marked as read.', 'success');
    redirect(APP_URL . '/customer/notifications.php');
}

// Paginate notifications
$result = db()->paginate(
    "SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC",
    [$userId], $page, 10
);

$notifications = $result['data'];
$total         = $result['total'];
$pages         = $result['pages'];

$activePage = 'notifications';
$pageTitle  = 'Notifications — DriveForHire';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/admin.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="admin-body">
<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/customer-sidebar.php'; ?>
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="btn btn-link text-dark p-0 me-3 d-lg-none" onclick="document.getElementById('customerSidebar').classList.toggle('open');document.getElementById('custSidebarOverlay').classList.toggle('active');">
                <i class="fa-solid fa-bars fa-lg"></i>
            </button>
            <div class="topbar-title">
                <h1 class="h5 mb-0 fw-bold">Notifications</h1>
                <small class="text-muted">Stay updated on your booking status</small>
            </div>
            <?php if ($total > 0): ?>
            <div class="ms-auto">
                <a href="?action=mark_all" class="btn btn-sm btn-outline-primary">
                    <i class="fa-solid fa-check-double me-1"></i>Mark All Read
                </a>
            </div>
            <?php endif; ?>
        </header>

        <div class="admin-content">
            <?= renderFlash() ?>

            <div class="dfh-table">
                <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center">
                    <span class="fw-semibold small">Notification History</span>
                    <span class="text-muted small"><?= $total ?> alerts</span>
                </div>
                <div class="p-0">
                    <?php if ($notifications): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($notifications as $n): ?>
                            <div class="list-group-item p-3 d-flex align-items-start gap-3 <?= $n['is_read'] ? '' : 'bg-light border-start border-3 border-primary' ?>">
                                <div class="mt-1" style="flex-shrink:0;">
                                    <?php 
                                    $icon = match($n['type']) {
                                        'success' => ['circle-check', 'text-success'],
                                        'warning' => ['triangle-exclamation', 'text-warning'],
                                        'danger'  => ['circle-xmark', 'text-danger'],
                                        default   => ['info-circle', 'text-info']
                                    };
                                    ?>
                                    <i class="fa-solid fa-<?= $icon[0] ?> <?= $icon[1] ?> fa-lg"></i>
                                </div>
                                <div style="flex:1;">
                                    <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap mb-1">
                                        <h6 class="fw-bold mb-0 text-navy"><?= e($n['title']) ?></h6>
                                        <small class="text-muted"><?= timeAgo($n['created_at']) ?></small>
                                    </div>
                                    <div class="text-muted small mb-2"><?= $n['message'] ?></div>
                                    <div class="d-flex gap-2">
                                        <?php if (!empty($n['related_id'])): ?>
                                        <a href="<?= APP_URL ?>/customer/booking-detail.php?id=<?= $n['related_id'] ?>" class="btn btn-xs btn-outline-secondary" style="font-size:11px;padding:2px 8px;">
                                            <i class="fa-solid fa-eye me-1"></i>View Details
                                        </a>
                                        <?php endif; ?>
                                        <?php if (!$n['is_read']): ?>
                                        <a href="?read=<?= $n['id'] ?>" class="btn btn-xs btn-link text-decoration-none p-0 text-primary small" style="font-size:11px;">
                                            Mark as read
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fa-solid fa-bell-slash fa-3x text-muted mb-3 d-block"></i>
                            <div class="text-muted">No notifications found</div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($pages > 1): ?>
                <div class="p-3 border-top"><?= renderPagination($page, $pages) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
