<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AdminController.php';
require_once __DIR__ . '/../controllers/PaymentController.php';

Auth::requireRole('admin');

$page    = max(1, (int)get('page', 1));
$method  = Security::clean(get('method', ''));
$from    = Security::clean(get('date_from', ''));
$to      = Security::clean(get('date_to', ''));
$verifyId = Security::sanitizeInt(get('verify'));

$filters = ['method'=>$method,'date_from'=>$from,'date_to'=>$to];
$result  = PaymentController::getPending($page, $filters);
$payments = $result['data'];
$total   = $result['total'];
$pages   = $result['pages'];

// Handle verify/reject via modal
$verifyPayment = null;
if ($verifyId) {
    $verifyPayment = db()->fetchOne(
        "SELECT p.*, b.booking_ref, b.total_amount, b.travel_date, b.pickup_location, b.destination, b.booking_type, b.customer_id,
                up.full_name AS customer_name, u.email AS customer_email,
                pp.proof_file_path
         FROM payments p
         JOIN bookings b ON b.id=p.booking_id
         JOIN users u ON u.id=b.customer_id LEFT JOIN user_profiles up ON up.user_id=u.id
         LEFT JOIN payment_proofs pp ON pp.payment_id=p.id
         WHERE p.id=?",
        [$verifyId]
    );
}

$activePage = 'payments';
$pageTitle  = 'Payment Verification — DriveForHire Admin';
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

            <!-- Filters -->
            <div class="filters-bar mb-4">
                <form method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
                    <div>
                        <label class="form-label small mb-1">Payment Method</label>
                        <select name="method" class="form-select form-select-sm">
                            <option value="">All Methods</option>
                            <option value="bank_transfer" <?= $method==='bank_transfer'?'selected':'' ?>>Bank Transfer</option>
                            <option value="cheque" <?= $method==='cheque'?'selected':'' ?>>Cheque</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label small mb-1">From Date</label>
                        <input type="date" name="date_from" class="form-control form-control-sm" value="<?= e($from) ?>">
                    </div>
                    <div>
                        <label class="form-label small mb-1">To Date</label>
                        <input type="date" name="date_to" class="form-control form-control-sm" value="<?= e($to) ?>">
                    </div>
                    <button class="btn btn-primary btn-sm">Filter</button>
                    <a href="?" class="btn btn-outline-secondary btn-sm">Clear</a>
                    <span class="ms-auto text-muted small align-self-center"><?= $total ?> pending payment(s)</span>
                </form>
            </div>

            <?php if ($verifyPayment): ?>
            <!-- Verification Split View -->
            <div class="verify-layout">
                <!-- Document Viewer -->
                <div class="doc-viewer">
                    <div class="doc-viewer-header">
                        <i class="fa-solid fa-file-image me-2"></i>
                        Payment Proof — <?= e($verifyPayment['booking_ref']) ?>
                        <a href="?" class="btn btn-sm btn-outline-light ms-auto">
                            <i class="fa-solid fa-xmark me-1"></i>Close
                        </a>
                    </div>
                    <div class="doc-viewer-body">
                        <?php if ($verifyPayment['proof_file_path'] && file_exists(ROOT_PATH . '/' . $verifyPayment['proof_file_path'])): ?>
                            <?php if (preg_match('/\.(jpg|jpeg|png|gif)$/i', $verifyPayment['proof_file_path'])): ?>
                            <img src="<?= APP_URL ?>/<?= e($verifyPayment['proof_file_path']) ?>" alt="Payment proof">
                            <?php else: ?>
                            <iframe src="<?= APP_URL ?>/<?= e($verifyPayment['proof_file_path']) ?>" style="width:100%;height:100%;border:none;"></iframe>
                            <?php endif; ?>
                        <?php else: ?>
                        <div class="text-muted text-center"><i class="fa-solid fa-image-slash fa-3x mb-3 d-block"></i>No proof file available</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Verify Form -->
                <div class="verify-form">
                    <div class="p-3 border-bottom" style="background:#1a365d;color:white;">
                        <h6 class="mb-0 fw-bold"><i class="fa-solid fa-check-circle me-2"></i>Payment Review</h6>
                    </div>
                    <div class="p-4">
                        <!-- Booking Details -->
                        <div class="mb-4">
                            <h6 class="fw-bold text-muted small mb-2">BOOKING DETAILS</h6>
                            <?php
                            $details = [
                                'Booking Ref'   => $verifyPayment['booking_ref'],
                                'Customer'      => $verifyPayment['customer_name'],
                                'Email'         => $verifyPayment['customer_email'],
                                'Trip Date'     => formatDate($verifyPayment['travel_date']),
                            ];
                            if ($verifyPayment['booking_type'] === 'driver_vehicle') {
                                $details['Route'] = truncate($verifyPayment['pickup_location'],25) . ' → ' . truncate($verifyPayment['destination'],25);
                            }
                            $details['Booking Total'] = formatCurrency((float)$verifyPayment['total_amount']);
                            $details['Payment Amount'] = formatCurrency((float)$verifyPayment['amount']);
                            $details['Method'] = ucfirst(str_replace('_',' ',$verifyPayment['payment_method']));
                            if ($verifyPayment['bank_name'])   $details['Bank']      = $verifyPayment['bank_name'];
                            if ($verifyPayment['reference_no'])$details['Ref No']    = $verifyPayment['reference_no'];
                            if ($verifyPayment['cheque_number'])$details['Cheque No']= $verifyPayment['cheque_number'];
                            if ($verifyPayment['payment_date'])$details['Pay Date']  = formatDate($verifyPayment['payment_date']);
                            foreach ($details as $k => $v): ?>
                            <div class="d-flex justify-content-between border-bottom py-2 small">
                                <span class="text-muted"><?= $k ?></span>
                                <span class="fw-semibold text-end"><?= e($v) ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Verify Action -->
                        <form method="POST" action="<?= APP_URL ?>/api/payments.php" class="mb-3">
                            <input type="hidden" name="action" value="verify">
                            <input type="hidden" name="payment_id" value="<?= $verifyPayment['id'] ?>">
                            <?= Auth::csrfField() ?>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Verification Notes (optional)</label>
                                <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Any internal notes..."></textarea>
                            </div>
                            <button class="btn btn-success w-100 fw-semibold">
                                <i class="fa-solid fa-circle-check me-2"></i>Verify & Confirm Payment
                            </button>
                        </form>

                        <!-- Reject Action -->
                        <form method="POST" action="<?= APP_URL ?>/api/payments.php">
                            <input type="hidden" name="action" value="reject">
                            <input type="hidden" name="payment_id" value="<?= $verifyPayment['id'] ?>">
                            <?= Auth::csrfField() ?>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Rejection Reason *</label>
                                <textarea name="reason" class="form-control form-control-sm" rows="2" placeholder="Tell customer why..." required></textarea>
                            </div>
                            <button class="btn btn-outline-danger w-100">
                                <i class="fa-solid fa-ban me-2"></i>Reject Payment
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <!-- Payments Table -->
            <div class="dfh-table">
                <div class="table-toolbar">
                    <h6 class="fw-bold mb-0"><i class="fa-solid fa-money-bill-wave text-warning me-2"></i>Pending Payment Verifications</h6>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr>
                            <th>Booking Ref</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Bank</th>
                            <th>Pay Date</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th>Actions</th>
                        </tr></thead>
                        <tbody>
                            <?php if ($payments): ?>
                            <?php foreach ($payments as $p): ?>
                            <tr>
                                <td class="fw-semibold small"><?= e($p['booking_ref']) ?></td>
                                <td class="small">
                                    <div class="fw-semibold"><?= e(truncate($p['customer_name'],20)) ?></div>
                                    <div class="text-muted" style="font-size:11px;"><?= e($p['customer_email']) ?></div>
                                </td>
                                <td class="fw-semibold"><?= formatCurrency((float)$p['amount']) ?></td>
                                <td><?= paymentMethodBadge($p['payment_method']) ?></td>
                                <td class="small"><?= e($p['bank_name']??'—') ?></td>
                                <td class="small"><?= $p['payment_date'] ? formatDate($p['payment_date']) : '—' ?></td>
                                <td><?= paymentStatusBadge($p['payment_status']) ?></td>
                                <td class="small text-muted"><?= timeAgo($p['created_at']) ?></td>
                                <td>
                                    <a href="?verify=<?= $p['id'] ?>" class="btn btn-sm btn-primary">
                                        <i class="fa-solid fa-eye me-1"></i>Review
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr><td colspan="9" class="text-center py-5">
                                <i class="fa-solid fa-circle-check fa-3x text-success mb-3 d-block"></i>
                                <div class="text-muted">No pending payments to verify</div>
                            </td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pages > 1): ?>
                <div class="p-3 border-top"><?= renderPagination($page, $pages, '?' . http_build_query($filters)) ?></div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
