<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

Auth::requireRole('owner');

$userId = Auth::id();
$db = db();

$page   = max(1, (int)get('page', 1));
$search = Security::clean(get('search', ''));
$status = Security::clean(get('status', ''));

// Handle form submission to change status
if (isPost()) {
    $action = post('action', '');
    if ($action === 'change_status') {
        if (!Auth::verifyCsrf(post('csrf_token'))) {
            flash('Invalid request. Refresh and try again.', 'danger');
        } else {
            $vId = (int)post('vehicle_id');
            $newStatus = Security::clean(post('status'));
            $allowed = ['available', 'maintenance', 'inactive'];
            
            // Verify ownership first!
            $vehicle = $db->fetchOne("SELECT id FROM vehicles WHERE id=? AND owner_id=?", [$vId, $userId]);
            if ($vehicle && in_array($newStatus, $allowed)) {
                $db->execute("UPDATE vehicles SET status=? WHERE id=?", [$newStatus, $vId]);
                flash('Vehicle status updated successfully.', 'success');
            } else {
                flash('Unauthorized or invalid status modification.', 'danger');
            }
        }
        redirect(APP_URL . '/owner/vehicles.php?page=' . $page . '&search=' . urlencode($search) . '&status=' . urlencode($status));
    }
}

// Build query
$where = "WHERE v.owner_id = ?";
$params = [$userId];

if ($search) {
    $where .= " AND (v.make LIKE ? OR v.model LIKE ? OR v.registration_no LIKE ?)";
    $s = "%{$search}%";
    $params[] = $s;
    $params[] = $s;
    $params[] = $s;
}
if ($status) {
    $where .= " AND v.status = ?";
    $params[] = $status;
}

$sql = "SELECT v.*, vc.name AS category_name 
        FROM vehicles v 
        LEFT JOIN vehicle_categories vc ON vc.id = v.category_id 
        {$where} ORDER BY v.created_at DESC";

$result   = $db->paginate($sql, $params, $page, 10);
$vehicles = $result['data'];
$total    = $result['total'];
$pages    = $result['pages'];

$activePage = 'vehicles';
$pageTitle  = 'My Vehicles — DriveForHire';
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
    <?php require_once __DIR__ . '/../includes/owner-sidebar.php'; ?>
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="btn btn-link text-dark p-0 me-3 d-lg-none" onclick="document.getElementById('ownerSidebar').classList.toggle('open');document.getElementById('ownSidebarOverlay').classList.toggle('active');">
                <i class="fa-solid fa-bars fa-lg"></i>
            </button>
            <div class="topbar-title">
                <h1 class="h5 mb-0 fw-bold">My Vehicles</h1>
            </div>
        </header>

        <div class="admin-content">
            <?= renderFlash() ?>

            <!-- Filter and Actions Bar -->
            <div class="p-4 rounded-xl border bg-white shadow-sm mb-4">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Search Vehicles</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by make, model, plate..." value="<?= e($search) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="">All Statuses</option>
                            <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Available</option>
                            <option value="in_use" <?= $status === 'in_use' ? 'selected' : '' ?>>In Use</option>
                            <option value="maintenance" <?= $status === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-2 col-6">
                        <button type="submit" class="btn btn-navy btn-sm w-100 text-white" style="background:#1a365d;">Filter</button>
                    </div>
                    <div class="col-md-2 col-6">
                        <a href="<?= APP_URL ?>/owner/vehicle-add.php" class="btn btn-warning btn-sm w-100 text-dark fw-bold">
                            <i class="fa-solid fa-plus me-1"></i>Add Vehicle
                        </a>
                    </div>
                </form>
            </div>

            <!-- Vehicles Table -->
            <div class="dfh-table">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>Vehicle Details</th>
                                <th>Plate Number</th>
                                <th>Category</th>
                                <th>Rates</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($vehicles): ?>
                            <?php foreach ($vehicles as $v): ?>
                            <tr>
                                <td style="width: 100px;">
                                    <?php if (!empty($v['primary_image'])): ?>
                                    <img src="<?= APP_URL ?>/<?= e($v['primary_image']) ?>" alt="Vehicle" class="img-fluid rounded border" style="max-height:50px;">
                                    <?php else: ?>
                                    <div class="bg-light text-muted d-flex align-items-center justify-content-center border rounded" style="width:80px;height:50px;">
                                        <i class="fa-solid fa-car fa-lg"></i>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="fw-bold text-navy small"><?= e($v['make']) ?> <?= e($v['model']) ?></span>
                                    <div class="text-muted small" style="font-size:10px;">Color: <?= e($v['color'] ?: 'N/A') ?> | Year: <?= e($v['year']) ?></div>
                                </td>
                                <td><span class="badge bg-secondary text-white"><?= e($v['registration_no']) ?></span></td>
                                <td><span class="small"><?= e($v['category_name']) ?></span></td>
                                <td>
                                    <div class="small">Hourly: <?= formatCurrency((float)$v['hourly_rate']) ?></div>
                                    <div class="small text-muted">Daily: <?= formatCurrency((float)$v['daily_rate']) ?></div>
                                </td>
                                <td>
                                    <?php 
                                    $badge = match($v['status']) {
                                        'available'   => 'success',
                                        'in_use'      => 'info',
                                        'maintenance' => 'warning text-dark',
                                        default       => 'danger'
                                    };
                                    ?>
                                    <span class="badge bg-<?= $badge ?>"><?= strtoupper($v['status']) ?></span>
                                </td>
                                <td>
                                    <?php if ($v['status'] !== 'in_use'): ?>
                                    <div class="dropdown">
                                        <button class="btn btn-xs btn-outline-secondary dropdown-toggle" style="font-size:11px;padding:3px 8px;" data-bs-toggle="dropdown">
                                            Status
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end" style="font-size:12px;">
                                            <li><h6 class="dropdown-header">Update Status</h6></li>
                                            <li>
                                                <form method="POST">
                                                    <input type="hidden" name="action" value="change_status">
                                                    <input type="hidden" name="vehicle_id" value="<?= $v['id'] ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                                    <input type="hidden" name="status" value="available">
                                                    <button type="submit" class="dropdown-item">Available</button>
                                                </form>
                                            </li>
                                            <li>
                                                <form method="POST">
                                                    <input type="hidden" name="action" value="change_status">
                                                    <input type="hidden" name="vehicle_id" value="<?= $v['id'] ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                                    <input type="hidden" name="status" value="maintenance">
                                                    <button type="submit" class="dropdown-item">Maintenance</button>
                                                </form>
                                            </li>
                                            <li>
                                                <form method="POST">
                                                    <input type="hidden" name="action" value="change_status">
                                                    <input type="hidden" name="vehicle_id" value="<?= $v['id'] ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                                    <input type="hidden" name="status" value="inactive">
                                                    <button type="submit" class="dropdown-item">Inactive</button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                    <?php else: ?>
                                    <span class="text-muted small">On Active Trip</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <i class="fa-solid fa-car-tunnel fa-3x text-muted mb-3 d-block"></i>
                                    <div class="text-muted">No vehicles found matching filters</div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pages > 1): ?>
                <div class="p-3 border-top"><?= renderPagination($page, $pages, '?search=' . urlencode($search) . '&status=' . urlencode($status)) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
