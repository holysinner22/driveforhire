<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/DriverController.php';

Auth::requireRole('driver');

$userId = Auth::id();
$driver = DriverController::getDriverByUserId($userId);

if (!$driver) {
    flash('Driver profile not found. Please contact support.', 'danger');
    redirect(APP_URL . '/auth/login.php');
}

if ($driver['status'] === 'pending') {
    // Show pending approval page
    $pageTitle = 'Application Pending — DriveForHire';
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= e($pageTitle) ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
        <style>body{font-family:'Poppins',sans-serif;background:linear-gradient(135deg,#0f2241,#1a365d);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}</style>
    </head>
    <body>
    <div style="background:white;border-radius:20px;padding:48px;max-width:480px;text-align:center;box-shadow:0 24px 80px rgba(0,0,0,0.3);">
        <div style="width:80px;height:80px;border-radius:50%;background:rgba(212,175,55,0.1);border:3px solid rgba(212,175,55,0.3);display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:36px;color:#d4af37;">
            <i class="fa-solid fa-clock"></i>
        </div>
        <h2 class="fw-bold" style="color:#1a365d;">Application Under Review</h2>
        <p class="text-muted">Hi <strong><?= e(explode(' ', $driver['full_name'])[0]) ?></strong>! Your driver application is being reviewed by our team.</p>
        <div style="background:#f8f9fa;border-radius:12px;padding:20px;margin:20px 0;text-align:left;">
            <div class="d-flex align-items-center gap-2 mb-2">
                <i class="fa-solid fa-check-circle text-success"></i>
                <span class="small">Application submitted</span>
            </div>
            <div class="d-flex align-items-center gap-2 mb-2">
                <i class="fa-solid fa-spinner fa-spin" style="color:#d4af37;"></i>
                <span class="small"><strong>Document verification</strong> (in progress)</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <i class="fa-regular fa-circle text-muted"></i>
                <span class="small text-muted">Background check</span>
            </div>
        </div>
        <p class="text-muted small">You'll receive an email notification once your application is approved. This typically takes 1-3 business days.</p>
        <a href="<?= APP_URL ?>/auth/logout.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-right-from-bracket me-1"></i>Logout</a>
    </div>
    </body>
    </html>
    <?php
    exit;
}

// Active driver dashboard
$driverId = $driver['id'];
$stats = [
    'total_trips'   => $driver['total_trips'] ?? 0,
    'rating'        => (float)($driver['rating'] ?? 0),
    'today_trips'   => (int)db()->fetchColumn("SELECT COUNT(*) FROM booking_services bs JOIN bookings b ON b.id=bs.booking_id WHERE bs.driver_id=? AND b.travel_date=CURDATE()", [$driverId]),
    'pending_trips' => (int)db()->fetchColumn("SELECT COUNT(*) FROM booking_services bs JOIN bookings b ON b.id=bs.booking_id WHERE bs.driver_id=? AND b.status='assigned'", [$driverId]),
    'completed'     => (int)db()->fetchColumn("SELECT COUNT(*) FROM booking_services bs JOIN bookings b ON b.id=bs.booking_id WHERE bs.driver_id=? AND b.status='completed'", [$driverId]),
];
$earnings  = DriverController::getEarnings($driverId);
$upcomingBookings = db()->fetchAll(
    "SELECT b.*, bs.vip_required, bs.vehicle_id, v.make, v.model, v.registration_no,
            up.full_name AS customer_name, u.email AS customer_email
     FROM booking_services bs JOIN bookings b ON b.id=bs.booking_id
     JOIN users u ON u.id=b.customer_id LEFT JOIN user_profiles up ON up.user_id=u.id
     LEFT JOIN vehicles v ON v.id=bs.vehicle_id
     WHERE bs.driver_id=? AND b.travel_date >= CURDATE() AND b.status IN ('assigned','in_progress')
     ORDER BY b.travel_date ASC, b.travel_time ASC LIMIT 5",
    [$driverId]
);

$activePage = 'dashboard';
$pageTitle  = 'Driver Dashboard — DriveForHire';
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
            <div class="topbar-title"><h1 class="h5 mb-0 fw-bold">Driver Dashboard</h1><small class="text-muted"><?= date('l, d F Y') ?></small></div>
            <div class="ms-auto d-flex align-items-center gap-2">
                <!-- Availability Toggle -->
                <form id="availabilityForm" class="d-flex align-items-center gap-2">
                    <select name="status" id="availStatus" class="form-select form-select-sm" style="max-width:140px;" onchange="updateAvailability(this.value)">
                        <option value="available" <?= $driver['is_available']==='available' ? 'selected' : '' ?>>&#xf00c; Available</option>
                        <option value="busy" <?= $driver['is_available']==='busy' ? 'selected' : '' ?>>&#xf1ba; On Trip</option>
                        <option value="offline" <?= $driver['is_available']==='offline' ? 'selected' : '' ?>>&#xf05e; Offline</option>
                        <option value="vacation" <?= $driver['is_available']==='vacation' ? 'selected' : '' ?>>&#xf5c2; Vacation</option>
                    </select>
                </form>
            </div>
        </header>

        <div class="admin-content">
            <?= renderFlash() ?>

            <!-- Welcome -->
            <div class="p-4 rounded-xl mb-4 text-white d-flex align-items-center justify-content-between flex-wrap gap-3" style="background:linear-gradient(135deg,#0f2241,#1a365d);">
                <div class="d-flex align-items-center gap-3">
                    <?= profilePic($driver['profile_pic']??null, $driver['full_name'], 56, 'border:2px solid rgba(212,175,55,0.5);') ?>
                    <div>
                        <h2 class="h4 mb-1">Hello, <?= e(explode(' ', $driver['full_name'])[0]) ?>! <i class="fa-solid fa-car text-warning"></i></h2>
                        <p class="mb-0" style="color:rgba(255,255,255,0.7);">
                            <?php if ($stats['pending_trips'] > 0): ?>
                            <i class="fa-solid fa-bell text-warning me-1"></i>You have <strong style="color:#d4af37;"><?= $stats['pending_trips'] ?></strong> pending trip(s) today
                            <?php else: ?>
                            <i class="fa-solid fa-circle-check text-success me-1"></i>No upcoming trips today
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="text-center">
                        <div style="font-size:24px;font-weight:800;color:#d4af37;"><?= number_format($stats['rating'], 1) ?></div>
                        <div style="font-size:11px;color:rgba(255,255,255,0.6);">Rating</div>
                    </div>
                    <div class="text-center">
                        <div style="font-size:24px;font-weight:800;color:#d4af37;"><?= $stats['total_trips'] ?></div>
                        <div style="font-size:11px;color:rgba(255,255,255,0.6);">Total Trips</div>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="row g-3 mb-4">
                <?php
                $driverStats = [
                    ['label'=>'Today\'s Trips','value'=>$stats['today_trips'],  'icon'=>'fa-calendar-day',  'color'=>'navy'],
                    ['label'=>'Pending',        'value'=>$stats['pending_trips'],'icon'=>'fa-clock',         'color'=>'red'],
                    ['label'=>'Total Completed','value'=>$stats['completed'],   'icon'=>'fa-flag-checkered', 'color'=>'green'],
                    ['label'=>'My Rating',      'value'=>number_format($stats['rating'],1).'/5', 'icon'=>'fa-star', 'color'=>'gold'],
                ];
                foreach ($driverStats as $s): ?>
                <div class="col-6 col-md-3">
                    <div class="stat-card <?= $s['color'] ?>">
                        <div class="d-flex align-items-center justify-content-between">
                            <div><div class="stat-number"><?= $s['value'] ?></div><div class="stat-label"><?= $s['label'] ?></div></div>
                            <div class="stat-icon" style="background:rgba(26,54,93,0.06);"><i class="fa-solid <?= $s['icon'] ?>" style="color:#1a365d;font-size:20px;"></i></div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="row g-4">
                <!-- Upcoming Assignments -->
                <div class="col-lg-8">
                    <div class="dfh-table">
                        <div class="table-toolbar">
                            <h6 class="fw-bold mb-0"><i class="fa-solid fa-car text-primary me-2"></i>Current & Upcoming Assignments</h6>
                            <a href="<?= APP_URL ?>/driver/bookings.php" class="btn btn-sm btn-outline-primary ms-auto">View All</a>
                        </div>
                        <?php if ($upcomingBookings): ?>
                        <div class="p-3 d-flex flex-column gap-3">
                            <?php foreach ($upcomingBookings as $b): ?>
                            <div class="border rounded-xl p-3 <?= $b['status']==='in_progress' ? 'border-success' : 'border-primary' ?>" style="border-width:2px!important;">
                                <div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-3">
                                    <div>
                                        <div class="fw-bold"><?= e($b['booking_ref']) ?></div>
                                        <div class="text-muted small"><?= e($b['customer_name']) ?></div>
                                    </div>
                                    <div class="d-flex gap-2 align-items-center">
                                        <?= bookingStatusBadge($b['status']) ?>
                                        <?php if ($b['vip_required']): ?><span class="badge" style="background:#d4af37;color:#0f2241;"><i class="fa-solid fa-crown me-1"></i>VIP</span><?php endif; ?>
                                    </div>
                                </div>
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <div class="small text-muted">Pickup</div>
                                        <div class="small fw-semibold"><?= e(truncate($b['pickup_location'],30)) ?></div>
                                    </div>
                                    <div class="col-6">
                                        <div class="small text-muted">Destination</div>
                                        <div class="small fw-semibold"><?= e(truncate($b['destination'],30)) ?></div>
                                    </div>
                                    <div class="col-6">
                                        <div class="small text-muted">Date & Time</div>
                                        <div class="small fw-semibold"><?= formatDate($b['travel_date']) ?> <?= substr($b['travel_time'],0,5) ?></div>
                                    </div>
                                    <?php if ($b['make']): ?>
                                    <div class="col-6">
                                        <div class="small text-muted">Vehicle</div>
                                        <div class="small fw-semibold"><?= e($b['make'].' '.$b['model']) ?> • <?= e($b['registration_no']) ?></div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex gap-2 flex-wrap">
                                    <?php if ($b['status'] === 'assigned'): ?>
                                    <button class="btn btn-success btn-sm" onclick="tripAction('start_trip', <?= $b['id'] ?>)">
                                        <i class="fa-solid fa-play me-1"></i>Start Trip
                                    </button>
                                    <?php elseif ($b['status'] === 'in_progress'): ?>
                                    <button class="btn btn-warning btn-sm text-dark" onclick="tripAction('complete_trip', <?= $b['id'] ?>)">
                                        <i class="fa-solid fa-flag-checkered me-1"></i>Complete Trip
                                    </button>
                                    <?php endif; ?>
                                    <a href="tel:<?= e($b['phone']) ?>" class="btn btn-outline-secondary btn-sm">
                                        <i class="fa-solid fa-phone me-1"></i>Call Customer
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-5"><i class="fa-solid fa-calendar-xmark fa-3x text-muted mb-3 d-block"></i><p class="text-muted">No upcoming assignments</p></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Earnings Summary -->
                <div class="col-lg-4">
                    <div class="dfh-table">
                        <div class="table-toolbar">
                            <h6 class="fw-bold mb-0"><i class="fa-solid fa-wallet text-success me-2"></i>Earnings (Last 6 Months)</h6>
                        </div>
                        <div class="p-3">
                            <div class="text-center mb-4">
                                <div class="text-muted small">Total Earnings</div>
                                <div style="font-size:28px;font-weight:800;color:#1a365d;"><?= formatCurrency($earnings['total']) ?></div>
                            </div>
                            <?php foreach ($earnings['monthly'] as $m): ?>
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <span class="small"><?= date('M Y', mktime(0,0,0,$m['month'],1,$m['year'])) ?></span>
                                <span class="small fw-semibold"><?= formatCurrency($m['earnings']) ?> <span class="text-muted">(<?= $m['trips'] ?> trips)</span></span>
                            </div>
                            <?php endforeach; ?>
                            <?php if (!$earnings['monthly']): ?>
                            <div class="text-center text-muted py-3 small">No completed trips yet</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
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

async function updateAvailability(status) {
    const fd = new FormData();
    fd.append('action', 'update_availability');
    fd.append('status', status);
    fd.append('csrf_token', '<?= Auth::csrfToken() ?>');
    await fetch('<?= APP_URL ?>/api/driver.php', {method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}, body:fd});
}
</script>
</body>
</html>
