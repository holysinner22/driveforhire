<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AdminController.php';

Auth::requireRole('admin');

$page     = max(1, (int)get('page', 1));
$status   = Security::clean(get('status', ''));
$type     = Security::clean(get('booking_type', ''));
$dateFrom = Security::clean(get('date_from', ''));
$dateTo   = Security::clean(get('date_to', ''));
$search   = Security::clean(get('search', ''));

$filters = [
    'status'    => $status,
    'type'      => $type,
    'date_from' => $dateFrom,
    'date_to'   => $dateTo,
    'search'    => $search,
];

$result   = AdminController::getAllBookings($page, $filters);
$bookings = $result['data'];
$total    = $result['total'];
$pages    = $result['pages'];

$statusOptions = [
    'pending'              => 'Pending Approval',
    'awaiting_payment'     => 'Awaiting Payment',
    'payment_verification' => 'Verifying Payment',
    'confirmed'            => 'Confirmed',
    'assigned'             => 'Assigned',
    'in_progress'          => 'In Progress',
    'completed'            => 'Completed',
    'cancelled'            => 'Cancelled',
];

$activePage = 'bookings';
$pageTitle  = 'Manage Bookings — Admin';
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

            <!-- Filter Panel -->
            <div class="p-4 rounded-xl border bg-white shadow-sm mb-4">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Search Reference/Client</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="e.g. BK/2025/00001" value="<?= e($search) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="">All Statuses</option>
                            <?php foreach ($statusOptions as $val => $lbl): ?>
                            <option value="<?= $val ?>" <?= $status === $val ? 'selected' : '' ?>><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Service Type</label>
                        <select name="booking_type" class="form-select form-select-sm">
                            <option value="">All Types</option>
                            <option value="driver_only" <?= $type === 'driver_only' ? 'selected' : '' ?>>Driver Only</option>
                            <option value="vehicle_only" <?= $type === 'vehicle_only' ? 'selected' : '' ?>>Vehicle Only</option>
                            <option value="driver_vehicle" <?= $type === 'driver_vehicle' ? 'selected' : '' ?>>Driver + Vehicle</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Travel Date From</label>
                        <input type="date" name="date_from" class="form-control form-control-sm" value="<?= e($dateFrom) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Travel Date To</label>
                        <input type="date" name="date_to" class="form-control form-control-sm" value="<?= e($dateTo) ?>">
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="submit" class="btn btn-navy btn-sm w-100 text-white" style="background:#1a365d;">Filter</button>
                    </div>
                </form>
            </div>

            <!-- Bookings List -->
            <div class="dfh-table">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Client Details</th>
                                <th>Service Type</th>
                                <th>Itinerary & Schedule</th>
                                <th>Assigned Resources</th>
                                <th>Billing</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($bookings): ?>
                            <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td>
                                    <span class="fw-bold text-navy small"><?= e($b['booking_ref']) ?></span>
                                    <div class="text-muted" style="font-size:10px;">Created: <?= formatDate($b['created_at']) ?></div>
                                </td>
                                <td>
                                    <span class="small fw-semibold"><?= e($b['customer_name'] ?: $b['full_name']) ?></span><br>
                                    <small class="text-muted"><i class="fa-solid fa-phone me-1"></i><?= e($b['phone']) ?></small>
                                </td>
                                <td><?= bookingTypeLabel($b['booking_type']) ?></td>
                                <td>
                                    <?php if ($b['booking_type'] === 'driver_vehicle'): ?>
                                    <div class="small"><strong>From:</strong> <?= e($b['pickup_location']) ?></div>
                                    <div class="small text-muted"><strong>To:</strong> <?= e($b['destination']) ?></div>
                                    <?php endif; ?>
                                    <div class="small fw-semibold mt-1"><i class="fa-regular fa-calendar me-1"></i><?= formatDate($b['travel_date']) ?> at <?= substr($b['travel_time'], 0, 5) ?></div>
                                </td>
                                <td>
                                    <?php if ($b['driver_name']): ?>
                                    <div class="small"><i class="fa-solid fa-user-tie text-muted me-1"></i><?= e($b['driver_name']) ?></div>
                                    <?php endif; ?>
                                    <?php if ($b['booking_type'] !== 'driver_only'): ?>
                                        <?php if (!empty($b['vehicle_id'])): ?>
                                        <div class="small text-muted"><i class="fa-solid fa-car text-muted me-1"></i><?= e($b['vehicle_make'] . ' ' . $b['vehicle_model']) ?> (<?= e($b['vehicle_reg']) ?>)</div>
                                        <?php else: ?>
                                        <div class="small text-danger"><i class="fa-solid fa-circle-xmark me-1"></i>Unassigned Vehicle</div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if (empty($b['driver_name']) && $b['booking_type'] !== 'vehicle_only'): ?>
                                        <div class="small text-danger"><i class="fa-solid fa-circle-xmark me-1"></i>Unassigned Driver</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="fw-semibold small"><?= formatCurrency((float)$b['total_amount']) ?></span><br>
                                    <?= paymentStatusBadge($b['payment_status'] ?? 'pending') ?>
                                </td>
                                <td><?= bookingStatusBadge($b['status']) ?></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <!-- Assign Modal Trigger -->
                                        <?php if (in_array($b['status'], ['confirmed', 'assigned'])): ?>
                                        <button class="btn btn-xs btn-outline-warning text-dark" style="font-size:11px;padding:3px 8px;" title="Assign Resources"
                                                onclick="openAssignModal(<?= $b['id'] ?>, '<?= e($b['booking_ref']) ?>', '<?= $b['travel_date'] ?>', '<?= $b['booking_type'] ?>')">
                                            <i class="fa-solid fa-user-gear"></i>
                                        </button>
                                        <?php endif; ?>

                                        <!-- Update Status Dropdown -->
                                        <div class="dropdown">
                                            <button class="btn btn-xs btn-outline-secondary dropdown-toggle" style="font-size:11px;padding:3px 8px;" data-bs-toggle="dropdown">
                                                <i class="fa-solid fa-cog"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end" style="font-size:12px;">
                                                <li><h6 class="dropdown-header">Set Status</h6></li>
                                                <?php foreach ($statusOptions as $val => $lbl): ?>
                                                <li><a class="dropdown-item" href="javascript:void(0)" onclick="updateStatus(<?= $b['id'] ?>, '<?= $val ?>')"><?= $lbl ?></a></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="fa-solid fa-calendar-xmark fa-3x text-muted mb-3 d-block"></i>
                                    <div class="text-muted">No bookings matching filter criteria</div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pages > 1): ?>
                <div class="p-3 border-top"><?= renderPagination($page, $pages, '?search=' . urlencode($search) . '&status=' . urlencode($status) . '&booking_type=' . urlencode($type) . '&date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo)) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Resource Assignment Modal -->
<div class="modal fade" id="assignModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content animate-in">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-user-plus me-2"></i>Assign Resources</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="assignForm">
                <input type="hidden" name="action" value="assign">
                <input type="hidden" name="booking_id" id="assignBookingId">
                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                
                <div class="modal-body">
                    <p class="mb-3">Booking Ref: <strong id="assignRef"></strong> on <strong id="assignDate"></strong></p>
                    
                    <div class="mb-3" id="driverSelectGroup">
                        <label class="form-label fw-semibold">Select Driver</label>
                        <select name="driver_id" id="assignDriverSelect" class="form-select">
                            <option value="">-- No Driver --</option>
                        </select>
                    </div>

                    <div class="mb-3" id="vehicleSelectGroup">
                        <label class="form-label fw-semibold">Select Vehicle</label>
                        <select name="vehicle_id" id="assignVehicleSelect" class="form-select">
                            <option value="">-- No Vehicle --</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save me-1"></i>Confirm Assignment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
async function openAssignModal(id, ref, date, type) {
    document.getElementById('assignBookingId').value = id;
    document.getElementById('assignRef').textContent = ref;
    document.getElementById('assignDate').textContent = date;

    const driverSelect = document.getElementById('assignDriverSelect');
    const vehicleSelect = document.getElementById('assignVehicleSelect');

    driverSelect.innerHTML = '<option value="">-- No Driver --</option>';
    vehicleSelect.innerHTML = '<option value="">-- No Vehicle --</option>';

    if (type === 'vehicle_only') {
        document.getElementById('driverSelectGroup').style.display = 'none';
        document.getElementById('vehicleSelectGroup').style.display = 'block';
    } else if (type === 'driver_only') {
        document.getElementById('driverSelectGroup').style.display = 'block';
        document.getElementById('vehicleSelectGroup').style.display = 'none';
    } else {
        document.getElementById('driverSelectGroup').style.display = 'block';
        document.getElementById('vehicleSelectGroup').style.display = 'block';
    }

    try {
        // Fetch drivers
        if (type !== 'vehicle_only') {
            const dr = await fetch(`<?= APP_URL ?>/api/bookings.php?action=available_drivers&date=${date}`, {
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            });
            const dd = await dr.json();
            if (dd.success) {
                dd.drivers.forEach(driver => {
                    const opt = document.createElement('option');
                    opt.value = driver.id;
                    opt.textContent = `${driver.full_name} (Rating: ${driver.rating} | ${driver.is_available}) ${driver.conflict > 0 ? '⚠️ BUSY' : ''}`;
                    if (driver.conflict > 0) opt.disabled = true;
                    driverSelect.appendChild(opt);
                });
            }
        }

        // Fetch vehicles
        if (type !== 'driver_only') {
            const vr = await fetch(`<?= APP_URL ?>/api/bookings.php?action=available_vehicles&date=${date}`, {
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            });
            const vd = await vr.json();
            if (vd.success) {
                vd.vehicles.forEach(vehicle => {
                    const opt = document.createElement('option');
                    opt.value = vehicle.id;
                    opt.textContent = `${vehicle.make} ${vehicle.model} (${vehicle.registration_no}) ${vehicle.conflict > 0 ? '⚠️ BUSY' : ''}`;
                    if (vehicle.conflict > 0) opt.disabled = true;
                    vehicleSelect.appendChild(opt);
                });
            }
        }

        new bootstrap.Modal(document.getElementById('assignModal')).show();
    } catch(e) {
        alert('Failed to load available resources.');
    }
}

document.getElementById('assignForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const fd = new FormData(this);
    try {
        const r = await fetch('<?= APP_URL ?>/api/bookings.php', {
            method: 'POST',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            body: fd
        });
        const d = await r.json();
        if (d.success) {
            alert('Resources assigned successfully.');
            location.reload();
        } else {
            alert(d.message || 'Failed to assign resources.');
        }
    } catch(err) {
        alert('Network error.');
    }
});

async function updateStatus(bookingId, status) {
    if (!confirm(`Are you sure you want to change status to "${status.replace('_', ' ')}"?`)) return;
    const fd = new FormData();
    fd.append('action', 'status');
    fd.append('booking_id', bookingId);
    fd.append('status', status);
    fd.append('csrf_token', '<?= Auth::csrfToken() ?>');

    try {
        const r = await fetch('<?= APP_URL ?>/api/bookings.php', {
            method: 'POST',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            body: fd
        });
        const d = await r.json();
        if (d.success) {
            location.reload();
        } else {
            alert('Failed to update status.');
        }
    } catch(err) {
        alert('Network error.');
    }
}
</script>
</body>
</html>
