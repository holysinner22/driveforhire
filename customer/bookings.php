<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/BookingController.php';

Auth::requireRole('customer');

$userId  = Auth::id();
$page    = max(1, (int)get('page', 1));
$status  = Security::clean(get('status', ''));
$result  = BookingController::getCustomerBookings($userId, $page, $status);
$bookings = $result['data'];
$total   = $result['total'];
$pages   = $result['pages'];

$statusOptions = [
    ''                     => 'All Bookings',
    'pending'              => 'Pending',
    'awaiting_payment'     => 'Awaiting Payment',
    'payment_verification' => 'Verifying Payment',
    'confirmed'            => 'Confirmed',
    'assigned'             => 'Assigned',
    'in_progress'          => 'In Progress',
    'completed'            => 'Completed',
    'cancelled'            => 'Cancelled',
];

$activePage = 'bookings';
$pageTitle  = 'My Bookings — DriveForHire';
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
    <?php require_once __DIR__ . '/../includes/customer-sidebar.php'; ?>
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="btn btn-link text-dark p-0 me-3 d-lg-none" onclick="document.getElementById('customerSidebar').classList.toggle('open');document.getElementById('custSidebarOverlay').classList.toggle('active');">
                <i class="fa-solid fa-bars fa-lg"></i>
            </button>
            <div class="topbar-title"><h1 class="h5 mb-0 fw-bold">My Bookings</h1></div>
            <div class="ms-auto">
                <a href="<?= APP_URL ?>/customer/book.php" class="btn btn-warning btn-sm fw-bold text-dark">
                    <i class="fa-solid fa-plus me-1"></i>New Booking
                </a>
            </div>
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
                <span class="ms-auto text-muted small"><?= $total ?> booking(s)</span>
            </div>

            <!-- Bookings Table -->
            <div class="dfh-table">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Type</th>
                                <th>Pickup</th>
                                <th>Date & Time</th>
                                <th>Amount</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($bookings): ?>
                            <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td>
                                    <a href="<?= APP_URL ?>/customer/booking-detail.php?id=<?= $b['id'] ?>" class="fw-semibold text-navy text-decoration-none small">
                                        <?= e($b['booking_ref']) ?>
                                    </a>
                                    <div class="text-muted" style="font-size:10px;"><?= timeAgo($b['created_at']) ?></div>
                                </td>
                                <td><?= bookingTypeLabel($b['booking_type']) ?></td>
                                <td><span class="small"><?= $b['booking_type'] === 'driver_vehicle' ? e(truncate($b['pickup_location'], 30)) : '—' ?></span></td>
                                <td>
                                    <span class="small fw-semibold"><?= formatDate($b['travel_date']) ?></span><br>
                                    <span class="text-muted" style="font-size:11px;"><?= substr($b['travel_time'],0,5) ?></span>
                                </td>
                                <td><span class="fw-semibold small"><?= formatCurrency((float)$b['total_amount']) ?></span></td>
                                <td><?= paymentStatusBadge($b['payment_status'] ?? 'pending') ?></td>
                                <td><?= bookingStatusBadge($b['status']) ?></td>
                                <td>
                                    <div class="d-flex gap-1 flex-wrap">
                                        <a href="<?= APP_URL ?>/customer/booking-detail.php?id=<?= $b['id'] ?>" class="btn btn-xs btn-outline-primary" style="font-size:11px;padding:3px 8px;" title="View">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                        <?php if ($b['status'] === 'awaiting_payment'): ?>
                                        <a href="<?= APP_URL ?>/customer/payment.php?id=<?= $b['id'] ?>" class="btn btn-xs btn-warning text-dark" style="font-size:11px;padding:3px 8px;" title="Pay">
                                            <i class="fa-solid fa-credit-card"></i>
                                        </a>
                                        <?php endif; ?>
                                        <?php if ($b['invoice_no']): ?>
                                        <a href="<?= APP_URL ?>/customer/invoice.php?id=<?= $b['id'] ?>" class="btn btn-xs btn-outline-secondary" style="font-size:11px;padding:3px 8px;" title="Invoice">
                                            <i class="fa-solid fa-file-invoice"></i>
                                        </a>
                                        <?php endif; ?>
                                        <?php if (in_array($b['status'], ['pending','awaiting_payment','payment_verification'])): ?>
                                        <button class="btn btn-xs btn-outline-danger" style="font-size:11px;padding:3px 8px;" title="Cancel"
                                                onclick="cancelBooking(<?= $b['id'] ?>, '<?= e($b['booking_ref']) ?>')">
                                            <i class="fa-solid fa-ban"></i>
                                        </button>
                                        <?php endif; ?>
                                        <?php if ($b['status'] === 'completed'): ?>
                                        <a href="<?= APP_URL ?>/customer/ratings.php?booking=<?= $b['id'] ?>" class="btn btn-xs btn-outline-warning" style="font-size:11px;padding:3px 8px;" title="Rate">
                                            <i class="fa-solid fa-star"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="fa-solid fa-calendar-xmark fa-3x text-muted mb-3 d-block"></i>
                                    <div class="text-muted mb-3">No bookings found<?= $status ? ' for this status' : '' ?></div>
                                    <a href="<?= APP_URL ?>/customer/book.php" class="btn btn-primary btn-sm">Make a Booking</a>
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

<!-- Cancel Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-ban me-2"></i>Cancel Booking</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= APP_URL ?>/api/bookings.php">
                <input type="hidden" name="action" value="cancel">
                <input type="hidden" name="booking_id" id="cancelBookingId">
                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                <div class="modal-body">
                    <p>Are you sure you want to cancel booking <strong id="cancelRef"></strong>?</p>
                    <div class="mb-3">
                        <label class="form-label">Reason for cancellation *</label>
                        <textarea name="reason" class="form-control" rows="3" required placeholder="Please provide a reason..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Booking</button>
                    <button type="submit" class="btn btn-danger"><i class="fa-solid fa-ban me-1"></i>Cancel Booking</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function cancelBooking(id, ref) {
    document.getElementById('cancelBookingId').value = id;
    document.getElementById('cancelRef').textContent = ref;
    new bootstrap.Modal(document.getElementById('cancelModal')).show();
}
</script>
</body>
</html>
