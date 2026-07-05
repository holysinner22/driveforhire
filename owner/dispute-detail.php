<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

Auth::requireRole('owner');
$userId = Auth::id();
$db = db();

$disputeId = Security::sanitizeInt(get('id'));
$dispute = $db->fetchOne(
    "SELECT d.*, b.booking_ref, b.total_amount 
     FROM disputes d 
     JOIN bookings b ON d.booking_id = b.id 
     WHERE d.id = ? AND d.owner_id = ?",
    [$disputeId, $userId]
);

if (!$dispute) {
    flash("Dispute not found.", "danger");
    redirect(APP_URL . '/owner/disputes.php');
}

// Handle reply
if (isPost() && post('action') === 'reply' && Auth::verifyCsrf(post('csrf_token'))) {
    if ($dispute['status'] === 'closed' || $dispute['status'] === 'resolved') {
        flash("You cannot reply to a closed dispute.", "warning");
    } else {
        $message = Security::clean(post('message'));
        if (!empty($message)) {
            $db->insert(
                "INSERT INTO dispute_messages (dispute_id, sender_id, message, created_at) VALUES (?, ?, ?, NOW())",
                [$disputeId, $userId, $message]
            );
            // Update status to seller_replied
            $db->execute("UPDATE disputes SET status = 'seller_replied' WHERE id = ?", [$disputeId]);
            flash("Reply added successfully.", "success");
        }
    }
    redirect(APP_URL . '/owner/dispute-detail.php?id=' . $disputeId);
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
$pageTitle  = 'Dispute Detail — Owner';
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
    <?php require_once __DIR__ . '/../includes/owner-sidebar.php'; ?>
    <div class="admin-main">
        <header class="admin-topbar d-flex justify-content-between align-items-center">
            <div>
                <a href="disputes.php" class="text-decoration-none text-muted mb-2 d-inline-block"><i class="fa-solid fa-arrow-left me-1"></i>Back to Disputes</a>
                <h1 class="h5 mb-0 fw-bold">Dispute for <?= e($dispute['booking_ref']) ?></h1>
            </div>
            <div>
                <span class="badge bg-secondary p-2 fs-6">Status: <?= ucfirst($dispute['status']) ?></span>
            </div>
        </header>

        <div class="admin-content">
            <?= flashMessage() ?>

            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <h5 class="fw-bold border-bottom pb-2 mb-3">Dispute Summary</h5>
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
                    $roleClass = 'message-owner';
                    $roleLabel = 'You (Seller)';
                    if ($msg['role'] === 'customer') { $roleClass = 'message-customer'; $roleLabel = 'Customer (Buyer)'; }
                    if ($msg['role'] === 'admin') { $roleClass = 'message-admin'; $roleLabel = 'System Admin'; }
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

            <?php if (!in_array($dispute['status'], ['resolved', 'closed'])): ?>
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Add your Response</h6>
                    <form method="POST">
                        <?= Auth::csrfField() ?>
                        <input type="hidden" name="action" value="reply">
                        <div class="mb-3">
                            <textarea name="message" class="form-control" rows="4" required placeholder="Type your response to the customer's claims..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-success"><i class="fa-solid fa-paper-plane me-1"></i>Submit Response</button>
                    </form>
                </div>
            </div>
            <?php else: ?>
            <div class="alert alert-info">
                <i class="fa-solid fa-info-circle me-2"></i>This dispute has been resolved. No further replies can be added.
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
