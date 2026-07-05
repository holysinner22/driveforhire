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

$result   = DriverController::getRatings($driverId, $page);
$ratings  = $result['data'];
$total    = $result['total'];
$pages    = $result['pages'];

$activePage = 'ratings';
$pageTitle  = 'My Ratings — DriveForHire';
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
    <style>
        .rating-star-display {
            color: #fbbf24;
            font-size: 14px;
        }
        .rating-star-display .empty-star {
            color: #cbd5e1;
        }
    </style>
</head>
<body class="admin-body">
<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/driver-sidebar.php'; ?>
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="btn btn-link text-dark p-0 me-3 d-lg-none" onclick="document.getElementById('driverSidebar').classList.toggle('open');document.getElementById('drvrSidebarOverlay').classList.toggle('active');">
                <i class="fa-solid fa-bars fa-lg"></i>
            </button>
            <div class="topbar-title">
                <h1 class="h5 mb-0 fw-bold">My Ratings & Reviews</h1>
                <small class="text-muted">Total Reviews: <?= $total ?> • Average Rating: <?= number_format((float)$driver['rating'], 2) ?>/5</small>
            </div>
        </header>

        <div class="admin-content">
            <?= renderFlash() ?>

            <div class="dfh-table">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Booking Ref</th>
                                <th>Customer Name</th>
                                <th>Rating</th>
                                <th>Comments</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($ratings): ?>
                            <?php foreach ($ratings as $r): ?>
                            <tr>
                                <td><span class="small"><?= formatDate($r['travel_date'] ?? $r['created_at']) ?></span></td>
                                <td><span class="fw-bold text-navy small"><?= e($r['booking_ref']) ?></span></td>
                                <td><span class="small fw-semibold"><?= e($r['reviewer_name'] ?? 'Anonymous') ?></span></td>
                                <td>
                                    <div class="rating-star-display">
                                        <?php 
                                        $stars = (int)($r['driver_rating'] ?? 5);
                                        for ($i = 1; $i <= 5; $i++) {
                                            if ($i <= $stars) {
                                                echo '<i class="fa-solid fa-star"></i>';
                                            } else {
                                                echo '<i class="fa-solid fa-star empty-star"></i>';
                                            }
                                        }
                                        ?>
                                        <span class="ms-1 small text-muted">(<?= $stars ?>/5)</span>
                                    </div>
                                </td>
                                <td><span class="small text-muted italic">"<?= e($r['comment'] ?? 'No comments left.') ?>"</span></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <i class="fa-solid fa-star fa-3x text-muted mb-3 d-block"></i>
                                    <div class="text-muted">No ratings or reviews found yet.</div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pages > 1): ?>
                <div class="p-3 border-top"><?= renderPagination($page, $pages, '') ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
