<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

Auth::requireRole('driver');

$userId = Auth::id();
$db = db();

if (isPost()) {
    $action = post('action', '');
    if ($action === 'mark_all_read') {
        $db->execute("UPDATE notifications SET is_read=1 WHERE user_id=?", [$userId]);
        flash('All notifications marked as read.', 'success');
        redirect(APP_URL . '/driver/notifications.php');
    }
}

// Fetch all notifications
$notifications = $db->fetchAll(
    "SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50",
    [$userId]
);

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
</head>
<body class="admin-body">
<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/driver-sidebar.php'; ?>
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="btn btn-link text-dark p-0 me-3 d-lg-none" onclick="document.getElementById('driverSidebar').classList.toggle('open');document.getElementById('drvrSidebarOverlay').classList.toggle('active');">
                <i class="fa-solid fa-bars fa-lg"></i>
            </button>
            <div class="topbar-title">
                <h1 class="h5 mb-0 fw-bold">Notifications</h1>
            </div>
            <?php if ($notifications): ?>
            <div class="ms-auto">
                <form method="POST">
                    <input type="hidden" name="action" value="mark_all_read">
                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                    <button type="submit" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-check-double me-1"></i>Mark All Read</button>
                </form>
            </div>
            <?php endif; ?>
        </header>

        <div class="admin-content">
            <?= renderFlash() ?>

            <div class="dfh-table p-3">
                <?php if ($notifications): ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($notifications as $n): ?>
                    <div class="list-group-item p-3 border-bottom <?= !$n['is_read'] ? 'bg-light' : '' ?>">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold text-navy"><?= e($n['title']) ?></span>
                            <span class="text-muted small"><?= timeAgo($n['created_at']) ?></span>
                        </div>
                        <p class="mb-0 text-muted small"><?= e($n['message']) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-5">
                    <i class="fa-regular fa-bell-slash fa-3x text-muted mb-3 d-block"></i>
                    <p class="text-muted">No notifications yet</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
