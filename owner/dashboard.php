<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

Auth::requireRole('owner');

$userId = Auth::id();
$db = db();

// Query Stats
$stats = [
    'total_vehicles' => (int)$db->fetchColumn("SELECT COUNT(*) FROM vehicles WHERE owner_id=?", [$userId]),
    'available'      => (int)$db->fetchColumn("SELECT COUNT(*) FROM vehicles WHERE owner_id=? AND status='available'", [$userId]),
    'in_use'         => (int)$db->fetchColumn("SELECT COUNT(*) FROM vehicles WHERE owner_id=? AND status='in_use'", [$userId]),
    'earnings'       => (float)$db->fetchColumn(
        "SELECT COALESCE(SUM(b.total_amount), 0) 
         FROM bookings b 
         JOIN booking_services bs ON bs.booking_id = b.id 
         JOIN vehicles v ON v.id = bs.vehicle_id 
         WHERE v.owner_id=? AND b.status='completed'", 
        [$userId]
    )
];

// Get Vehicles
$vehicles = $db->fetchAll(
    "SELECT v.*, vc.name AS category_name 
     FROM vehicles v 
     LEFT JOIN vehicle_categories vc ON vc.id = v.category_id 
     WHERE v.owner_id=? 
     ORDER BY v.created_at DESC LIMIT 5",
    [$userId]
);

$activePage = 'dashboard';
$pageTitle  = 'Owner Dashboard — DriveForHire';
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
                <h1 class="h5 mb-0 fw-bold">Owner Dashboard</h1>
                <small class="text-muted"><?= date('l, d F Y') ?></small>
            </div>
        </header>

        <div class="admin-content">
            <?= renderFlash() ?>

            <!-- Welcome banner -->
            <div class="p-4 rounded-xl mb-4 text-white d-flex align-items-center justify-content-between flex-wrap gap-3" style="background:linear-gradient(135deg,#0f2241,#1a365d);">
                <div class="d-flex align-items-center gap-3">
                    <?= profilePic($_SESSION['profile_pic']??null, $_SESSION['full_name']??'Owner', 56, 'border:2px solid rgba(212,175,55,0.5);') ?>
                    <div>
                        <h2 class="h4 mb-1">Welcome back, <?= e(explode(' ', $_SESSION['full_name'])[0]) ?>! <i class="fa-solid fa-briefcase text-warning"></i></h2>
                        <p class="mb-0" style="color:rgba(255,255,255,0.7);">Manage your vehicles and view rental metrics</p>
                    </div>
                </div>
                <div class="text-end">
                    <div class="small text-white-50">Total Vehicle Earnings</div>
                    <div class="h3 fw-bold text-warning mb-0"><?= formatCurrency($stats['earnings']) ?></div>
                </div>
            </div>

            <!-- Stats grid -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-4">
                    <div class="stat-card navy">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="stat-number"><?= $stats['total_vehicles'] ?></div>
                                <div class="stat-label">Total Vehicles</div>
                            </div>
                            <div class="stat-icon"><i class="fa-solid fa-car"></i></div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="stat-card green">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="stat-number"><?= $stats['available'] ?></div>
                                <div class="stat-label">Available Fleet</div>
                            </div>
                            <div class="stat-icon"><i class="fa-solid fa-circle-check text-success"></i></div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="stat-card red">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="stat-number"><?= $stats['in_use'] ?></div>
                                <div class="stat-label">Currently In Use</div>
                            </div>
                            <div class="stat-icon"><i class="fa-solid fa-clock text-danger"></i></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Vehicles overview -->
            <div class="dfh-table mb-4">
                <div class="table-toolbar">
                    <h6 class="fw-bold mb-0"><i class="fa-solid fa-car text-primary me-2"></i>My Fleet Overview</h6>
                    <a href="<?= APP_URL ?>/owner/vehicles.php" class="btn btn-sm btn-outline-primary ms-auto">View All</a>
                </div>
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
                                    <div class="text-muted small" style="font-size:10px;">Color: <?= e($v['color'] ?: 'N/A') ?></div>
                                </td>
                                <td><span class="badge bg-secondary text-white"><?= e($v['registration_no']) ?></span></td>
                                <td><span class="small"><?= e($v['category_name']) ?></span></td>
                                <td>
                                    <div class="small">Daily: <?= formatCurrency((float)$v['daily_rate']) ?></div>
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
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <i class="fa-solid fa-car-tunnel fa-3x text-muted mb-3 d-block"></i>
                                    <div class="text-muted mb-2">No vehicles registered yet</div>
                                    <a href="<?= APP_URL ?>/owner/vehicle-add.php" class="btn btn-warning btn-sm fw-bold text-dark"><i class="fa-solid fa-plus me-1"></i>Register First Vehicle</a>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
