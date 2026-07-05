<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

Auth::requireRole('admin');

$db = db();

// Handle Release Escrow
if (isPost() && post('action') === 'release_escrow' && Auth::verifyCsrf(post('csrf_token'))) {
    $escrowId = (int)post('escrow_id');
    
    // Check if there are active disputes for this booking
    $escrow = $db->fetchOne("SELECT booking_id, status FROM escrow_payments WHERE id = ?", [$escrowId]);
    if ($escrow && $escrow['status'] === 'held') {
        $activeDisputes = $db->fetchColumn("SELECT COUNT(*) FROM disputes WHERE booking_id = ? AND status != 'closed'", [$escrow['booking_id']]);
        if ($activeDisputes > 0) {
            flash("Cannot release funds. There is an active dispute on this booking.", "danger");
        } else {
            // Update escrow status
            $db->execute("UPDATE escrow_payments SET status = 'released', released_at = NOW() WHERE id = ?", [$escrowId]);
            flash("Escrow funds released successfully.", "success");
        }
    }
    redirect(APP_URL . '/admin/escrow.php');
}

// Fetch Escrow Payments
$query = "SELECT ep.*, b.booking_ref, b.total_amount as booking_total, u.username as customer_name
          FROM escrow_payments ep
          JOIN bookings b ON ep.booking_id = b.id
          JOIN users u ON b.customer_id = u.id
          ORDER BY ep.created_at DESC";

$page = (int)(get('page', 1));
$perPage = 15;
$escrowRecords = $db->paginate($query, [], $page, $perPage);

$activePage = 'escrow';
$pageTitle  = 'Escrow Management — Admin';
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
                <h1 class="h5 mb-0 fw-bold">Escrow Management</h1>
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
                                    <th>Total Amount</th>
                                    <th>Platform Fee</th>
                                    <th>Seller Amount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($escrowRecords['data'])): ?>
                                    <tr><td colspan="7" class="text-center py-4">No escrow records found.</td></tr>
                                <?php else: ?>
                                    <?php foreach($escrowRecords['data'] as $row): ?>
                                    <tr>
                                        <td><?= e($row['booking_ref']) ?></td>
                                        <td><?= e($row['customer_name']) ?></td>
                                        <td>TZS <?= number_format($row['total_amount'], 2) ?></td>
                                        <td>TZS <?= number_format($row['platform_fee'], 2) ?></td>
                                        <td>TZS <?= number_format($row['seller_amount'], 2) ?></td>
                                        <td>
                                            <?php if($row['status'] === 'held'): ?>
                                                <span class="badge bg-warning text-dark">Held</span>
                                            <?php elseif($row['status'] === 'released'): ?>
                                                <span class="badge bg-success">Released</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Refunded</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($row['status'] === 'held'): ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to release these funds to the seller?');">
                                                <?= Auth::csrfField() ?>
                                                <input type="hidden" name="action" value="release_escrow">
                                                <input type="hidden" name="escrow_id" value="<?= $row['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-success">Release Funds</button>
                                            </form>
                                            <?php else: ?>
                                                <?= $row['released_at'] ? date('M d, Y H:i', strtotime($row['released_at'])) : '-' ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <?php if($escrowRecords['pages'] > 1): ?>
            <!-- Pagination -->
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php for($i=1; $i<=$escrowRecords['pages']; $i++): ?>
                    <li class="page-item <?= $i === $escrowRecords['current'] ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
