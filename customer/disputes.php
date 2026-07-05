<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

Auth::requireRole('customer');
$userId = Auth::id();
$db = db();

// Handle new dispute creation
if (isPost() && post('action') === 'create_dispute' && Auth::verifyCsrf(post('csrf_token'))) {
    $bookingId   = (int)post('booking_id');
    $reason      = Security::clean(post('reason'));
    $description = Security::clean(post('description'));

    $booking = $db->fetchOne("SELECT id, status FROM bookings WHERE id = ? AND customer_id = ?", [$bookingId, $userId]);
    if (!$booking) {
        flash("Invalid booking selected.", "danger");
    } elseif (empty($reason) || empty($description)) {
        flash("Reason and description are required.", "danger");
    } else {
        $owner = $db->fetchOne(
            "SELECT v.owner_id FROM booking_services bs JOIN vehicles v ON bs.vehicle_id = v.id WHERE bs.booking_id = ?",
            [$bookingId]
        );
        $ownerId = $owner['owner_id'] ?? null;

        $disputeId = $db->insert(
            "INSERT INTO disputes (booking_id, customer_id, owner_id, reason, description, status, created_at) VALUES (?, ?, ?, ?, ?, 'open', NOW())",
            [$bookingId, $userId, $ownerId, $reason, $description]
        );
        $db->execute(
            "INSERT INTO dispute_messages (dispute_id, sender_id, message, created_at) VALUES (?, ?, ?, NOW())",
            [$disputeId, $userId, $description]
        );
        flash("Dispute submitted successfully. Our team will review it shortly.", "success");
    }
    redirect(APP_URL . '/customer/disputes.php');
}

// Fetch user disputes
$disputes = $db->fetchAll(
    "SELECT d.*, b.booking_ref, b.total_amount
     FROM disputes d
     JOIN bookings b ON d.booking_id = b.id
     WHERE d.customer_id = ?
     ORDER BY d.created_at DESC",
    [$userId]
);

// Eligible bookings for new dispute
$eligibleBookings = $db->fetchAll(
    "SELECT id, booking_ref, status FROM bookings
     WHERE customer_id = ? AND status IN ('in_progress', 'completed')
     AND id NOT IN (SELECT booking_id FROM disputes WHERE customer_id = ?)",
    [$userId, $userId]
);

$activePage = 'disputes';
$pageTitle  = 'My Disputes — DriveForHire';

// Status helpers
function disputeStatusConfig(string $status): array {
    return match($status) {
        'open'            => ['class' => 'status-open',          'label' => 'Open',              'icon' => 'fa-circle-exclamation', 'dot' => '#f59e0b'],
        'investigating'   => ['class' => 'status-investigating', 'label' => 'Investigating',      'icon' => 'fa-magnifying-glass',   'dot' => '#3b82f6'],
        'seller_replied'  => ['class' => 'status-replied',       'label' => 'Response Received',  'icon' => 'fa-comment-dots',       'dot' => '#8b5cf6'],
        'closed'          => ['class' => 'status-closed',        'label' => 'Closed',             'icon' => 'fa-circle-check',       'dot' => '#6b7280'],
        default           => ['class' => 'status-open',          'label' => ucfirst($status),     'icon' => 'fa-circle',             'dot' => '#6b7280'],
    };
}
function resolutionConfig(?string $res): array {
    return match($res) {
        'refunded'         => ['class' => 'res-refunded',  'label' => 'Refunded',        'icon' => 'fa-rotate-left'],
        'favour_customer'  => ['class' => 'res-won',       'label' => 'Ruled in your favour', 'icon' => 'fa-trophy'],
        'favour_operator'  => ['class' => 'res-lost',      'label' => 'Ruled for operator',   'icon' => 'fa-scale-balanced'],
        default            => ['class' => 'res-pending',   'label' => 'Awaiting Review', 'icon' => 'fa-hourglass-half'],
    };
}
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
        /* ── Page Layout ── */
        body { font-family: 'Poppins', sans-serif; background: #f0f2f5; }
        .customer-layout { display: flex; min-height: 100vh; }
        .customer-main {
            margin-left: var(--sidebar-width);
            flex: 1;
            padding: 28px 32px;
            max-width: 100%;
        }
        @media (max-width: 991.98px) {
            .customer-main { margin-left: 0; padding: 16px; }
        }

        /* ── Hero Header ── */
        .disputes-hero {
            background: linear-gradient(135deg, #0f2241 0%, #1a365d 50%, #1e3f6e 100%);
            border-radius: 18px;
            padding: 28px 32px;
            margin-bottom: 28px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .disputes-hero::before {
            content: '';
            position: absolute;
            top: -40px; right: -40px;
            width: 200px; height: 200px;
            background: radial-gradient(circle, rgba(212,175,55,0.12) 0%, transparent 70%);
            border-radius: 50%;
        }
        .disputes-hero::after {
            content: '';
            position: absolute;
            bottom: -60px; left: 30%;
            width: 280px; height: 280px;
            background: radial-gradient(circle, rgba(255,255,255,0.03) 0%, transparent 70%);
            border-radius: 50%;
        }
        .hero-left h1 {
            font-size: 1.75rem;
            font-weight: 800;
            color: #fff;
            margin: 0 0 4px;
        }
        .hero-left p {
            color: rgba(255,255,255,0.6);
            font-size: 0.875rem;
            margin: 0;
        }
        .hero-icon {
            width: 56px; height: 56px;
            background: rgba(212,175,55,0.15);
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem;
            color: #d4af37;
            margin-right: 16px;
            flex-shrink: 0;
        }
        .btn-open-dispute {
            background: linear-gradient(135deg, #d4af37, #b8960e);
            color: #0f2241;
            border: none;
            font-weight: 700;
            font-size: 0.9rem;
            padding: 12px 24px;
            border-radius: 12px;
            display: flex; align-items: center; gap: 8px;
            transition: all 0.3s ease;
            white-space: nowrap;
            position: relative; z-index: 1;
            cursor: pointer;
        }
        .btn-open-dispute:hover {
            background: linear-gradient(135deg, #f0cc4a, #d4af37);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(212,175,55,0.4);
            color: #0f2241;
        }
        .btn-open-dispute:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        /* ── Stats Row ── */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 28px;
        }
        @media (max-width: 768px) { .stats-row { grid-template-columns: repeat(2, 1fr); } }
        .mini-stat {
            background: #fff;
            border-radius: 14px;
            padding: 18px 20px;
            display: flex; align-items: center; gap: 14px;
            border: 1px solid #e8ecf0;
            box-shadow: 0 2px 12px rgba(0,0,0,0.05);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .mini-stat:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,0.09); }
        .mini-stat-icon {
            width: 44px; height: 44px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .mini-stat-num { font-size: 1.5rem; font-weight: 800; color: #1a365d; line-height: 1; }
        .mini-stat-lbl { font-size: 0.75rem; color: #6b7280; font-weight: 500; margin-top: 2px; }

        /* ── Two-column content ── */
        .disputes-body {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 24px;
            align-items: start;
        }
        @media (max-width: 1100px) { .disputes-body { grid-template-columns: 1fr; } }

        /* ── Disputes Panel ── */
        .disputes-panel {
            background: #fff;
            border-radius: 18px;
            border: 1px solid #e8ecf0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            overflow: hidden;
        }
        .panel-header {
            padding: 20px 24px 16px;
            border-bottom: 1px solid #f0f2f5;
            display: flex; align-items: center; justify-content: space-between;
        }
        .panel-title {
            font-size: 1rem;
            font-weight: 700;
            color: #1a365d;
            display: flex; align-items: center; gap: 8px;
        }

        /* ── Empty State ── */
        .empty-state {
            text-align: center;
            padding: 60px 32px;
        }
        .empty-state-icon {
            width: 80px; height: 80px;
            background: linear-gradient(135deg, #f0f4ff, #e8ecf8);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem;
            color: #94a3b8;
            margin: 0 auto 20px;
        }
        .empty-state h5 { font-weight: 700; color: #374151; margin-bottom: 8px; }
        .empty-state p  { color: #9ca3af; font-size: 0.875rem; max-width: 280px; margin: 0 auto 24px; }

        /* ── Dispute Cards ── */
        .dispute-card {
            padding: 20px 24px;
            border-bottom: 1px solid #f0f2f5;
            transition: background 0.2s;
            display: flex;
            align-items: flex-start;
            gap: 16px;
        }
        .dispute-card:last-child { border-bottom: none; }
        .dispute-card:hover { background: #fafbfc; }
        .dispute-avatar {
            width: 48px; height: 48px;
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .dispute-card-body { flex: 1; min-width: 0; }
        .dispute-card-top {
            display: flex; align-items: flex-start; justify-content: space-between; gap: 8px;
            margin-bottom: 6px;
        }
        .dispute-ref {
            font-weight: 700;
            font-size: 0.9rem;
            color: #1a365d;
            white-space: nowrap;
        }
        .dispute-reason {
            font-size: 0.875rem;
            color: #374151;
            font-weight: 500;
            margin-bottom: 8px;
            line-height: 1.4;
        }
        .dispute-meta {
            display: flex; align-items: center; flex-wrap: wrap; gap: 10px;
            font-size: 0.75rem; color: #9ca3af;
        }
        .dispute-meta-item { display: flex; align-items: center; gap: 4px; }
        .dispute-view-btn {
            background: #f0f4ff;
            color: #1a365d;
            border: 1px solid #dde3f0;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 8px;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.2s;
            flex-shrink: 0;
        }
        .dispute-view-btn:hover {
            background: #1a365d;
            color: #fff;
            border-color: #1a365d;
        }

        /* ── Status Badges ── */
        .status-pill {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 0.72rem;
            font-weight: 600;
        }
        .status-open          { background: #fef3c7; color: #92400e; }
        .status-investigating { background: #dbeafe; color: #1e40af; }
        .status-replied       { background: #ede9fe; color: #5b21b6; }
        .status-closed        { background: #f3f4f6; color: #4b5563; }
        .res-pending          { background: #f9fafb; color: #6b7280; border: 1px solid #e5e7eb; }
        .res-refunded         { background: #dcfce7; color: #166534; }
        .res-won              { background: #fef9c3; color: #713f12; }
        .res-lost             { background: #fee2e2; color: #991b1b; }

        /* ── Policy Side Panel ── */
        .policy-panel {
            background: #fff;
            border-radius: 18px;
            border: 1px solid #e8ecf0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            overflow: hidden;
            position: sticky;
            top: 24px;
        }
        .policy-panel-header {
            background: linear-gradient(135deg, #1a365d, #2b4c7e);
            padding: 18px 20px;
            display: flex; align-items: center; justify-content: space-between;
        }
        .policy-panel-header h6 {
            color: #fff;
            font-weight: 700;
            font-size: 0.875rem;
            margin: 0;
            display: flex; align-items: center; gap: 8px;
        }
        .binding-badge {
            background: rgba(212,175,55,0.2);
            color: #d4af37;
            border: 1px solid rgba(212,175,55,0.35);
            font-size: 0.65rem;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 30px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .policy-intro {
            padding: 14px 20px;
            font-size: 0.78rem;
            color: #6b7280;
            line-height: 1.6;
            background: #fafbfc;
            border-bottom: 1px solid #f0f2f5;
        }
        .policy-accordion {}
        .policy-item {
            border-bottom: 1px solid #f0f2f5;
        }
        .policy-item:last-child { border-bottom: none; }
        .policy-toggle {
            width: 100%;
            background: none;
            border: none;
            padding: 14px 20px;
            display: flex; align-items: center; gap: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.8rem;
            font-weight: 600;
            color: #1a365d;
            cursor: pointer;
            text-align: left;
            transition: background 0.2s;
        }
        .policy-toggle:hover { background: #f8fafc; }
        .policy-toggle-icon {
            width: 30px; height: 30px;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.75rem;
            flex-shrink: 0;
        }
        .policy-toggle-chevron {
            margin-left: auto;
            font-size: 0.7rem;
            color: #9ca3af;
            transition: transform 0.25s;
        }
        .policy-toggle[aria-expanded="true"] .policy-toggle-chevron {
            transform: rotate(180deg);
        }
        .policy-body {
            padding: 0 20px 16px;
            font-size: 0.78rem;
            color: #6b7280;
            line-height: 1.7;
        }
        .policy-body ul { padding-left: 16px; margin: 0; }
        .policy-body li { margin-bottom: 6px; }
        .policy-body strong { color: #374151; }

        /* ── Modal ── */
        .dispute-modal .modal-content {
            border-radius: 18px;
            border: none;
            box-shadow: 0 24px 80px rgba(0,0,0,0.2);
        }
        .dispute-modal .modal-header {
            background: linear-gradient(135deg, #0f2241, #1a365d);
            padding: 22px 28px;
            border-radius: 18px 18px 0 0;
            border: none;
        }
        .dispute-modal .modal-title {
            color: #fff;
            font-weight: 700;
            font-size: 1.1rem;
            display: flex; align-items: center; gap: 10px;
        }
        .dispute-modal .modal-title i { color: #d4af37; }
        .dispute-modal .btn-close { filter: invert(1); opacity: 0.7; }
        .dispute-modal .modal-body { padding: 28px; }
        .dispute-modal .modal-footer {
            padding: 16px 28px;
            border-top: 1px solid #f0f2f5;
            border-radius: 0 0 18px 18px;
        }
        .form-label-styled {
            font-size: 0.82rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 6px;
        }
        .form-control-styled, .form-select-styled {
            border: 1.5px solid #e5e7eb;
            border-radius: 10px;
            font-size: 0.875rem;
            padding: 10px 14px;
            font-family: 'Poppins', sans-serif;
            transition: border-color 0.2s, box-shadow 0.2s;
            background: #fafafa;
        }
        .form-control-styled:focus, .form-select-styled:focus {
            border-color: #1a365d;
            box-shadow: 0 0 0 3px rgba(26,54,93,0.1);
            background: #fff;
            outline: none;
        }
        .warning-note {
            background: #fef3c7;
            border: 1px solid #fde68a;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 0.78rem;
            color: #78350f;
            display: flex; align-items: flex-start; gap: 8px;
        }
        .btn-submit-dispute {
            background: linear-gradient(135deg, #1a365d, #2b4c7e);
            color: #fff;
            border: none;
            font-weight: 700;
            padding: 12px 28px;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.875rem;
            transition: all 0.2s;
        }
        .btn-submit-dispute:hover {
            background: linear-gradient(135deg, #0f2241, #1a365d);
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(26,54,93,0.3);
            color: #fff;
        }
        .btn-cancel-modal {
            background: #f3f4f6;
            color: #374151;
            border: none;
            font-weight: 600;
            padding: 12px 20px;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.875rem;
            transition: background 0.2s;
        }
        .btn-cancel-modal:hover { background: #e5e7eb; color: #374151; }
    </style>
</head>
<body>
<div class="customer-layout">
    <?php require_once __DIR__ . '/../includes/customer-sidebar.php'; ?>

    <main class="customer-main">

        <?= flashMessage() ?>

        <!-- ── Hero Header ── -->
        <div class="disputes-hero">
            <div class="d-flex align-items-center">
                <div class="hero-icon">
                    <i class="fa-solid fa-gavel"></i>
                </div>
                <div class="hero-left">
                    <h1>My Disputes</h1>
                    <p>File and track disputes for your bookings. All cases are reviewed by our team.</p>
                </div>
            </div>
            <?php if (!empty($eligibleBookings)): ?>
                <button class="btn-open-dispute" data-bs-toggle="modal" data-bs-target="#newDisputeModal">
                    <i class="fa-solid fa-plus"></i> Open a Dispute
                </button>
            <?php else: ?>
                <button class="btn-open-dispute" disabled title="No eligible bookings to dispute">
                    <i class="fa-solid fa-lock"></i> No Eligible Bookings
                </button>
            <?php endif; ?>
        </div>

        <!-- ── Stats Row ── -->
        <?php
        $total       = count($disputes);
        $open        = count(array_filter($disputes, fn($d) => $d['status'] === 'open'));
        $inProgress  = count(array_filter($disputes, fn($d) => in_array($d['status'], ['investigating','seller_replied'])));
        $closed      = count(array_filter($disputes, fn($d) => $d['status'] === 'closed'));
        ?>
        <div class="stats-row">
            <div class="mini-stat">
                <div class="mini-stat-icon" style="background:#eff6ff;color:#1d4ed8;">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
                <div>
                    <div class="mini-stat-num"><?= $total ?></div>
                    <div class="mini-stat-lbl">Total Disputes</div>
                </div>
            </div>
            <div class="mini-stat">
                <div class="mini-stat-icon" style="background:#fffbeb;color:#d97706;">
                    <i class="fa-solid fa-circle-exclamation"></i>
                </div>
                <div>
                    <div class="mini-stat-num"><?= $open ?></div>
                    <div class="mini-stat-lbl">Open</div>
                </div>
            </div>
            <div class="mini-stat">
                <div class="mini-stat-icon" style="background:#f0fdf4;color:#15803d;">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>
                <div>
                    <div class="mini-stat-num"><?= $inProgress ?></div>
                    <div class="mini-stat-lbl">In Review</div>
                </div>
            </div>
            <div class="mini-stat">
                <div class="mini-stat-icon" style="background:#f9fafb;color:#6b7280;">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <div class="mini-stat-num"><?= $closed ?></div>
                    <div class="mini-stat-lbl">Closed</div>
                </div>
            </div>
        </div>

        <!-- ── Two-Column Layout ── -->
        <div class="disputes-body">

            <!-- Left: Disputes List -->
            <div class="disputes-panel">
                <div class="panel-header">
                    <div class="panel-title">
                        <i class="fa-solid fa-list-ul text-primary"></i>
                        Dispute History
                    </div>
                    <span class="badge" style="background:#eff6ff;color:#1d4ed8;font-size:0.75rem;padding:5px 12px;border-radius:50px;">
                        <?= $total ?> <?= $total === 1 ? 'record' : 'records' ?>
                    </span>
                </div>

                <?php if (empty($disputes)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="fa-solid fa-gavel"></i>
                        </div>
                        <h5>No Disputes Yet</h5>
                        <p>You haven't filed any disputes. If you experience an issue with a booking, click "Open a Dispute" to get help.</p>
                        <?php if (!empty($eligibleBookings)): ?>
                        <button class="btn-open-dispute" data-bs-toggle="modal" data-bs-target="#newDisputeModal" style="margin:0 auto;display:inline-flex;">
                            <i class="fa-solid fa-plus"></i> Open a Dispute
                        </button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($disputes as $d):
                        $statusCfg = disputeStatusConfig($d['status']);
                        $resCfg    = resolutionConfig($d['resolution'] ?? null);
                        $iconColors = [
                            'open'           => ['bg' => '#fffbeb', 'color' => '#d97706', 'icon' => 'fa-triangle-exclamation'],
                            'investigating'  => ['bg' => '#eff6ff', 'color' => '#1d4ed8', 'icon' => 'fa-magnifying-glass'],
                            'seller_replied' => ['bg' => '#faf5ff', 'color' => '#7c3aed', 'icon' => 'fa-comment-dots'],
                            'closed'         => ['bg' => '#f9fafb', 'color' => '#6b7280', 'icon' => 'fa-circle-check'],
                        ];
                        $ic = $iconColors[$d['status']] ?? $iconColors['open'];
                    ?>
                    <div class="dispute-card">
                        <div class="dispute-avatar" style="background:<?= $ic['bg'] ?>;color:<?= $ic['color'] ?>;">
                            <i class="fa-solid <?= $ic['icon'] ?>"></i>
                        </div>
                        <div class="dispute-card-body">
                            <div class="dispute-card-top">
                                <div>
                                    <div class="dispute-ref"><?= e($d['booking_ref']) ?></div>
                                    <div class="dispute-reason"><?= e($d['reason']) ?></div>
                                </div>
                                <a href="dispute-detail.php?id=<?= $d['id'] ?>" class="dispute-view-btn">
                                    <i class="fa-solid fa-arrow-right me-1"></i>View
                                </a>
                            </div>
                            <div class="dispute-meta">
                                <span class="dispute-meta-item">
                                    <i class="fa-regular fa-calendar"></i>
                                    <?= date('M d, Y', strtotime($d['created_at'])) ?>
                                </span>
                                <span class="dispute-meta-item">
                                    <i class="fa-solid fa-money-bill-wave"></i>
                                    <?= formatCurrency($d['total_amount']) ?>
                                </span>
                                <span class="status-pill <?= $statusCfg['class'] ?>">
                                    <i class="fa-solid <?= $statusCfg['icon'] ?>"></i>
                                    <?= $statusCfg['label'] ?>
                                </span>
                                <span class="status-pill <?= $resCfg['class'] ?>">
                                    <i class="fa-solid <?= $resCfg['icon'] ?>"></i>
                                    <?= $resCfg['label'] ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Right: Policy Panel -->
            <aside class="policy-panel">
                <div class="policy-panel-header">
                    <h6><i class="fa-solid fa-gavel"></i> Rules & Regulations</h6>
                    <span class="binding-badge">Binding</span>
                </div>
                <div class="policy-intro">
                    Official terms governing payments, refunds, maintenance, fueling, and damages. All disputes are adjudicated per these guidelines.
                </div>
                <div class="policy-accordion" id="policyAccSide">

                    <div class="policy-item">
                        <button class="policy-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#ps1" aria-expanded="false">
                            <div class="policy-toggle-icon" style="background:#eff6ff;color:#1d4ed8;"><i class="fa-solid fa-money-bill-wave"></i></div>
                            Charges & Payments
                            <i class="fa-solid fa-chevron-down policy-toggle-chevron"></i>
                        </button>
                        <div id="ps1" class="collapse">
                            <div class="policy-body">
                                <ul>
                                    <li><strong>Fare:</strong> Base fare + duration (hourly/daily) + 25% VIP surcharge + 18% VAT.</li>
                                    <li><strong>Upfront Hold:</strong> Full payment (or 50% deposit for Vehicle-Only) via bank transfer or cheque before assignment.</li>
                                    <li><strong>Platform Fee:</strong> DriveForHire retains <strong>10%</strong>; the remaining 90% goes to driver/owner via escrow.</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="policy-item">
                        <button class="policy-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#ps2" aria-expanded="false">
                            <div class="policy-toggle-icon" style="background:#f0fdf4;color:#15803d;"><i class="fa-solid fa-shield-halved"></i></div>
                            Escrow & Payout
                            <i class="fa-solid fa-chevron-down policy-toggle-chevron"></i>
                        </button>
                        <div id="ps2" class="collapse">
                            <div class="policy-body">
                                <ul>
                                    <li><strong>Auto Hold:</strong> Funds locked in escrow upon admin payment verification.</li>
                                    <li><strong>Release:</strong> Payout released 24 hours after trip is marked <em>Completed</em>.</li>
                                    <li><strong>Dispute Freeze:</strong> Filing a dispute immediately freezes the escrow until resolution.</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="policy-item">
                        <button class="policy-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#ps3" aria-expanded="false">
                            <div class="policy-toggle-icon" style="background:#fef3c7;color:#d97706;"><i class="fa-solid fa-rotate-left"></i></div>
                            Cancellations & Refunds
                            <i class="fa-solid fa-chevron-down policy-toggle-chevron"></i>
                        </button>
                        <div id="ps3" class="collapse">
                            <div class="policy-body">
                                <ul>
                                    <li><strong>≥24h before:</strong> Full 100% refund.</li>
                                    <li><strong>12–24h before:</strong> 50% cancellation penalty.</li>
                                    <li><strong>&lt;12h before:</strong> Non-refundable.</li>
                                    <li><strong>Dispute Win:</strong> Escrow marked <em>Refunded</em> and returned to customer.</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="policy-item">
                        <button class="policy-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#ps4" aria-expanded="false">
                            <div class="policy-toggle-icon" style="background:#fff7ed;color:#ea580c;"><i class="fa-solid fa-gas-pump"></i></div>
                            Fueling & Fluids
                            <i class="fa-solid fa-chevron-down policy-toggle-chevron"></i>
                        </button>
                        <div id="ps4" class="collapse">
                            <div class="policy-body">
                                <ul>
                                    <li><strong>Driver+Vehicle:</strong> All fuel/oil costs covered by the owner — no extra charges mid-trip unless route is extended.</li>
                                    <li><strong>Self-Drive:</strong> Vehicle returned with a full tank. Partial refill attracts cost + 15% surcharge.</li>
                                    <li><strong>Engine Oil:</strong> Owner's sole responsibility; do not top-up without written authorization.</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="policy-item">
                        <button class="policy-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#ps5" aria-expanded="false">
                            <div class="policy-toggle-icon" style="background:#fdf4ff;color:#9333ea;"><i class="fa-solid fa-wrench"></i></div>
                            Maintenance & Breakdowns
                            <i class="fa-solid fa-chevron-down policy-toggle-chevron"></i>
                        </button>
                        <div id="ps5" class="collapse">
                            <div class="policy-body">
                                <ul>
                                    <li><strong>Owner's Duty:</strong> All vehicles must be mechanically sound with valid roadworthiness certificates.</li>
                                    <li><strong>Breakdown:</strong> Owner must arrange a replacement vehicle within <strong>2 hours</strong>.</li>
                                    <li><strong>No Replacement:</strong> Customer can cancel and receive a pro-rated refund for unused time.</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="policy-item">
                        <button class="policy-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#ps6" aria-expanded="false">
                            <div class="policy-toggle-icon" style="background:#fff1f2;color:#e11d48;"><i class="fa-solid fa-car-burst"></i></div>
                            Damages & Accidents
                            <i class="fa-solid fa-chevron-down policy-toggle-chevron"></i>
                        </button>
                        <div id="ps6" class="collapse">
                            <div class="policy-body">
                                <ul>
                                    <li><strong>Insurance:</strong> Commercial comprehensive cover applies. Police report required for any accident.</li>
                                    <li><strong>Customer Negligence:</strong> If DUI or reckless driving is proven, customer bears full repair cost.</li>
                                    <li><strong>Physical Damage:</strong> Assessed by an approved garage; invoice charged to the responsible party.</li>
                                    <li><strong>Deep Clean Penalty:</strong> 50,000 TZS for excessively dirty returns (spills, smoke, trash).</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                </div>
            </aside>
        </div><!-- /.disputes-body -->

    </main>
</div>

<!-- ── New Dispute Modal ── -->
<div class="modal fade dispute-modal" id="newDisputeModal" tabindex="-1" aria-labelledby="newDisputeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" id="disputeForm">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="action" value="create_dispute">

                <div class="modal-header">
                    <div class="modal-title" id="newDisputeModalLabel">
                        <i class="fa-solid fa-gavel"></i>
                        Open a Dispute
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <?php if (empty($eligibleBookings)): ?>
                        <div class="warning-note">
                            <i class="fa-solid fa-triangle-exclamation" style="flex-shrink:0;margin-top:1px;"></i>
                            <span>You have no eligible bookings to dispute. Only <strong>In-Progress</strong> or <strong>Completed</strong> bookings without existing disputes can be selected.</span>
                        </div>
                    <?php else: ?>
                        <div class="warning-note mb-4">
                            <i class="fa-solid fa-shield-halved" style="flex-shrink:0;margin-top:1px;"></i>
                            <span>Filing a dispute will <strong>freeze the escrow</strong> for this booking until the case is resolved. Our team will review within 24 hours.</span>
                        </div>

                        <div class="mb-4">
                            <label class="form-label-styled">Select Booking</label>
                            <select name="booking_id" id="disputeBooking" class="form-select form-select-styled" required>
                                <option value="">— Choose a booking —</option>
                                <?php foreach ($eligibleBookings as $b): ?>
                                    <option value="<?= $b['id'] ?>">
                                        <?= e($b['booking_ref']) ?> · <?= ucfirst(str_replace('_',' ',$b['status'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted mt-1 d-block" style="font-size:0.75rem;">
                                Only bookings without existing disputes are shown.
                            </small>
                        </div>

                        <div class="mb-4">
                            <label class="form-label-styled">Reason for Dispute</label>
                            <select name="reason" class="form-select form-select-styled" required>
                                <option value="">— Select a reason —</option>
                                <option value="Damaged/Poor condition vehicle">Damaged / Poor condition vehicle</option>
                                <option value="Vehicle not as described (Fake/Incorrect)">Vehicle not as described</option>
                                <option value="Driver did not show up">Driver did not show up</option>
                                <option value="Overcharged / Payment dispute">Overcharged / Payment dispute</option>
                                <option value="Refund disagreement">Refund disagreement</option>
                                <option value="Mechanical breakdown – no replacement provided">Mechanical breakdown – no replacement provided</option>
                                <option value="Fueling charge dispute">Fueling charge dispute</option>
                                <option value="Accident / Damage dispute">Accident / Damage dispute</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="mb-2">
                            <label class="form-label-styled">Detailed Description</label>
                            <textarea name="description" class="form-control form-control-styled" rows="4"
                                      placeholder="Describe what happened clearly. Include dates, times, and any evidence you have..."
                                      required></textarea>
                            <small class="text-muted mt-1 d-block" style="font-size:0.75rem;">
                                The more detail you provide, the faster our team can resolve your case.
                            </small>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="modal-footer justify-content-end gap-2">
                    <button type="button" class="btn-cancel-modal btn" data-bs-dismiss="modal">Cancel</button>
                    <?php if (!empty($eligibleBookings)): ?>
                        <button type="submit" class="btn-submit-dispute btn" id="submitDisputeBtn">
                            <i class="fa-solid fa-paper-plane me-2"></i>Submit Dispute
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Loading state on submit
document.getElementById('disputeForm')?.addEventListener('submit', function () {
    const btn = document.getElementById('submitDisputeBtn');
    if (btn) {
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Submitting...';
        btn.disabled = true;
    }
});

// Policy toggle chevron animation
document.querySelectorAll('.policy-toggle').forEach(btn => {
    btn.addEventListener('click', function () {
        const isExpanded = this.getAttribute('aria-expanded') === 'true';
        // Bootstrap collapse handles aria-expanded
    });
});
</script>
</body>
</html>
