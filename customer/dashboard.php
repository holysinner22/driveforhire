<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

Auth::requireRole('customer');

require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/BookingController.php';

$user   = Auth::user();
$userId = Auth::id();
$stats  = CustomerController::getDashboardStats($userId);
$upcoming = CustomerController::getUpcomingBookings($userId, 5);
$recentActivity = CustomerController::getRecentActivity($userId, 6);

$activePage = 'dashboard';
$pageTitle  = 'Dashboard — DriveForHire';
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
    <!-- Sidebar -->
    <?php require_once __DIR__ . '/../includes/customer-sidebar.php'; ?>

    <!-- Main -->
    <div class="admin-main">
        <!-- Topbar -->
        <header class="admin-topbar">
            <button class="btn btn-link text-dark p-0 me-3 d-lg-none" onclick="document.getElementById('customerSidebar').classList.toggle('open');document.getElementById('custSidebarOverlay').classList.toggle('active');">
                <i class="fa-solid fa-bars fa-lg"></i>
            </button>
            <div class="topbar-title">
                <h1 class="h5 mb-0 fw-bold">Customer Dashboard</h1>
                <small class="text-muted"><?= date('l, d F Y') ?></small>
            </div>
            <div class="ms-auto d-flex align-items-center gap-2">
                <a href="<?= APP_URL ?>/customer/book.php" class="btn btn-sm btn-warning fw-semibold text-dark">
                    <i class="fa-solid fa-plus me-1"></i>New Booking
                </a>
            </div>
        </header>

        <div class="admin-content">
            <?= renderFlash() ?>

            <!-- Welcome Banner -->
            <div class="mb-4 p-4 rounded-xl text-white" style="background:linear-gradient(135deg,#0f2241,#1a365d);">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div>
                        <h2 class="h4 mb-1">Welcome back, <?= e(explode(' ', $user['full_name']??'Customer')[0]) ?>! <i class="fa-solid fa-user text-warning"></i></h2>
                        <p class="mb-0" style="color:rgba(255,255,255,0.7);">
                            <?php
                            $pending = $stats['pending_payments'];
                            if ($pending > 0) echo "<i class='fa-solid fa-triangle-exclamation text-warning me-1'></i>You have <strong style='color:#d4af37;'>{$pending}</strong> payment(s) awaiting action.";
                            else echo "<i class='fa-solid fa-circle-check text-success me-1'></i>All your bookings are up to date.";
                            ?>
                        </p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?= APP_URL ?>/customer/book.php" class="btn btn-warning btn-sm fw-bold text-dark">
                            <i class="fa-solid fa-plus me-1"></i>Book Now
                        </a>
                        <a href="<?= APP_URL ?>/customer/bookings.php" class="btn btn-outline-light btn-sm">
                            <i class="fa-solid fa-list me-1"></i>My Bookings
                        </a>
                    </div>
                </div>
            </div>

            <!-- Stats Row -->
            <div class="row g-3 mb-4">
                <?php
                $cards = [
                    ['label'=>'Total Bookings',   'value'=>$stats['total_bookings'],   'icon'=>'fa-calendar-check',  'color'=>'navy',   'href'=>'bookings.php'],
                    ['label'=>'Active Bookings',  'value'=>$stats['active_bookings'],  'icon'=>'fa-car',             'color'=>'blue',   'href'=>'bookings.php?status=confirmed'],
                    ['label'=>'Trips Completed',  'value'=>$stats['completed_trips'],  'icon'=>'fa-flag-checkered',  'color'=>'green',  'href'=>'bookings.php?status=completed'],
                    ['label'=>'Pending Payments', 'value'=>$stats['pending_payments'], 'icon'=>'fa-credit-card',     'color'=>'red',    'href'=>'bookings.php?status=awaiting_payment'],
                ];
                foreach ($cards as $c): ?>
                <div class="col-6 col-md-3">
                    <a href="<?= APP_URL ?>/customer/<?= $c['href'] ?>" class="text-decoration-none">
                        <div class="stat-card <?= $c['color'] ?> h-100">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="stat-number"><?= $c['value'] ?></div>
                                    <div class="stat-label"><?= $c['label'] ?></div>
                                </div>
                                <div class="stat-icon" style="background:rgba(26,54,93,0.08);">
                                    <i class="fa-solid <?= $c['icon'] ?> text-navy"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Quick Actions -->
            <div class="row g-3 mb-4">
                <div class="col-12">
                    <h5 class="fw-bold mb-3">Quick Actions</h5>
                    <div class="row g-3">
                        <?php
                        $actions = [
                            ['icon'=>'fa-user-tie','label'=>'Book a Driver','desc'=>'Need a driver for your vehicle','url'=>'book.php?type=driver_only','color'=>'#1a365d'],
                            ['icon'=>'fa-car','label'=>'Book a Vehicle','desc'=>'Need a vehicle with your driver','url'=>'book.php?type=vehicle_only','color'=>'#7c3aed'],
                            ['icon'=>'fa-car-side','label'=>'Driver + Vehicle','desc'=>'Complete transport package','url'=>'book.php?type=driver_vehicle','color'=>'#d4af37'],
                            ['icon'=>'fa-list-check','label'=>'Track Booking','desc'=>'View all my bookings','url'=>'bookings.php','color'=>'#059669'],
                        ];
                        foreach ($actions as $a): ?>
                        <div class="col-6 col-md-3">
                            <a href="<?= APP_URL ?>/customer/<?= $a['url'] ?>" class="text-decoration-none">
                                <div class="p-3 rounded-xl border bg-white text-center h-100" style="transition:all 0.3s;">
                                    <div style="width:48px;height:48px;border-radius:12px;background:<?= $a['color'] ?>20;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">
                                        <i class="fa-solid <?= $a['icon'] ?>" style="color:<?= $a['color'] ?>;font-size:20px;"></i>
                                    </div>
                                    <div class="fw-semibold small"><?= $a['label'] ?></div>
                                    <div class="text-muted" style="font-size:11px;"><?= $a['desc'] ?></div>
                                </div>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Upcoming Bookings -->
                <div class="col-lg-7">
                    <div class="dfh-table">
                        <div class="table-toolbar">
                            <h6 class="fw-bold mb-0"><i class="fa-solid fa-calendar-check text-primary me-2"></i>Upcoming Bookings</h6>
                            <a href="<?= APP_URL ?>/customer/bookings.php" class="btn btn-sm btn-outline-primary ms-auto">View All</a>
                        </div>
                        <?php if ($upcoming): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead><tr>
                                    <th>Reference</th>
                                    <th>Type</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr></thead>
                                <tbody>
                                    <?php foreach ($upcoming as $b): ?>
                                    <tr>
                                        <td><span class="fw-semibold small"><?= e($b['booking_ref']) ?></span></td>
                                        <td><?= bookingTypeLabel($b['booking_type']) ?></td>
                                        <td><span class="small"><?= formatDate($b['travel_date']) ?></span></td>
                                        <td><?= bookingStatusBadge($b['status']) ?></td>
                                        <td>
                                            <a href="<?= APP_URL ?>/customer/booking-detail.php?id=<?= $b['id'] ?>" class="btn btn-xs btn-outline-secondary" style="font-size:11px;padding:3px 10px;">View</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fa-solid fa-calendar-xmark fa-3x text-muted mb-3"></i>
                            <p class="text-muted mb-3">No upcoming bookings</p>
                            <a href="<?= APP_URL ?>/customer/book.php" class="btn btn-primary btn-sm">Make Your First Booking</a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="col-lg-5">
                    <div class="dfh-table h-100">
                        <div class="table-toolbar">
                            <h6 class="fw-bold mb-0"><i class="fa-solid fa-bell text-warning me-2"></i>Recent Activity</h6>
                            <a href="<?= APP_URL ?>/customer/notifications.php" class="btn btn-sm btn-outline-warning ms-auto">View All</a>
                        </div>
                        <div class="p-3">
                            <?php if ($recentActivity): ?>
                            <?php foreach ($recentActivity as $n): ?>
                            <div class="activity-item">
                                <div class="activity-dot bg-<?= e($n['type']) ?> mt-1" style="flex-shrink:0;width:10px;height:10px;border-radius:50%;"></div>
                                <div style="flex:1;">
                                    <div class="fw-semibold small"><?= e($n['title']) ?></div>
                                    <div class="text-muted" style="font-size:12px;"><?= e(strip_tags($n['message'])) ?></div>
                                    <div class="text-muted" style="font-size:11px;"><?= timeAgo($n['created_at']) ?></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <div class="text-center text-muted py-4"><i class="fa-solid fa-bell-slash fa-2x mb-2 d-block text-muted"></i>No recent activity</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/notifications.js"></script>
<script>
// Quick action hover effect
document.querySelectorAll('.col-6.col-md-3 > a > div').forEach(el => {
    el.addEventListener('mouseenter', () => { el.style.transform='translateY(-4px)'; el.style.boxShadow='0 8px 25px rgba(0,0,0,0.1)'; });
    el.addEventListener('mouseleave', () => { el.style.transform=''; el.style.boxShadow=''; });
});
</script>
</body>
</html>
