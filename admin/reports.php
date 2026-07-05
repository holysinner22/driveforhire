<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AdminController.php';

Auth::requireRole('admin');

$reportType = Security::clean(get('report_type', 'revenue'));
$dateFrom   = Security::clean(get('date_from', date('Y-m-01')));
$dateTo     = Security::clean(get('date_to', date('Y-m-d')));

$revenueData = [];
$driverData  = [];

if ($reportType === 'revenue') {
    $revenueData = AdminController::getRevenueReport($dateFrom, $dateTo);
} else {
    $driverData = AdminController::getDriverPerformance();
}

$activePage = 'reports';
$pageTitle  = 'System Reports — Admin';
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
        @media print {
            body * {
                visibility: hidden;
            }
            #printArea, #printArea * {
                visibility: visible;
            }
            #printArea {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body class="admin-body">
<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <div class="admin-main">
        <?php require_once __DIR__ . '/../includes/admin-header.php'; ?>

        <div class="admin-content">
            <?= renderFlash() ?>

            <!-- Report Config Bar -->
            <div class="p-4 rounded-xl border bg-white shadow-sm mb-4 no-print">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Report Type</label>
                        <select name="report_type" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="revenue" <?= $reportType === 'revenue' ? 'selected' : '' ?>>💰 Financial Revenue</option>
                            <option value="driver" <?= $reportType === 'driver' ? 'selected' : '' ?>>🚗 Driver Performance</option>
                        </select>
                    </div>
                    <?php if ($reportType === 'revenue'): ?>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Date From</label>
                        <input type="date" name="date_from" class="form-control form-control-sm" value="<?= e($dateFrom) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Date To</label>
                        <input type="date" name="date_to" class="form-control form-control-sm" value="<?= e($dateTo) ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-navy btn-sm w-100 text-white" style="background:#1a365d;">Generate</button>
                    </div>
                    <?php else: ?>
                    <div class="col-md-7"></div>
                    <?php endif; ?>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-outline-secondary btn-sm w-100" onclick="window.print()">
                            <i class="fa-solid fa-print"></i>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Report Output Area -->
            <div id="printArea">
                <?php if ($reportType === 'revenue'): ?>
                <!-- Financial Revenue Report -->
                <div class="p-4 rounded-xl border bg-white shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                        <div>
                            <h4 class="fw-bold text-navy mb-1">Financial Revenue Report</h4>
                            <small class="text-muted">Period: <?= formatDate($dateFrom) ?> to <?= formatDate($dateTo) ?></small>
                        </div>
                        <div class="text-end">
                            <span class="small text-muted d-block">Report Generated</span>
                            <span class="small fw-semibold"><?= date('M d, Y h:i A') ?></span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle">
                            <thead class="table-dark" style="background:#1a365d;">
                                <tr>
                                    <th>Date</th>
                                    <th class="text-center">Transaction Count</th>
                                    <th class="text-end">Verified Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $totalRev = 0;
                                $totalTx  = 0;
                                if ($revenueData):
                                    foreach ($revenueData as $row):
                                        $totalRev += (float)$row['revenue'];
                                        $totalTx  += (int)$row['transactions'];
                                ?>
                                <tr>
                                    <td><?= formatDate($row['date']) ?></td>
                                    <td class="text-center"><?= e($row['transactions']) ?></td>
                                    <td class="text-end fw-semibold text-success"><?= formatCurrency((float)$row['revenue']) ?></td>
                                </tr>
                                <?php 
                                    endforeach;
                                else:
                                ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">No verified transactions found in this period.</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td>Total:</td>
                                    <td class="text-center"><?= $totalTx ?></td>
                                    <td class="text-end text-navy"><?= formatCurrency($totalRev) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <?php else: ?>
                <!-- Driver Performance Report -->
                <div class="p-4 rounded-xl border bg-white shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                        <div>
                            <h4 class="fw-bold text-navy mb-1">Driver Performance Report</h4>
                            <small class="text-muted">Comprehensive indicators for approved drivers</small>
                        </div>
                        <div class="text-end">
                            <span class="small text-muted d-block">Report Generated</span>
                            <span class="small fw-semibold"><?= date('M d, Y h:i A') ?></span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle">
                            <thead class="table-dark" style="background:#1a365d;">
                                <tr>
                                    <th>Driver Name</th>
                                    <th class="text-center">Availability Status</th>
                                    <th class="text-center">Trips This Month</th>
                                    <th class="text-center">Total Completed Trips</th>
                                    <th class="text-center">Average Rating Score</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($driverData): ?>
                                <?php foreach ($driverData as $d): ?>
                                <tr>
                                    <td><span class="fw-bold text-navy"><?= e($d['full_name']) ?></span></td>
                                    <td class="text-center">
                                        <span class="badge bg-<?= $d['is_available'] === 'available' ? 'success' : ($d['is_available'] === 'busy' ? 'danger' : 'secondary') ?>">
                                            <?= strtoupper(e($d['is_available'] ?: 'OFFLINE')) ?>
                                        </span>
                                    </td>
                                    <td class="text-center fw-semibold"><?= e($d['bookings_this_month']) ?></td>
                                    <td class="text-center"><?= e($d['total_trips']) ?></td>
                                    <td class="text-center text-warning fw-semibold">
                                        <i class="fa-solid fa-star me-1"></i><?= number_format($d['avg_rating'] ?: ($d['rating'] ?: 5.0), 2) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No active drivers found.</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
