<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

Auth::requireRole('admin');
$db = db();

// Fetch all disputes
$query = "SELECT d.*, b.booking_ref, u_cust.full_name as customer_name, u_own.full_name as owner_name 
          FROM disputes d 
          JOIN bookings b ON d.booking_id = b.id 
          JOIN user_profiles u_cust ON d.customer_id = u_cust.user_id
          LEFT JOIN user_profiles u_own ON d.owner_id = u_own.user_id
          ORDER BY d.created_at DESC";

$page = (int)(get('page', 1));
$perPage = 15;
$disputes = $db->paginate($query, [], $page, $perPage);

$activePage = 'disputes';
$pageTitle  = 'Manage Disputes — Admin';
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
    <?php require_once __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <div class="admin-main">
        <header class="admin-topbar">
            <div class="topbar-title">
                <h1 class="h5 mb-0 fw-bold">Manage Disputes</h1>
            </div>
        </header>

        <div class="admin-content p-4">
            <?= flashMessage() ?>

            <div class="card shadow-sm border-0">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Booking Ref</th>
                                    <th>Customer</th>
                                    <th>Seller/Owner</th>
                                    <th>Reason</th>
                                    <th>Date Filed</th>
                                    <th>Status</th>
                                    <th>Resolution</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($disputes['data'])): ?>
                                    <tr><td colspan="8" class="text-center py-5 text-muted">No disputes found.</td></tr>
                                <?php else: ?>
                                    <?php foreach($disputes['data'] as $d): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= e($d['booking_ref']) ?></td>
                                        <td><?= e($d['customer_name']) ?></td>
                                        <td><?= e($d['owner_name'] ?? 'N/A') ?></td>
                                        <td><?= e($d['reason']) ?></td>
                                        <td><?= date('M d, Y', strtotime($d['created_at'])) ?></td>
                                        <td>
                                            <?php if($d['status'] === 'open'): ?>
                                                <span class="badge bg-warning text-dark">Open</span>
                                            <?php elseif($d['status'] === 'investigating'): ?>
                                                <span class="badge bg-info">Investigating</span>
                                            <?php elseif($d['status'] === 'seller_replied'): ?>
                                                <span class="badge bg-primary">Seller Replied</span>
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
                                            <a href="dispute-detail.php?id=<?= $d['id'] ?>" class="btn btn-sm btn-outline-primary">Review & Resolve</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <?php if($disputes['pages'] > 1): ?>
            <!-- Pagination -->
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php for($i=1; $i<=$disputes['pages']; $i++): ?>
                    <li class="page-item <?= $i === $disputes['current'] ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
