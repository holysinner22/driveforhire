<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

Auth::requireRole('owner');
$userId = Auth::id();
$db = db();

// Fetch owner disputes
$disputes = $db->fetchAll(
    "SELECT d.*, b.booking_ref, u.full_name as customer_name 
     FROM disputes d 
     JOIN bookings b ON d.booking_id = b.id 
     JOIN user_profiles u ON d.customer_id = u.user_id
     WHERE d.owner_id = ? 
     ORDER BY d.created_at DESC",
    [$userId]
);

$activePage = 'disputes';
$pageTitle  = 'My Disputes — Owner';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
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
                <h1 class="h5 mb-0 fw-bold">Customer Disputes</h1>
            </div>
        </header>

        <div class="admin-content">
            <?= flashMessage() ?>

            <?php require_once __DIR__ . '/../includes/dispute-policy.php'; ?>

            <div class="card shadow-sm border-0">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Booking Ref</th>
                                    <th>Customer</th>
                                    <th>Reason</th>
                                    <th>Date Filed</th>
                                    <th>Status</th>
                                    <th>Resolution</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($disputes)): ?>
                                    <tr><td colspan="7" class="text-center py-5 text-muted">No active disputes against your vehicles.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($disputes as $d): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= e($d['booking_ref']) ?></td>
                                        <td><?= e($d['customer_name']) ?></td>
                                        <td><?= e($d['reason']) ?></td>
                                        <td><?= date('M d, Y', strtotime($d['created_at'])) ?></td>
                                        <td>
                                            <?php if($d['status'] === 'open'): ?>
                                                <span class="badge bg-warning text-dark">Open</span>
                                            <?php elseif($d['status'] === 'investigating'): ?>
                                                <span class="badge bg-info">Investigating</span>
                                            <?php elseif($d['status'] === 'seller_replied'): ?>
                                                <span class="badge bg-primary">You Replied</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Closed</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $d['resolution'] === 'pending' ? 'light text-dark' : 'success' ?>">
                                                <?= ucfirst($d['resolution']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="dispute-detail.php?id=<?= $d['id'] ?>" class="btn btn-sm btn-outline-primary">View & Reply</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
