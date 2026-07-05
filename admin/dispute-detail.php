<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

Auth::requireRole('admin');
$adminId = Auth::id();
$db = db();

$disputeId = Security::sanitizeInt(get('id'));
$dispute = $db->fetchOne(
    "SELECT d.*, b.booking_ref, b.total_amount 
     FROM disputes d 
     JOIN bookings b ON d.booking_id = b.id 
     WHERE d.id = ?",
    [$disputeId]
);

if (!$dispute) {
    flash("Dispute not found.", "danger");
    redirect(APP_URL . '/admin/disputes.php');
}

// Handle reply
if (isPost() && post('action') === 'reply' && Auth::verifyCsrf(post('csrf_token'))) {
    $message = Security::clean(post('message'));
    if (!empty($message)) {
        $db->insert(
            "INSERT INTO dispute_messages (dispute_id, sender_id, message, created_at) VALUES (?, ?, ?, NOW())",
            [$disputeId, $adminId, $message]
        );
        if ($dispute['status'] === 'open' || $dispute['status'] === 'seller_replied') {
            $db->execute("UPDATE disputes SET status = 'investigating' WHERE id = ?", [$disputeId]);
        }
        flash("Admin message added.", "success");
    }
    redirect(APP_URL . '/admin/dispute-detail.php?id=' . $disputeId);
}

// Handle resolution
if (isPost() && post('action') === 'resolve' && Auth::verifyCsrf(post('csrf_token'))) {
    $resolution = Security::clean(post('resolution'));
    if (in_array($resolution, ['refund', 'replacement', 'penalty', 'dismissed'])) {
        $db->execute(
            "UPDATE disputes SET status = 'resolved', resolution = ?, resolved_by = ?, resolved_at = NOW() WHERE id = ?",
            [$resolution, $adminId, $disputeId]
        );

        // If resolution is refund or penalty, we may update escrow payment status
        if ($resolution === 'refund') {
            // Update escrow status to refunded
            $db->execute("UPDATE escrow_payments SET status = 'refunded' WHERE booking_id = ?", [$dispute['booking_id']]);
        }

        flash("Dispute resolved successfully as: " . ucfirst($resolution), "success");
    }
    redirect(APP_URL . '/admin/dispute-detail.php?id=' . $disputeId);
}

// Handle close
if (isPost() && post('action') === 'close' && Auth::verifyCsrf(post('csrf_token'))) {
    $db->execute("UPDATE disputes SET status = 'closed' WHERE id = ?", [$disputeId]);
    flash("Dispute closed.", "info");
    redirect(APP_URL . '/admin/dispute-detail.php?id=' . $disputeId);
}

// Fetch messages
$messages = $db->fetchAll(
    "SELECT dm.*, u.role, up.full_name 
     FROM dispute_messages dm 
     JOIN users u ON dm.sender_id = u.id 
     LEFT JOIN user_profiles up ON u.id = up.user_id 
     WHERE dm.dispute_id = ? 
     ORDER BY dm.created_at ASC",
    [$disputeId]
);

$activePage = 'disputes';
$pageTitle  = 'Dispute Resolution — Admin';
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
    <style>
        .message-box { background: #fff; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; border: 1px solid #eef2f5; }
        .message-customer { border-left: 4px solid #0d6efd; }
        .message-owner { border-left: 4px solid #198754; }
        .message-admin { border-left: 4px solid #dc3545; background: #fffcfc; }
    </style>
</head>
<body class="admin-body">
<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <div class="admin-main">
        <header class="admin-topbar d-flex justify-content-between align-items-center">
            <div>
                <a href="disputes.php" class="text-decoration-none text-muted mb-2 d-inline-block"><i class="fa-solid fa-arrow-left me-1"></i>Back to Disputes</a>
                <h1 class="h5 mb-0 fw-bold">Dispute Resolution: <?= e($dispute['booking_ref']) ?></h1>
            </div>
            <div>
                <span class="badge bg-secondary p-2 fs-6">Status: <?= ucfirst($dispute['status']) ?></span>
            </div>
        </header>

        <div class="admin-content p-4">
            <?= flashMessage() ?>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-body">
                            <h5 class="fw-bold border-bottom pb-2 mb-3">Dispute Details</h5>
                            <div class="row">
                                <div class="col-md-6 mb-2"><strong>Reason:</strong> <?= e($dispute['reason']) ?></div>
                                <div class="col-md-6 mb-2"><strong>Opened On:</strong> <?= date('M d, Y', strtotime($dispute['created_at'])) ?></div>
                                <div class="col-md-6 mb-2"><strong>Resolution:</strong> <?= ucfirst($dispute['resolution']) ?></div>
                                <div class="col-md-6 mb-2"><strong>Booking Value:</strong> TZS <?= number_format($dispute['total_amount'], 2) ?></div>
                            </div>
                        </div>
                    </div>

                    <h5 class="fw-bold mb-3">Messages & Evidence</h5>
                    <div class="messages-container mb-4">
                        <?php foreach($messages as $msg): 
                            $roleClass = 'message-admin';
                            $roleLabel = 'System Admin (You)';
                            if ($msg['role'] === 'customer') { $roleClass = 'message-customer'; $roleLabel = 'Customer (Buyer)'; }
                            if ($msg['role'] === 'owner') { $roleClass = 'message-owner'; $roleLabel = 'Seller (Owner)'; }
                        ?>
                        <div class="message-box <?= $roleClass ?> shadow-sm">
                            <div class="d-flex justify-content-between mb-2 border-bottom pb-1">
                                <strong class="text-dark"><?= e($msg['full_name']) ?> <span class="badge bg-light text-dark ms-1"><?= $roleLabel ?></span></strong>
                                <small class="text-muted"><?= date('M d, Y H:i', strtotime($msg['created_at'])) ?></small>
                            </div>
                            <div><?= nl2br(e($msg['message'])) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (!in_array($dispute['status'], ['closed'])): ?>
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-body">
                            <h6 class="fw-bold mb-3">Post a Message (Visible to Buyer and Seller)</h6>
                            <form method="POST">
                                <?= Auth::csrfField() ?>
                                <input type="hidden" name="action" value="reply">
                                <div class="mb-3">
                                    <textarea name="message" class="form-control" rows="3" required placeholder="Type your investigation questions or updates here..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-paper-plane me-1"></i>Post Message</button>
                            </form>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="col-lg-4">
                    <div class="card shadow-sm border-0 mb-4 border-top border-primary border-4">
                        <div class="card-body">
                            <h6 class="fw-bold mb-3">Admin Actions</h6>
                            
                            <?php if ($dispute['status'] !== 'resolved' && $dispute['status'] !== 'closed'): ?>
                            <form method="POST" class="mb-4" onsubmit="return confirm('Are you sure you want to finalize this resolution?');">
                                <?= Auth::csrfField() ?>
                                <input type="hidden" name="action" value="resolve">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Final Resolution</label>
                                    <select name="resolution" class="form-select" required>
                                        <option value="">-- Select Decision --</option>
                                        <option value="refund">Refund Buyer (Cancel Escrow)</option>
                                        <option value="replacement">Offer Replacement</option>
                                        <option value="penalty">Penalize Seller</option>
                                        <option value="dismissed">Dismiss Complaint (Release Escrow)</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-gavel me-1"></i>Resolve Dispute</button>
                            </form>
                            <?php endif; ?>

                            <?php if ($dispute['status'] !== 'closed'): ?>
                            <form method="POST" onsubmit="return confirm('Close this dispute? No further actions can be taken.');">
                                <?= Auth::csrfField() ?>
                                <input type="hidden" name="action" value="close">
                                <button type="submit" class="btn btn-outline-danger w-100"><i class="fa-solid fa-lock me-1"></i>Close Dispute</button>
                            </form>
                            <?php else: ?>
                                <div class="alert alert-secondary mb-0">This dispute is permanently closed.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
