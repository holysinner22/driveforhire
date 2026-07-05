<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/DriverController.php';

Auth::requireRole('driver');

$userId = Auth::id();
$driver = DriverController::getDriverByUserId($userId);

if (!$driver) {
    flash('Driver profile not found.', 'danger');
    redirect(APP_URL . '/auth/login.php');
}

$driverId = $driver['id'];
$page     = max(1, (int)get('page', 1));
$status   = Security::clean(get('status', ''));

// Filter assignments
$result    = DriverController::getAssignedBookings($driverId, $page, $status);
$bookings  = $result['data'];
$total     = $result['total'];
$pages     = $result['pages'];

$statusOptions = [
    ''            => 'All Bookings',
    'assigned'    => 'Assigned',
    'in_progress' => 'In Progress',
    'completed'   => 'Completed',
];

$activePage = 'bookings';
$pageTitle  = 'My Assignments — DriveForHire';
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
            <div class="topbar-title"><h1 class="h5 mb-0 fw-bold">My Assignments</h1></div>
        </header>

        <div class="admin-content">
            <?= renderFlash() ?>

            <!-- Filter Bar -->
            <div class="filters-bar mb-4">
                <div class="fw-semibold small me-2">Filter:</div>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($statusOptions as $val => $label): ?>
                    <a href="?status=<?= urlencode($val) ?>" class="btn btn-sm <?= $status === $val ? 'btn-navy' : 'btn-outline-secondary' ?>"
                       style="<?= $status === $val ? 'background:#1a365d;color:white;' : '' ?>border-radius:50px;font-size:12px;">
                        <?= $label ?>
                    </a>
                    <?php endforeach; ?>
                </div>
                <span class="ms-auto text-muted small"><?= $total ?> assignment(s)</span>
            </div>

            <!-- Bookings List -->
            <div class="dfh-table">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Customer Details</th>
                                <th>Route</th>
                                <th>Schedule</th>
                                <th>Vehicle</th>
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
                                    <?php if ($b['vip_required']): ?>
                                    <div class="mt-1"><span class="badge" style="background:#d4af37;color:#0f2241;"><i class="fa-solid fa-crown me-1"></i>VIP</span></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="small fw-semibold"><?= e($b['customer_name']) ?></span><br>
                                    <small class="text-muted"><i class="fa-solid fa-phone me-1"></i><?= e($b['phone']) ?></small>
                                </td>
                                <td>
                                    <div class="small"><strong>Pickup:</strong> <?= e($b['pickup_location']) ?></div>
                                    <div class="small text-muted"><strong>Dropoff:</strong> <?= e($b['destination']) ?></div>
                                </td>
                                <td>
                                    <span class="small fw-semibold"><?= formatDate($b['travel_date']) ?></span><br>
                                    <small class="text-muted"><?= substr($b['travel_time'], 0, 5) ?> (<?= e($b['duration_hours']) ?> <?= ($b['duration_type'] ?? 'hours') === 'days' ? 'days' : 'hrs' ?>)</small>
                                </td>
                                <td>
                                    <?php if ($b['make']): ?>
                                    <span class="small"><?= e($b['make']) ?> <?= e($b['model']) ?></span><br>
                                    <span class="badge bg-secondary text-white small"><?= e($b['registration_no']) ?></span>
                                    <?php else: ?>
                                    <span class="text-muted small">Customer's own vehicle</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= bookingStatusBadge($b['status']) ?></td>
                                <td>
                                    <div class="d-flex gap-1 flex-wrap">
                                        <?php if ($b['status'] === 'assigned'): ?>
                                        <button class="btn btn-xs btn-success" style="font-size:11px;padding:3px 8px;" onclick="tripAction('start_trip', <?= $b['id'] ?>)">
                                            <i class="fa-solid fa-play me-1"></i>Start Trip
                                        </button>
                                        <?php elseif ($b['status'] === 'in_progress'): ?>
                                        <button class="btn btn-xs btn-warning text-dark" style="font-size:11px;padding:3px 8px;" onclick="tripAction('complete_trip', <?= $b['id'] ?>)">
                                            <i class="fa-solid fa-flag-checkered me-1"></i>Complete
                                        </button>
                                        <?php endif; ?>
                                        <a href="tel:<?= e($b['phone']) ?>" class="btn btn-xs btn-outline-secondary" style="font-size:11px;padding:3px 8px;" title="Call">
                                            <i class="fa-solid fa-phone"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <i class="fa-solid fa-calendar-xmark fa-3x text-muted mb-3 d-block"></i>
                                    <div class="text-muted">No assignments found<?= $status ? ' for this status' : '' ?></div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pages > 1): ?>
                <div class="p-3 border-top"><?= renderPagination($page, $pages, '?status=' . urlencode($status)) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
async function tripAction(action, bookingId) {
    const labels = {start_trip:'Start Trip',complete_trip:'Complete Trip'};
    if (!confirm(`Confirm: ${labels[action]} for this booking?`)) return;
    const fd = new FormData();
    fd.append('action', action);
    fd.append('booking_id', bookingId);
    fd.append('csrf_token', '<?= Auth::csrfToken() ?>');
    try {
        const r = await fetch('<?= APP_URL ?>/api/bookings.php', {method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}, body:fd});
        const d = await r.json();
        if (d.success) { alert('Success!'); location.reload(); }
        else alert(d.message || 'Error. Please try again.');
    } catch(e) { alert('Network error.'); }
}
</script>
</body>
</html>
