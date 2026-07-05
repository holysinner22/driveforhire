<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/DriverController.php';

Auth::requireRole('driver');

$userId = Auth::id();
$db = db();
$driver = DriverController::getDriverByUserId($userId);

if (!$driver) {
    flash('Driver profile not found.', 'danger');
    redirect(APP_URL . '/auth/login.php');
}

$driverId = $driver['id'];

// Driver-specific calculations mapped to the Escrow Ledger
$stats = [
    'total_gross' => (float)$db->fetchColumn(
        "SELECT COALESCE(SUM(b.total_amount * 0.20), 0) 
         FROM bookings b 
         JOIN booking_services bs ON bs.booking_id = b.id 
         JOIN escrow_payments ep ON ep.booking_id = b.id 
         WHERE bs.driver_id = ? AND ep.status IN ('held', 'released')", 
        [$driverId]
    ),
    'held_escrow' => (float)$db->fetchColumn(
        "SELECT COALESCE(SUM(b.total_amount * 0.20), 0) 
         FROM bookings b 
         JOIN booking_services bs ON bs.booking_id = b.id 
         JOIN escrow_payments ep ON ep.booking_id = b.id 
         WHERE bs.driver_id = ? AND ep.status = 'held'", 
        [$driverId]
    ),
    'released_payout' => (float)$db->fetchColumn(
        "SELECT COALESCE(SUM(b.total_amount * 0.20), 0) 
         FROM bookings b 
         JOIN booking_services bs ON bs.booking_id = b.id 
         JOIN escrow_payments ep ON ep.booking_id = b.id 
         WHERE bs.driver_id = ? AND ep.status = 'released'", 
        [$driverId]
    ),
    'refunded_disputes' => (float)$db->fetchColumn(
        "SELECT COALESCE(SUM(b.total_amount * 0.20), 0) 
         FROM bookings b 
         JOIN booking_services bs ON bs.booking_id = b.id 
         JOIN escrow_payments ep ON ep.booking_id = b.id 
         WHERE bs.driver_id = ? AND ep.status = 'refunded'", 
        [$driverId]
    )
];

// Fetch all escrow entries assigned to this driver
$query = "SELECT ep.*, b.booking_ref, b.booking_type, b.travel_date, b.total_amount as booking_total,
                 (SELECT COUNT(*) FROM disputes d WHERE d.booking_id = b.id AND d.status != 'closed') as active_disputes
          FROM escrow_payments ep
          JOIN bookings b ON ep.booking_id = b.id
          JOIN booking_services bs ON bs.booking_id = b.id
          WHERE bs.driver_id = ?
          ORDER BY ep.created_at DESC";

$page = (int)(get('page', 1));
$perPage = 10;
$escrowRecords = $db->paginate($query, [$driverId], $page, $perPage);

$activePage = 'earnings';
$pageTitle  = 'My Earnings & Escrow Ledger — Driver';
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
        .earnings-card {
            border-radius: 16px;
            padding: 1.5rem;
            border: 0;
            transition: transform 0.2s, box-shadow 0.2s;
            background: #fff;
        }
        .earnings-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(149, 157, 165, 0.15);
        }
        .earnings-card .card-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }
        .bg-light-blue { background-color: rgba(26, 54, 93, 0.08); color: #1a365d; }
        .bg-light-yellow { background-color: rgba(212, 175, 55, 0.12); color: #d4af37; }
        .bg-light-green { background-color: rgba(16, 185, 129, 0.1); color: #10b981; }
        .bg-light-red { background-color: rgba(239, 68, 68, 0.08); color: #ef4444; }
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
                <h1 class="h5 mb-0 fw-bold">My Earnings & Escrow</h1>
                <small class="text-muted">Track your trip shares and payout releases</small>
            </div>
        </header>

        <div class="admin-content p-4">
            
            <!-- Driver Statistics Overview -->
            <div class="row g-3 mb-4">
                <!-- Driver Share (Total) -->
                <div class="col-sm-6 col-lg-3">
                    <div class="earnings-card shadow-sm">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="text-muted mb-0 small text-uppercase fw-bold">Gross Earnings (20%)</h6>
                            <div class="card-icon bg-light-blue"><i class="fa-solid fa-wallet"></i></div>
                        </div>
                        <h3 class="fw-bold mb-1 text-navy"><?= formatCurrency($stats['total_gross']) ?></h3>
                        <p class="mb-0 text-muted small"><span class="text-success"><i class="fa-solid fa-arrow-up-long me-1"></i>Trip Share</span> accumulated</p>
                    </div>
                </div>

                <!-- Held in Escrow -->
                <div class="col-sm-6 col-lg-3">
                    <div class="earnings-card shadow-sm">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="text-muted mb-0 small text-uppercase fw-bold">Held in Escrow</h6>
                            <div class="card-icon bg-light-yellow"><i class="fa-solid fa-lock"></i></div>
                        </div>
                        <h3 class="fw-bold mb-1" style="color: #b58900;"><?= formatCurrency($stats['held_escrow']) ?></h3>
                        <p class="mb-0 text-muted small">Pending safety verification</p>
                    </div>
                </div>

                <!-- Released Earnings -->
                <div class="col-sm-6 col-lg-3">
                    <div class="earnings-card shadow-sm">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="text-muted mb-0 small text-uppercase fw-bold">Released Payouts</h6>
                            <div class="card-icon bg-light-green"><i class="fa-solid fa-circle-check"></i></div>
                        </div>
                        <h3 class="fw-bold mb-1 text-success"><?= formatCurrency($stats['released_payout']) ?></h3>
                        <p class="mb-0 text-muted small">Paid out by operations team</p>
                    </div>
                </div>

                <!-- Refunded Disputes -->
                <div class="col-sm-6 col-lg-3">
                    <div class="earnings-card shadow-sm">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="text-muted mb-0 small text-uppercase fw-bold">Losses (Disputes)</h6>
                            <div class="card-icon bg-light-red"><i class="fa-solid fa-circle-exclamation"></i></div>
                        </div>
                        <h3 class="fw-bold mb-1 text-danger"><?= formatCurrency($stats['refunded_disputes']) ?></h3>
                        <p class="mb-0 text-muted small">Deducted due to refunds</p>
                    </div>
                </div>
            </div>

            <!-- Workflow Guide -->
            <div class="card shadow-sm border-0 mb-4 p-4 text-white" style="background: linear-gradient(135deg, #10b981, #047857); border-radius: 16px;">
                <h5 class="fw-bold mb-3 text-warning"><i class="fa-solid fa-circle-info me-2"></i>How Driver Payout Verification Works</h5>
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="d-flex align-items-start gap-3">
                            <div style="width: 28px; height: 28px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: bold; flex-shrink: 0;">1</div>
                            <div>
                                <h6 class="fw-bold mb-1">Ride Assignment & Payment</h6>
                                <p class="mb-0 text-white-50 small">Once customer payments are verified by Admin, your 20% driver share is registered in the escrow held ledger.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex align-items-start gap-3">
                            <div style="width: 28px; height: 28px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: bold; flex-shrink: 0;">2</div>
                            <div>
                                <h6 class="fw-bold mb-1">Trip Completion</h6>
                                <p class="mb-0 text-white-50 small">Upon successful completion of the assignment, the admin processes your payout release sequence (subject to zero customer disputes).</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex align-items-start gap-3">
                            <div style="width: 28px; height: 28px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: bold; flex-shrink: 0;">3</div>
                            <div>
                                <h6 class="fw-bold mb-1">Payout Releases</h6>
                                <p class="mb-0 text-white-50 small">Earnings are marked as <strong>Released</strong> and disbursed into your mobile wallet or bank details on file.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Transaction History Ledger -->
            <div class="card shadow-sm border-0" style="border-radius: 16px; overflow: hidden;">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold mb-0 text-navy"><i class="fa-solid fa-list-check me-2 text-success"></i>Escrow Ledger & Driver Share History</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Booking Ref</th>
                                    <th>Service Type</th>
                                    <th>Travel Date</th>
                                    <th>Total Booking Value</th>
                                    <th>Your Driver Share (20%)</th>
                                    <th>Escrow Status</th>
                                    <th>Release Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($escrowRecords['data'])): ?>
                                    <tr><td colspan="7" class="text-center py-5 text-muted">No completed or assigned escrow jobs yet.</td></tr>
                                <?php else: ?>
                                    <?php foreach($escrowRecords['data'] as $row): ?>
                                    <tr>
                                        <td class="fw-bold text-navy"><?= e($row['booking_ref']) ?></td>
                                        <td>
                                            <span class="badge bg-light text-navy text-capitalize border small">
                                                <?= str_replace('_', ' ', $row['booking_type']) ?>
                                            </span>
                                        </td>
                                        <td class="small"><?= date('M d, Y', strtotime($row['travel_date'])) ?></td>
                                        <td class="small"><?= formatCurrency((float)$row['booking_total']) ?></td>
                                        <td class="small fw-bold text-success"><?= formatCurrency((float)$row['booking_total'] * 0.20) ?></td>
                                        <td>
                                            <?php if($row['status'] === 'held'): ?>
                                                <?php if($row['active_disputes'] > 0): ?>
                                                    <span class="badge bg-danger p-2"><i class="fa-solid fa-snowflake me-1"></i>Frozen (Dispute)</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark p-2"><i class="fa-solid fa-lock me-1"></i>Held in Escrow</span>
                                                <?php endif; ?>
                                            <?php elseif($row['status'] === 'released'): ?>
                                                <span class="badge bg-success p-2"><i class="fa-solid fa-check me-1"></i>Released</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary p-2"><i class="fa-solid fa-arrow-rotate-left me-1"></i>Refunded</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small text-muted">
                                            <?= $row['released_at'] ? date('M d, Y H:i', strtotime($row['released_at'])) : '--' ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <?php if($escrowRecords['pages'] > 1): ?>
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php for($i=1; $i<=$escrowRecords['pages']; $i++): ?>
                    <li class="page-item <?= $i === $escrowRecords['current'] ? 'active' : '' ?>">
                        <a class="page-link shadow-none" href="?page=<?= $i ?>"><?= $i ?></a>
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
