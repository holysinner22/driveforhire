<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AdminController.php';

Auth::requireRole('admin');

$stats   = AdminController::getDashboardStats();
$recent  = AdminController::getAllBookings(1, ['status' => '']);
$revenue = AdminController::getMonthlyRevenue();

// Recent 5 bookings
$recentBookings = db()->fetchAll(
    "SELECT b.id, b.booking_ref, b.status, b.total_amount, b.travel_date, up.full_name AS customer_name, b.booking_type
     FROM bookings b LEFT JOIN user_profiles up ON up.user_id=b.customer_id
     ORDER BY b.created_at DESC LIMIT 6"
);

// Pending payments
$pendingPayments = db()->fetchAll(
    "SELECT p.*, b.booking_ref, b.total_amount, up.full_name AS customer_name
     FROM payments p JOIN bookings b ON b.id=p.booking_id
     LEFT JOIN user_profiles up ON up.user_id=b.customer_id
     WHERE p.payment_status IN ('uploaded','pending') ORDER BY p.created_at DESC LIMIT 5"
);

// Pending drivers
$pendingDrivers = db()->fetchAll(
    "SELECT d.id, d.full_name, d.phone, d.created_at FROM drivers d WHERE status='pending' ORDER BY created_at DESC LIMIT 5"
);

$activePage = 'dashboard';
$pageTitle  = 'Admin Dashboard — DriveForHire';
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

            <!-- Welcome banner -->
            <div class="p-4 rounded-xl mb-4 text-white d-flex align-items-center justify-content-between flex-wrap gap-3" style="background:linear-gradient(135deg,#0f2241,#1a365d);">
                <div>
                    <h2 class="h4 mb-1">Good <?= date('H') < 12 ? 'Morning' : (date('H') < 17 ? 'Afternoon' : 'Evening') ?>, <?= e(explode(' ', $_SESSION['full_name']??'Admin')[0]) ?>! <i class="fa-solid fa-shield-halved text-warning"></i></h2>
                    <p class="mb-0" style="color:rgba(255,255,255,0.7);"><?= date('l, d F Y') ?> — System is running normally</p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <?php if ($stats['pending_payments'] > 0): ?>
                    <a href="<?= APP_URL ?>/admin/payments.php" class="btn btn-warning btn-sm fw-bold text-dark">
                        <i class="fa-solid fa-clock me-1"></i><?= $stats['pending_payments'] ?> Payment(s) Pending
                    </a>
                    <?php endif; ?>
                    <?php if ($stats['pending_verifications'] > 0): ?>
                    <a href="<?= APP_URL ?>/admin/drivers.php?status=pending" class="btn btn-outline-light btn-sm">
                        <i class="fa-solid fa-user-check me-1"></i><?= $stats['pending_verifications'] ?> Driver(s) to Verify
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Stats Row 1 -->
            <div class="row g-3 mb-4">
                <?php
                $statCards = [
                    ['label'=>'Total Bookings',   'value'=>formatNumber($stats['total_bookings']),  'icon'=>'fa-calendar-check', 'color'=>'navy',   'sub'=>'All time', 'href'=>'bookings.php'],
                    ['label'=>'Today\'s Bookings','value'=>formatNumber($stats['today_bookings']),  'icon'=>'fa-calendar-day',   'color'=>'blue',   'sub'=>'New today', 'href'=>'bookings.php'],
                    ['label'=>'Active Bookings',  'value'=>formatNumber($stats['active_bookings']), 'icon'=>'fa-car',            'color'=>'green',  'sub'=>'In progress', 'href'=>'bookings.php?status=in_progress'],
                    ['label'=>'Pending Payments', 'value'=>formatNumber($stats['pending_payments']),'icon'=>'fa-money-bill',     'color'=>'red',    'sub'=>formatCurrency($stats['pending_payment_amount']), 'href'=>'payments.php'],
                    ['label'=>'Active Drivers',   'value'=>formatNumber($stats['active_drivers']),  'icon'=>'fa-id-badge',       'color'=>'purple', 'sub'=>$stats['available_drivers'].' available', 'href'=>'drivers.php'],
                    ['label'=>'Available Vehicles','value'=>formatNumber($stats['available_vehicles']),'icon'=>'fa-car-side',    'color'=>'blue',   'sub'=>'Ready for dispatch', 'href'=>'vehicles.php'],
                    ['label'=>'Total Customers',  'value'=>formatNumber($stats['total_customers']), 'icon'=>'fa-users',          'color'=>'green',  'sub'=>'Registered', 'href'=>'customers.php'],
                    ['label'=>'Monthly Revenue',  'value'=>formatCurrency($stats['monthly_revenue']),'icon'=>'fa-chart-line',    'color'=>'gold',   'sub'=>'This month', 'href'=>'reports.php'],
                ];
                foreach ($statCards as $c): ?>
                <div class="col-6 col-md-3">
                    <a href="<?= APP_URL ?>/admin/<?= $c['href'] ?>" class="text-decoration-none">
                        <div class="stat-card <?= $c['color'] ?> h-100">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="stat-icon" style="background:rgba(26,54,93,0.06);">
                                    <i class="fa-solid <?= $c['icon'] ?>" style="color:#1a365d;font-size:20px;"></i>
                                </div>
                            </div>
                            <div class="stat-number"><?= $c['value'] ?></div>
                            <div class="stat-label"><?= $c['label'] ?></div>
                            <div class="stat-trend text-muted"><?= $c['sub'] ?></div>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="row g-4 mb-4">
                <!-- Revenue Chart -->
                <div class="col-lg-8">
                    <div class="chart-card">
                        <div class="chart-header">
                            <div>
                                <div class="chart-title">Monthly Revenue</div>
                                <div class="text-muted small">Last 12 months</div>
                            </div>
                            <div class="badge bg-success">Total: <?= formatCurrency($stats['total_revenue']) ?></div>
                        </div>
                        <canvas id="revenueChart" height="100"></canvas>
                    </div>
                </div>

                <!-- Booking Types Pie -->
                <div class="col-lg-4">
                    <div class="chart-card h-100">
                        <div class="chart-header">
                            <div class="chart-title">Booking Types</div>
                        </div>
                        <?php
                        $bTypes = db()->fetchAll("SELECT booking_type, COUNT(*) AS cnt FROM bookings GROUP BY booking_type");
                        $typeLabels = array_column($bTypes, 'booking_type');
                        $typeCounts = array_column($bTypes, 'cnt');
                        ?>
                        <canvas id="typeChart" height="200"></canvas>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Recent Bookings -->
                <div class="col-lg-6">
                    <div class="dfh-table">
                        <div class="table-toolbar">
                            <h6 class="fw-bold mb-0"><i class="fa-solid fa-calendar-check text-primary me-2"></i>Recent Bookings</h6>
                            <a href="<?= APP_URL ?>/admin/bookings.php" class="btn btn-sm btn-outline-primary ms-auto">View All</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table">
                                <thead><tr>
                                    <th>Reference</th>
                                    <th>Customer</th>
                                    <th>Type</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr></thead>
                                <tbody>
                                    <?php foreach ($recentBookings as $b): ?>
                                    <tr>
                                        <td><a href="<?= APP_URL ?>/admin/booking-detail.php?id=<?= $b['id'] ?? '' ?>" class="fw-semibold small text-navy text-decoration-none"><?= e($b['booking_ref']) ?></a></td>
                                        <td><span class="small"><?= e(truncate($b['customer_name'],20)) ?></span></td>
                                        <td><?= bookingTypeLabel($b['booking_type']) ?></td>
                                        <td><span class="small"><?= formatDate($b['travel_date']) ?></span></td>
                                        <td><?= bookingStatusBadge($b['status']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Pending Payments -->
                <div class="col-lg-6">
                    <div class="dfh-table">
                        <div class="table-toolbar">
                            <h6 class="fw-bold mb-0"><i class="fa-solid fa-money-bill-wave text-warning me-2"></i>Pending Payments</h6>
                            <a href="<?= APP_URL ?>/admin/payments.php" class="btn btn-sm btn-outline-warning ms-auto">Verify All</a>
                        </div>
                        <?php if ($pendingPayments): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead><tr>
                                    <th>Booking</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Action</th>
                                </tr></thead>
                                <tbody>
                                    <?php foreach ($pendingPayments as $p): ?>
                                    <tr>
                                        <td class="small fw-semibold"><?= e($p['booking_ref']) ?></td>
                                        <td class="small"><?= e(truncate($p['customer_name'],18)) ?></td>
                                        <td class="small fw-semibold"><?= formatCurrency((float)$p['total_amount']) ?></td>
                                        <td><?= paymentMethodBadge($p['payment_method']) ?></td>
                                        <td>
                                            <a href="<?= APP_URL ?>/admin/payments.php?verify=<?= $p['id'] ?>" class="btn btn-xs btn-success text-white" style="font-size:11px;padding:3px 8px;">
                                                <i class="fa-solid fa-check me-1"></i>Verify
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-4"><i class="fa-solid fa-circle-check fa-2x text-success mb-2 d-block"></i><small class="text-muted">No pending payments</small></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Pending Drivers -->
                <?php if ($pendingDrivers): ?>
                <div class="col-lg-6">
                    <div class="dfh-table">
                        <div class="table-toolbar">
                            <h6 class="fw-bold mb-0"><i class="fa-solid fa-user-check text-info me-2"></i>Drivers Awaiting Verification</h6>
                            <a href="<?= APP_URL ?>/admin/drivers.php?status=pending" class="btn btn-sm btn-outline-info ms-auto">Review All</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table">
                                <thead><tr><th>Driver</th><th>Phone</th><th>Applied</th><th>Action</th></tr></thead>
                                <tbody>
                                    <?php foreach ($pendingDrivers as $d): ?>
                                    <tr>
                                        <td class="fw-semibold small"><?= e($d['full_name']) ?></td>
                                        <td class="small"><?= e($d['phone']) ?></td>
                                        <td class="small text-muted"><?= timeAgo($d['created_at']) ?></td>
                                        <td>
                                            <a href="<?= APP_URL ?>/admin/driver-detail.php?id=<?= $d['id'] ?>" class="btn btn-xs btn-outline-primary" style="font-size:11px;padding:3px 8px;">Review</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- System Quick Links -->
                <div class="col-lg-6">
                    <div class="dfh-table h-100">
                        <div class="table-toolbar">
                            <h6 class="fw-bold mb-0"><i class="fa-solid fa-bolt text-warning me-2"></i>Quick Actions</h6>
                        </div>
                        <div class="p-3">
                            <div class="row g-2">
                                <?php
                                $quickLinks = [
                                    ['icon'=>'fa-plus','label'=>'Add Vehicle','url'=>'vehicles.php?action=add','color'=>'#1a365d'],
                                    ['icon'=>'fa-file-invoice','label'=>'View Reports','url'=>'reports.php','color'=>'#059669'],
                                    ['icon'=>'fa-users','label'=>'Manage Customers','url'=>'customers.php','color'=>'#7c3aed'],
                                    ['icon'=>'fa-gear','label'=>'System Settings','url'=>'settings.php','color'=>'#d97706'],
                                ];
                                foreach ($quickLinks as $ql): ?>
                                <div class="col-6">
                                    <a href="<?= APP_URL ?>/admin/<?= $ql['url'] ?>" class="text-decoration-none d-flex align-items-center gap-2 p-3 rounded-xl border" style="transition:all 0.2s;" onmouseenter="this.style.background='#f8f9fa'" onmouseleave="this.style.background=''">
                                        <div style="width:36px;height:36px;border-radius:8px;background:<?= $ql['color'] ?>15;display:flex;align-items:center;justify-content:center;">
                                            <i class="fa-solid <?= $ql['icon'] ?>" style="color:<?= $ql['color'] ?>;"></i>
                                        </div>
                                        <span class="small fw-semibold"><?= $ql['label'] ?></span>
                                    </a>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Revenue chart
const ctx1 = document.getElementById('revenueChart').getContext('2d');
new Chart(ctx1, {
    type: 'line',
    data: {
        labels: <?= json_encode($revenue['labels']) ?>,
        datasets: [{
            label: 'Revenue (TZS)',
            data: <?= json_encode($revenue['data']) ?>,
            borderColor: '#1a365d',
            backgroundColor: 'rgba(26,54,93,0.08)',
            borderWidth: 2.5,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#d4af37',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 5,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false },
            tooltip: { callbacks: { label: ctx => 'TZS ' + ctx.raw.toLocaleString() } }
        },
        scales: {
            y: { beginAtZero: true, ticks: { callback: v => 'TZS ' + (v/1000000).toFixed(1) + 'M' } }
        }
    }
});

// Type chart
const ctx2 = document.getElementById('typeChart').getContext('2d');
new Chart(ctx2, {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_map(fn($t) => ucwords(str_replace('_',' ',$t)), $typeLabels)) ?>,
        datasets: [{
            data: <?= json_encode($typeCounts) ?>,
            backgroundColor: ['#1a365d','#d4af37','#7c3aed'],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        cutout: '65%',
        plugins: { legend: { position: 'bottom', labels: { font: { size: 12 } } } }
    }
});
</script>
</body>
</html>
