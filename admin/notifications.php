<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

Auth::requireRole('admin');

$errors = [];
$success = false;

// Fetch all users for specific recipient dropdown
$usersList = db()->fetchAll(
    "SELECT u.id, u.username, up.full_name, u.role 
     FROM users u 
     LEFT JOIN user_profiles up ON up.user_id = u.id 
     WHERE u.status = 'active' AND u.role != 'admin' 
     ORDER BY u.role, up.full_name, u.username"
);

if (isPost()) {
    if (!Auth::verifyCsrf(post('csrf_token'))) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $title   = Security::clean(post('title'));
        $message = post('message'); // Keep HTML if needed or sanitize. Let's clean it nicely
        $messageClean = Security::clean($message);
        $type    = Security::clean(post('type', 'info'));
        $target  = Security::clean(post('target', 'all'));
        $specificUserId = (int)post('specific_user_id', 0);
        
        if (strlen($title) < 3) $errors[] = 'Title must be at least 3 characters.';
        if (strlen($messageClean) < 5) $errors[] = 'Message must be at least 5 characters.';
        
        if (!$errors) {
            $userIds = [];
            
            if ($target === 'all') {
                $userIds = db()->fetchAll("SELECT id FROM users WHERE status='active' AND role != 'admin'");
            } elseif ($target === 'customers') {
                $userIds = db()->fetchAll("SELECT id FROM users WHERE role='customer' AND status='active'");
            } elseif ($target === 'drivers') {
                $userIds = db()->fetchAll("SELECT id FROM users WHERE role='driver' AND status='active'");
            } elseif ($target === 'specific') {
                if ($specificUserId > 0) {
                    $userIds = [['id' => $specificUserId]];
                } else {
                    $errors[] = 'Please select a specific recipient.';
                }
            }
            
            if (!$errors) {
                if ($userIds) {
                    try {
                        db()->beginTransaction();
                        foreach ($userIds as $u) {
                            db()->execute(
                                "INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                                 VALUES (?,?,?,?,0,NOW())",
                                [$u['id'], $title, $messageClean, $type]
                            );
                        }
                        db()->commit();
                        $success = true;
                        flash('Broadcast notification sent successfully.', 'success');
                        redirect(APP_URL . '/admin/notifications.php');
                    } catch (Exception $e) {
                        db()->rollback();
                        $errors[] = 'Failed to send notifications: ' . $e->getMessage();
                    }
                } else {
                    $errors[] = 'No active recipients found for the selected target.';
                }
            }
        }
    }
}

$activePage = 'notifications';
$pageTitle  = 'Broadcast Notifications — Admin';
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
    <?php require_once __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <div class="admin-main">
        <?php require_once __DIR__ . '/../includes/admin-header.php'; ?>

        <div class="admin-content">
            <?= renderFlash() ?>

            <?php if ($errors): ?>
            <div class="alert alert-danger"><?= implode(' ', $errors) ?></div>
            <?php endif; ?>

            <div class="row g-4 justify-content-center">
                <div class="col-lg-8">
                    <div class="p-4 rounded-xl border bg-white shadow-sm">
                        <h5 class="fw-bold mb-4 text-navy"><i class="fa-solid fa-bullhorn me-2"></i>Send Broadcast Notification</h5>
                        
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Target Audience *</label>
                                <select name="target" id="targetAudience" class="form-select" required onchange="toggleSpecificUser(this.value)">
                                    <option value="all">Everyone (All Customers & Drivers)</option>
                                    <option value="customers">All Customers Only</option>
                                    <option value="drivers">All Drivers Only</option>
                                    <option value="specific">Specific User</option>
                                </select>
                            </div>

                            <div class="mb-3" id="specificRecipientGroup" style="display:none;">
                                <label class="form-label fw-semibold">Select Recipient *</label>
                                <select name="specific_user_id" class="form-select">
                                    <option value="">-- Choose User --</option>
                                    <?php foreach ($usersList as $u): ?>
                                    <option value="<?= $u['id'] ?>">
                                        [<?= ucfirst($u['role']) ?>] <?= e($u['full_name'] ?: $u['username']) ?> (@<?= e($u['username']) ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Notification Type *</label>
                                <div class="d-flex gap-3 flex-wrap">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="type" id="type_info" value="info" checked>
                                        <label class="form-check-label text-info fw-semibold" for="type_info"><i class="fa-solid fa-info-circle me-1"></i>Info</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="type" id="type_success" value="success">
                                        <label class="form-check-label text-success fw-semibold" for="type_success"><i class="fa-solid fa-check-circle me-1"></i>Success</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="type" id="type_warning" value="warning">
                                        <label class="form-check-label text-warning fw-semibold" for="type_warning"><i class="fa-solid fa-exclamation-triangle me-1"></i>Warning</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="type" id="type_danger" value="danger">
                                        <label class="form-check-label text-danger fw-semibold" for="type_danger"><i class="fa-solid fa-circle-xmark me-1"></i>Alert</label>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Subject / Title *</label>
                                <input type="text" name="title" class="form-control" placeholder="e.g. Scheduled System Maintenance" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Message Body *</label>
                                <textarea name="message" class="form-control" rows="6" placeholder="Type notification content here..." required></textarea>
                            </div>

                            <button type="submit" class="btn btn-navy text-white w-100 py-2 fw-semibold" style="background:#1a365d;">
                                <i class="fa-solid fa-paper-plane me-1"></i>Broadcast Notification
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSpecificUser(val) {
    const group = document.getElementById('specificRecipientGroup');
    if (val === 'specific') {
        group.style.display = 'block';
        group.querySelector('select').setAttribute('required', '');
    } else {
        group.style.display = 'none';
        group.querySelector('select').removeAttribute('required');
    }
}
</script>
</body>
</html>
