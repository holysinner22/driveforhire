<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AdminController.php';

Auth::requireRole('admin');

$page   = max(1, (int)get('page', 1));
$search = Security::clean(get('search', ''));

// Toggle Status post request
if (isPost() && post('action') === 'toggle_status') {
    if (!Auth::verifyCsrf(post('csrf_token'))) {
        flash('Invalid CSRF token.', 'danger');
    } else {
        $userId = (int)post('user_id');
        $result = AdminController::toggleCustomerStatus($userId, Auth::id());
        if ($result['success']) {
            flash("Customer account is now {$result['new_status']}.", 'success');
        } else {
            flash($result['message'], 'danger');
        }
    }
    redirect(APP_URL . '/admin/customers.php?page=' . $page . '&search=' . urlencode($search));
}

$result    = AdminController::getAllCustomers($page, $search);
$customers = $result['data'];
$total     = $result['total'];
$pages     = $result['pages'];

$activePage = 'customers';
$pageTitle  = 'Manage Customers — Admin';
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

            <!-- Search Bar -->
            <div class="p-4 rounded-xl border bg-white shadow-sm mb-4">
                <form method="GET" class="row g-3">
                    <div class="col-md-9">
                        <input type="text" name="search" class="form-control" placeholder="Search by name, email, phone, or organization..." value="<?= e($search) ?>">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-navy w-100 text-white" style="background:#1a365d;">
                            <i class="fa-solid fa-magnifying-glass me-1"></i>Search
                        </button>
                    </div>
                </form>
            </div>

            <!-- Customers Directory -->
            <div class="dfh-table">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Customer Name</th>
                                <th>Contact Information</th>
                                <th>Organization</th>
                                <th class="text-center">Total Bookings</th>
                                <th class="text-end">Total Spent</th>
                                <th>Registered</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($customers): ?>
                            <?php foreach ($customers as $c): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div style="width:36px;height:36px;border-radius:50%;background:#e2e8f0;display:flex;align-items:center;justify-content:center;" class="fw-bold text-navy">
                                            <?= strtoupper(substr($c['full_name'] ?: $c['username'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <span class="fw-bold small"><?= e($c['full_name'] ?: $c['username']) ?></span>
                                            <div class="text-muted small" style="font-size:10px;">@<?= e($c['username']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="small"><?= e($c['email']) ?></span><br>
                                    <small class="text-muted"><i class="fa-solid fa-phone me-1"></i><?= e($c['phone'] ?: 'N/A') ?></small>
                                </td>
                                <td><span class="small"><?= e($c['organization'] ?: 'Individual') ?></span></td>
                                <td class="text-center fw-semibold text-navy"><?= e($c['booking_count']) ?></td>
                                <td class="text-end fw-semibold text-success"><?= formatCurrency((float)$c['total_spent']) ?></td>
                                <td><span class="small"><?= formatDate($c['created_at']) ?></span></td>
                                <td>
                                    <span class="badge bg-<?= $c['status'] === 'active' ? 'success' : 'danger' ?> text-white">
                                        <?= strtoupper(e($c['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Change status for this customer?')">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="user_id" value="<?= $c['id'] ?>">
                                        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                        <?php if ($c['status'] === 'active'): ?>
                                        <button type="submit" class="btn btn-xs btn-outline-danger" style="font-size:11px;padding:3px 8px;">
                                            <i class="fa-solid fa-ban me-1"></i>Suspend
                                        </button>
                                        <?php else: ?>
                                        <button type="submit" class="btn btn-xs btn-success" style="font-size:11px;padding:3px 8px;">
                                            <i class="fa-solid fa-check me-1"></i>Activate
                                        </button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="fa-solid fa-users-slash fa-3x text-muted mb-3 d-block"></i>
                                    <div class="text-muted">No customers found</div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pages > 1): ?>
                <div class="p-3 border-top"><?= renderPagination($page, $pages, '?search=' . urlencode($search)) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
