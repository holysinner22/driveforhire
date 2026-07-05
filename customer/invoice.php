<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/BookingController.php';
require_once __DIR__ . '/../core/PDF.php';

Auth::requireLogin();

$bookingId = (int)get('id', 0);
$booking   = BookingController::getById($bookingId);

if (!$booking) {
    flash('Booking not found.', 'danger');
    redirect(Auth::getDashboard());
}

// Access check: customer can only view their own; admin/driver checks:
if (Auth::isCustomer() && $booking['customer_id'] !== Auth::id()) {
    flash('Access denied.', 'danger');
    redirect(APP_URL . '/customer/bookings.php');
} elseif (Auth::isDriver()) {
    // Drivers can view details of their assigned booking, let's verify
    $isAssigned = db()->fetchOne("SELECT id FROM booking_services WHERE booking_id=? AND driver_id=?", [$bookingId, Auth::id()]);
    if (!$isAssigned) {
        flash('Access denied.', 'danger');
        redirect(APP_URL . '/driver/dashboard.php');
    }
}

// Fetch invoice details
$invoice = db()->fetchOne("SELECT * FROM invoices WHERE booking_id=?", [$bookingId]);
if (!$invoice) {
    // Generate invoice if not exists
    $invoice = BookingController::generateInvoice($bookingId);
    if (!$invoice) {
        flash('Invoice could not be generated.', 'danger');
        redirect(Auth::getDashboard());
    }
}

// Fetch customer details
$customer = db()->fetchOne(
    "SELECT u.email, up.full_name, up.phone, up.organization, up.address 
     FROM users u 
     LEFT JOIN user_profiles up ON up.user_id = u.id 
     WHERE u.id = ?",
    [$booking['customer_id']]
);

// Fetch payment details if available
$payment = [];
if (!empty($invoice['payment_id'])) {
    $payment = db()->fetchOne("SELECT * FROM payments WHERE id=?", [$invoice['payment_id']]) ?: [];
}

// Handle Print/Download request
$action = get('action', '');
if ($action === 'download' || $action === 'pdf') {
    // Generate and stream invoice
    $path = PDF::generateInvoice($invoice, $booking, $customer, $payment);
    PDF::output($path);
    exit;
}

$pageTitle = "Invoice {$invoice['invoice_no']} — DriveForHire";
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
        .invoice-box {
            max-width: 800px;
            margin: 20px auto;
            padding: 30px;
            border: 1px solid #eee;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
            background: #fff;
            border-radius: 8px;
        }
        .invoice-header {
            background: #1a365d;
            color: #d4af37;
            padding: 20px;
            border-radius: 6px 6px 0 0;
            margin: -30px -30px 30px -30px;
        }
        .invoice-header h2 {
            color: #d4af37;
        }
        @media print {
            body * {
                visibility: hidden;
            }
            .invoice-box, .invoice-box * {
                visibility: visible;
            }
            .invoice-box {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                border: none;
                box-shadow: none;
                padding: 0;
                margin: 0;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body class="admin-body">
<div class="admin-wrapper">
    <?php 
    if (Auth::isAdmin()) {
        require_once __DIR__ . '/../includes/admin-sidebar.php';
    } elseif (Auth::isDriver()) {
        require_once __DIR__ . '/../includes/driver-sidebar.php';
    } else {
        require_once __DIR__ . '/../includes/customer-sidebar.php';
    }
    ?>
    <div class="admin-main">
        <header class="admin-topbar no-print">
            <button class="btn btn-link text-dark p-0 me-3 d-lg-none" onclick="document.getElementById('customerSidebar').classList.toggle('open');document.getElementById('custSidebarOverlay').classList.toggle('active');">
                <i class="fa-solid fa-bars fa-lg"></i>
            </button>
            <div class="topbar-title">
                <h1 class="h5 mb-0 fw-bold">Invoice Details</h1>
                <small class="text-muted">No: <?= e($invoice['invoice_no']) ?></small>
            </div>
            <div class="ms-auto d-flex gap-2">
                <a href="<?= Auth::getDashboard() ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="fa-solid fa-arrow-left me-1"></i>Dashboard
                </a>
                <button onclick="window.print()" class="btn btn-sm btn-outline-primary">
                    <i class="fa-solid fa-print me-1"></i>Print
                </button>
                <a href="?id=<?= $bookingId ?>&action=download" class="btn btn-sm btn-warning text-dark fw-bold">
                    <i class="fa-solid fa-download me-1"></i>Download PDF
                </a>
            </div>
        </header>

        <div class="admin-content">
            <?= renderFlash() ?>

            <div class="invoice-box">
                <div class="invoice-header d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-1 fw-bold">DriveForHire</h2>
                        <small class="text-white-50">Executive Transport Management System</small>
                    </div>
                    <div class="text-end text-white">
                        <h4 class="mb-0 fw-bold">INVOICE</h4>
                        <span class="small text-white-50"><?= e($invoice['invoice_no']) ?></span>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-sm-6">
                        <h6 class="fw-bold text-navy">FROM:</h6>
                        <div class="small text-muted">
                            <strong>DriveForHire Ltd</strong><br>
                            Plot 42, Masaki<br>
                            Dar es Salaam, Tanzania<br>
                            Email: support@driveforhire.co.tz<br>
                            Phone: +255 700 000 000
                        </div>
                    </div>
                    <div class="col-sm-6 text-sm-end">
                        <h6 class="fw-bold text-navy">BILL TO:</h6>
                        <div class="small text-muted">
                            <strong><?= e($customer['full_name'] ?? 'Client') ?></strong><br>
                            <?= !empty($customer['organization']) ? e($customer['organization']) . '<br>' : '' ?>
                            <?= !empty($customer['address']) ? e($customer['address']) . '<br>' : '' ?>
                            Email: <?= e($customer['email']) ?><br>
                            Phone: <?= e($customer['phone']) ?>
                        </div>
                    </div>
                </div>

                <div class="row mb-4 bg-light p-3 rounded">
                    <div class="col-sm-4">
                        <div class="small text-muted">Issue Date</div>
                        <div class="fw-semibold"><?= formatDate($invoice['issue_date']) ?></div>
                    </div>
                    <div class="col-sm-4">
                        <div class="small text-muted">Due Date</div>
                        <div class="fw-semibold"><?= formatDate($invoice['due_date']) ?></div>
                    </div>
                    <div class="col-sm-4 text-sm-end">
                        <div class="small text-muted">Invoice Status</div>
                        <div class="fw-bold text-uppercase"><?= e($invoice['status']) ?></div>
                    </div>
                </div>

                <div class="table-responsive mb-4">
                    <table class="table table-bordered">
                        <thead class="table-dark" style="background-color: #1a365d;">
                            <tr>
                                <th>Description</th>
                                <th class="text-center">Travel Date</th>
                                <th class="text-center">Duration</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <strong><?= match($booking['booking_type']) {
                                        'driver_only'    => 'Driver Only Service',
                                        'vehicle_only'   => 'Vehicle Only Service',
                                        'driver_vehicle' => 'Driver + Vehicle Service',
                                        default          => $booking['booking_type']
                                    } ?></strong><br>
                                    <?php if ($booking['booking_type'] === 'driver_vehicle'): ?>
                                    <small class="text-muted">Route: <?= e($booking['pickup_location']) ?> → <?= e($booking['destination']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center"><?= formatDate($booking['travel_date']) ?></td>
                                <td class="text-center"><?= e($booking['duration_hours']) ?> <?= ($booking['duration_type'] ?? 'hours') === 'days' ? 'days' : 'hrs' ?></td>
                                <td class="text-end"><?= formatCurrency((float)$invoice['subtotal']) ?></td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-end fw-semibold">Subtotal:</td>
                                <td class="text-end"><?= formatCurrency((float)$invoice['subtotal']) ?></td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-end fw-semibold">VAT (18%):</td>
                                <td class="text-end"><?= formatCurrency((float)$invoice['tax']) ?></td>
                            </tr>
                            <tr class="table-warning">
                                <td colspan="3" class="text-end fw-bold text-navy">TOTAL:</td>
                                <td class="text-end fw-bold text-navy"><?= formatCurrency((float)$invoice['total_amount']) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="p-3 border rounded mb-0 bg-light text-muted small">
                    <h6 class="fw-bold text-navy mb-2">Payment Instructions:</h6>
                    Please transfer the total amount due to one of our corporate bank accounts:<br>
                    <strong>CRDB Bank:</strong> 0150-3882-99100 | <strong>NMB Bank:</strong> 2201-9988-33451<br>
                    Please use the Invoice Number <strong><?= e($invoice['invoice_no']) ?></strong> as the payment description/reference.
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
