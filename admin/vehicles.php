<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AdminController.php';

Auth::requireRole('admin');

$page   = max(1, (int)get('page', 1));
$search = Security::clean(get('search', ''));
$status = Security::clean(get('status', ''));

$categories = db()->fetchAll("SELECT * FROM vehicle_categories ORDER BY name");

// Handle form submission to add vehicle
$errors = [];
if (isPost()) {
    $action = post('action', '');
    
    if ($action === 'add_vehicle') {
        if (!Auth::verifyCsrf(post('csrf_token'))) {
            $errors[] = 'Invalid CSRF token.';
        } else {
            $data = [
                'make'               => Security::clean(post('make')),
                'model'              => Security::clean(post('model')),
                'year'               => (int)post('year'),
                'registration_no'    => Security::clean(post('registration_no')),
                'color'              => Security::clean(post('color')),
                'category_id'        => (int)post('category_id'),
                'passenger_capacity' => (int)post('passenger_capacity', 4),
                'fuel_type'          => Security::clean(post('fuel_type', 'petrol')),
                'hourly_rate'        => (float)post('hourly_rate', 0),
                'daily_rate'         => (float)post('daily_rate', 0),
            ];
            
            $img = $_FILES['primary_image'] ?? null;
            $result = AdminController::addVehicle($data, $img);
            if ($result['success']) {
                flash('Vehicle added successfully.', 'success');
                redirect(APP_URL . '/admin/vehicles.php');
            } else {
                $errors = $result['errors'];
            }
        }
    } elseif ($action === 'change_status') {
        if (!Auth::verifyCsrf(post('csrf_token'))) {
            flash('Invalid CSRF token.', 'danger');
        } else {
            $vId = (int)post('vehicle_id');
            $newStatus = Security::clean(post('status'));
            $allowed = ['available','in_use','maintenance','inactive'];
            if (in_array($newStatus, $allowed)) {
                db()->execute("UPDATE vehicles SET status=? WHERE id=?", [$newStatus, $vId]);
                flash('Vehicle status updated.', 'success');
            } else {
                flash('Invalid status.', 'danger');
            }
        }
        redirect(APP_URL . '/admin/vehicles.php?page=' . $page . '&search=' . urlencode($search) . '&status=' . urlencode($status));
    }
}

$result   = AdminController::getAllVehicles($page, $search, $status);
$vehicles = $result['data'];
$total    = $result['total'];
$pages    = $result['pages'];

$activePage = 'vehicles';
$pageTitle  = 'Manage Fleet — Admin';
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

            <!-- Filter and Actions Bar -->
            <div class="p-4 rounded-xl border bg-white shadow-sm mb-4">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Search Fleet</label>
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
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-navy btn-sm w-100 text-white" style="background:#1a365d;">Filter</button>
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-warning btn-sm w-100 text-dark fw-bold" data-bs-toggle="modal" data-bs-target="#addVehicleModal">
                            <i class="fa-solid fa-plus me-1"></i>Add Vehicle
                        </button>
                    </div>
                </form>
            </div>

            <!-- Fleet Grid/Table -->
            <div class="dfh-table">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Vehicle Image</th>
                                <th>Vehicle Details</th>
                                <th>Plate Number</th>
                                <th>Category</th>
                                <th>Capacity</th>
                                <th>Rental Rates (TZS)</th>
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
                                    <img src="<?= APP_URL ?>/<?= e($v['primary_image']) ?>" alt="Vehicle" class="img-fluid rounded border object-fit-cover" style="max-height: 50px;">
                                    <?php else: ?>
                                    <div class="bg-light text-muted d-flex align-items-center justify-content-center border rounded" style="width:80px;height:50px;">
                                        <i class="fa-solid fa-car fa-lg"></i>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="fw-bold text-navy small"><?= e($v['make']) ?> <?= e($v['model']) ?></span>
                                    <div class="text-muted small" style="font-size:10px;">Year: <?= e($v['year']) ?> | Color: <?= e($v['color'] ?: 'N/A') ?></div>
                                </td>
                                <td><span class="badge bg-secondary text-white"><?= e($v['registration_no']) ?></span></td>
                                <td><span class="small"><?= e($v['category_name']) ?></span></td>
                                <td><span class="small fw-semibold"><?= e($v['passenger_capacity']) ?> Seats</span></td>
                                <td>
                                    <div class="small"><strong>Hourly:</strong> <?= formatCurrency((float)$v['hourly_rate']) ?></div>
                                    <div class="small text-muted"><strong>Daily:</strong> <?= formatCurrency((float)$v['daily_rate']) ?></div>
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
                                    <span class="badge bg-<?= $badge ?>">
                                        <?= strtoupper($v['status']) ?>
                                    </span>
                                </td>
                                <td>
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
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="fa-solid fa-car-tunnel fa-3x text-muted mb-3 d-block"></i>
                                    <div class="text-muted">No vehicles registered in fleet</div>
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

<!-- Add Vehicle Modal -->
<div class="modal fade" id="addVehicleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content animate-in">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-car me-2"></i>Add New Vehicle</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_vehicle">
                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Make *</label>
                            <input type="text" name="make" class="form-control" required placeholder="e.g. Toyota, Mercedes">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Model *</label>
                            <input type="text" name="model" class="form-control" required placeholder="e.g. Prado, E-Class">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Year *</label>
                            <input type="number" name="year" class="form-control" required min="2000" max="<?= date('Y')+1 ?>" value="<?= date('Y') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Registration Number (Plate) *</label>
                            <input type="text" name="registration_no" class="form-control" required placeholder="e.g. T 123 ABC">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Color</label>
                            <input type="text" name="color" class="form-control" placeholder="e.g. Obsidian Black">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Vehicle Category *</label>
                            <select name="category_id" class="form-select" required>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Capacity (Passengers) *</label>
                            <input type="number" name="passenger_capacity" class="form-control" required min="1" max="50" value="4">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Fuel Type *</label>
                            <select name="fuel_type" class="form-select" required>
                                <option value="petrol">Petrol</option>
                                <option value="diesel">Diesel</option>
                                <option value="hybrid">Hybrid</option>
                                <option value="electric">Electric</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Hourly Rental Rate (TZS) *</label>
                            <input type="number" name="hourly_rate" class="form-control" required min="0" value="20000">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Daily Rental Rate (TZS) *</label>
                            <input type="number" name="daily_rate" class="form-control" required min="0" value="250000">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Vehicle Cover Image</label>
                            <input type="file" name="primary_image" class="form-control" accept="image/*">
                            <small class="text-muted">Upload a high quality vehicle photo (Max: 5MB)</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save me-1"></i>Save Vehicle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
