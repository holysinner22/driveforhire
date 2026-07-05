<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/BookingController.php';

Auth::requireRole('customer');

$userId    = Auth::id();
$bookingId = (int)get('id', 0);
$booking   = BookingController::getById($bookingId);

if (!$booking || $booking['customer_id'] !== $userId) {
    flash('Booking not found.', 'danger');
    redirect(APP_URL . '/customer/bookings.php');
}

// Check details for type specific
$typeDetails = [];
if ($booking['booking_type'] === 'driver_only') {
    $typeDetails = db()->fetchOne("SELECT * FROM booking_driver_only_details WHERE booking_id=?", [$bookingId]) ?: [];
} elseif ($booking['booking_type'] === 'vehicle_only') {
    $typeDetails = db()->fetchOne("SELECT * FROM booking_vehicle_only_details WHERE booking_id=?", [$bookingId]) ?: [];
} elseif ($booking['booking_type'] === 'driver_vehicle') {
    $typeDetails = db()->fetchOne("SELECT * FROM booking_driver_vehicle_details WHERE booking_id=?", [$bookingId]) ?: [];
}

// Generate invoice if not exists and status is confirmed or completed or awaiting payment
if (in_array($booking['status'], ['awaiting_payment', 'payment_verification', 'confirmed', 'assigned', 'in_progress', 'completed']) && empty($booking['invoice_no'])) {
    $inv = BookingController::generateInvoice($bookingId);
    if ($inv) {
        $booking = BookingController::getById($bookingId); // refresh
    }
}

$activePage = 'bookings';
$pageTitle  = "Booking {$booking['booking_ref']} — DriveForHire";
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
    <link href="<?= APP_URL ?>/assets/css/booking.css" rel="stylesheet">
    <style>
        .timeline {
            position: relative;
            padding-left: 30px;
            list-style: none;
        }
        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #e2e8f0;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 25px;
        }
        .timeline-marker {
            position: absolute;
            left: -24px;
            top: 4px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #cbd5e1;
            border: 2px solid #fff;
            box-shadow: 0 0 0 4px #f1f5f9;
        }
        .timeline-item.active .timeline-marker {
            background: #0ea5e9;
            box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.2);
        }
        .timeline-item.completed .timeline-marker {
            background: #10b981;
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.2);
        }
        .timeline-content {
            padding-left: 10px;
        }
        .detail-card {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            background: #fff;
            padding: 20px;
            margin-bottom: 20px;
        }
        .detail-label {
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 600;
            color: #64748b;
        }
        .detail-value {
            font-size: 14px;
            font-weight: 500;
            color: #1e293b;
        }
    </style>
</head>
<body class="admin-body">
<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/customer-sidebar.php'; ?>
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="btn btn-link text-dark p-0 me-3 d-lg-none" onclick="document.getElementById('customerSidebar').classList.toggle('open');document.getElementById('custSidebarOverlay').classList.toggle('active');">
                <i class="fa-solid fa-bars fa-lg"></i>
            </button>
            <div class="topbar-title">
                <h1 class="h5 mb-0 fw-bold">Booking Details</h1>
                <small class="text-muted">Ref: <?= e($booking['booking_ref']) ?></small>
            </div>
            <div class="ms-auto d-flex gap-2">
                <a href="<?= APP_URL ?>/customer/bookings.php" class="btn btn-sm btn-outline-secondary">
                    <i class="fa-solid fa-arrow-left me-1"></i>Back
                </a>
            </div>
        </header>

        <div class="admin-content">
            <?= renderFlash() ?>

            <div class="row g-4">
                <!-- Main details -->
                <div class="col-lg-8">
                    <!-- Status Header -->
                    <div class="detail-card border-start border-4 border-<?= $booking['status'] === 'cancelled' ? 'danger' : ($booking['status'] === 'completed' ? 'success' : 'primary') ?>">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <span class="text-muted small">Status</span>
                                <div class="d-flex align-items-center gap-2 mt-1">
                                    <h4 class="mb-0 fw-bold"><?= strtoupper(str_replace('_', ' ', $booking['status'])) ?></h4>
                                    <?= bookingStatusBadge($booking['status']) ?>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <?php 
                                $showPayFinal = false;
                                if ($booking['booking_type'] === 'vehicle_only' && in_array($booking['status'], ['confirmed', 'assigned', 'in_progress'])) {
                                    $paymentCount = (int)db()->fetchColumn("SELECT COUNT(*) FROM payments WHERE booking_id = ? AND payment_status != 'rejected'", [$booking['id']]);
                                    if ($paymentCount < 2) {
                                        $showPayFinal = true;
                                    }
                                }
                                ?>
                                <?php if ($booking['status'] === 'awaiting_payment'): ?>
                                <a href="<?= APP_URL ?>/customer/payment.php?id=<?= $booking['id'] ?>" class="btn btn-warning text-dark fw-bold">
                                    <i class="fa-solid fa-credit-card me-1"></i>Proceed to Payment
                                </a>
                                <?php elseif ($showPayFinal): ?>
                                <a href="<?= APP_URL ?>/customer/payment.php?id=<?= $booking['id'] ?>&type=final" class="btn btn-warning text-dark fw-bold">
                                    <i class="fa-solid fa-credit-card me-1"></i>Pay Remaining 50%
                                </a>
                                <?php endif; ?>
                                <?php if ($booking['invoice_no']): ?>
                                <a href="<?= APP_URL ?>/customer/invoice.php?id=<?= $booking['id'] ?>" class="btn btn-outline-primary">
                                    <i class="fa-solid fa-file-invoice me-1"></i>View Invoice
                                </a>
                                <?php endif; ?>
                                <?php if (in_array($booking['status'], ['pending','awaiting_payment','payment_verification'])): ?>
                                <button class="btn btn-outline-danger" onclick="cancelBooking(<?= $booking['id'] ?>, '<?= e($booking['booking_ref']) ?>')">
                                    <i class="fa-solid fa-ban me-1"></i>Cancel Booking
                                </button>
                                <?php endif; ?>
                                <?php if ($booking['status'] === 'completed'): ?>
                                <a href="<?= APP_URL ?>/customer/ratings.php?booking=<?= $booking['id'] ?>" class="btn btn-outline-warning text-dark">
                                    <i class="fa-solid fa-star me-1"></i>Rate Trip
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Travel Itinerary -->
                    <div class="detail-card">
                        <h5 class="fw-bold mb-4"><i class="fa-solid fa-route text-primary me-2"></i>Itinerary & Schedule</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="detail-label">Service Type</div>
                                <div class="detail-value"><?= bookingTypeLabel($booking['booking_type']) ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="detail-label">Travel Date & Time</div>
                                <div class="detail-value"><?= formatDate($booking['travel_date']) ?> at <?= substr($booking['travel_time'], 0, 5) ?></div>
                            </div>
                            <?php if ($booking['booking_type'] === 'driver_vehicle'): ?>
                            <div class="col-md-6">
                                <div class="detail-label">Pickup Location</div>
                                <div class="detail-value"><i class="fa-solid fa-location-dot text-danger me-1"></i><?= e($booking['pickup_location']) ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="detail-label">Destination</div>
                                <div class="detail-value"><i class="fa-solid fa-flag text-success me-1"></i><?= e($booking['destination']) ?></div>
                            </div>
                            <?php endif; ?>
                            <div class="col-md-4">
                                <div class="detail-label">Duration</div>
                                <div class="detail-value"><?= e($booking['duration_hours']) ?> <?= ($booking['duration_type'] ?? 'hours') === 'days' ? 'Days' : 'Hours' ?></div>
                            </div>
                            <div class="col-md-4">
                                <div class="detail-label">Passengers</div>
                                <div class="detail-value"><?= e($booking['passenger_count']) ?> Person(s)</div>
                            </div>
                            <div class="col-md-4">
                                <div class="detail-label">Total Amount</div>
                                <div class="detail-value fw-bold text-navy"><?= formatCurrency((float)$booking['total_amount']) ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Type Specific Details -->
                    <?php if ($booking['booking_type'] === 'driver_only'): ?>
                    <div class="detail-card">
                        <h5 class="fw-bold mb-3"><i class="fa-solid fa-user-tie text-primary me-2"></i>Driver Only Details</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="detail-label">Your Vehicle Type</div>
                                <div class="detail-value"><?= e($typeDetails['vehicle_type_owned'] ?? 'N/A') ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="detail-label">Language Preference</div>
                                <div class="detail-value"><?= e($typeDetails['preferred_language'] ?? 'English/Swahili') ?></div>
                            </div>
                        </div>
                    </div>
                    <?php elseif ($booking['booking_type'] === 'vehicle_only'): ?>
                    <div class="detail-card">
                        <h5 class="fw-bold mb-3"><i class="fa-solid fa-car text-primary me-2"></i>Vehicle Only Details</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="detail-label">Vehicle Category</div>
                                <div class="detail-value"><?= e(ucfirst($typeDetails['vehicle_category'] ?? 'SUV/Sedan')) ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="detail-label">Dropoff Location</div>
                                <div class="detail-value"><?= e($typeDetails['dropoff_location'] ?? $booking['destination']) ?></div>
                            </div>
                            <?php if (!empty($typeDetails['special_requirements'])): ?>
                            <div class="col-12">
                                <div class="detail-label">Special Requirements</div>
                                <div class="detail-value"><?= nl2br(e($typeDetails['special_requirements'])) ?></div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php elseif ($booking['booking_type'] === 'driver_vehicle'): ?>
                    <div class="detail-card">
                        <h5 class="fw-bold mb-3"><i class="fa-solid fa-car-side text-primary me-2"></i>Driver + Vehicle Details</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="detail-label">Vehicle Category</div>
                                <div class="detail-value"><?= e(ucfirst($typeDetails['vehicle_category'] ?? 'SUV/Sedan')) ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="detail-label">Special Occasion</div>
                                <div class="detail-value"><?= e(ucfirst($typeDetails['special_occasion'] ?? 'None')) ?></div>
                            </div>
                            <?php if (!empty($typeDetails['additional_notes'])): ?>
                            <div class="col-12">
                                <div class="detail-label">Additional Notes</div>
                                <div class="detail-value"><?= nl2br(e($typeDetails['additional_notes'])) ?></div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Assigned Resources (Driver & Vehicle) -->
                    <?php if ($booking['driver_id'] || $booking['vehicle_id']): ?>
                    <div class="detail-card">
                        <h5 class="fw-bold mb-4"><i class="fa-solid fa-circle-info text-primary me-2"></i>Assigned Resources</h5>
                        <div class="row g-4">
                            <?php if ($booking['driver_id']): ?>
                            <div class="col-md-6 border-end">
                                <h6 class="fw-bold text-muted mb-3"><i class="fa-solid fa-user-tie me-2 text-warning"></i>Assigned Driver</h6>
                                <div class="d-flex align-items-center gap-3">
                                    <div style="width: 50px; height: 50px; background: #e2e8f0; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                                        <i class="fa-solid fa-user"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold"><?= e($booking['driver_name']) ?></div>
                                        <div class="text-muted small"><i class="fa-solid fa-phone me-1"></i><?= e($booking['driver_phone']) ?></div>
                                        <div class="text-warning small mt-1">
                                            <?= renderStars($booking['driver_rating'] ?: 5, 12) ?>
                                            <span class="text-muted ms-1">(<?= e($booking['driver_rating'] ?: '5.0') ?>)</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php if ($booking['vehicle_id']): ?>
                            <div class="col-md-6">
                                <h6 class="fw-bold text-muted mb-3"><i class="fa-solid fa-car me-2 text-warning"></i>Assigned Vehicle</h6>
                                <div class="d-flex align-items-center gap-3">
                                    <div style="width: 50px; height: 50px; background: #e2e8f0; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                                        <i class="fa-solid fa-car"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold"><?= e($booking['make']) ?> <?= e($booking['model']) ?></div>
                                        <div class="text-muted small">Plate: <span class="badge bg-secondary text-white"><?= e($booking['registration_no']) ?></span></div>
                                        <div class="text-muted small">Color: <?= e($booking['color']) ?></div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($booking['special_instructions'])): ?>
                    <div class="detail-card">
                        <div class="detail-label">Special Instructions / Customer Notes</div>
                        <div class="detail-value mt-1"><?= nl2br(e($booking['special_instructions'])) ?></div>
                    </div>
                    <?php endif; ?>

                    <?php if ($booking['status'] === 'cancelled'): ?>
                    <div class="detail-card border-start border-4 border-danger bg-danger-subtle">
                        <div class="detail-label text-danger">Cancellation Information</div>
                        <div class="detail-value mt-1 text-danger fw-bold">Reason: <?= e($booking['cancellation_reason'] ?: 'Cancelled by client') ?></div>
                        <div class="small text-muted mt-1">Cancelled on: <?= formatDate($booking['cancelled_at'] ?? $booking['updated_at']) ?></div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Sidebar timeline / payment -->
                <div class="col-lg-4">
                    <!-- Booking timeline -->
                    <div class="detail-card">
                        <h5 class="fw-bold mb-4"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Booking Timeline</h5>
                        <ul class="timeline mb-0">
                            <!-- Submitted -->
                            <li class="timeline-item completed">
                                <span class="timeline-marker"></span>
                                <div class="timeline-content">
                                    <div class="fw-bold small">Booking Submitted</div>
                                    <small class="text-muted d-block"><?= formatDate($booking['created_at']) ?></small>
                                </div>
                            </li>

                            <!-- Paid -->
                            <?php 
                            $payStatus = $booking['payment_status'] ?? 'pending';
                            $payClass = ($payStatus === 'verified') ? 'completed' : (($payStatus === 'uploaded') ? 'active' : '');
                            ?>
                            <li class="timeline-item <?= $payClass ?>">
                                <span class="timeline-marker"></span>
                                <div class="timeline-content">
                                    <div class="fw-bold small">Payment Status</div>
                                    <small class="text-muted d-block"><?= paymentStatusBadge($payStatus) ?></small>
                                </div>
                            </li>

                            <!-- Assigned -->
                            <?php 
                            $assignClass = $booking['assigned_at'] ? 'completed' : (in_array($booking['status'], ['confirmed','awaiting_payment']) ? '' : '');
                            ?>
                            <li class="timeline-item <?= $assignClass ?>">
                                <span class="timeline-marker"></span>
                                <div class="timeline-content">
                                    <div class="fw-bold small">Resource Assignment</div>
                                    <?php if ($booking['assigned_at']): ?>
                                    <small class="text-muted d-block">Assigned on: <?= formatDate($booking['assigned_at']) ?></small>
                                    <?php else: ?>
                                    <small class="text-muted d-block">Pending Confirmation/Assignment</small>
                                    <?php endif; ?>
                                </div>
                            </li>

                            <!-- Active -->
                            <?php 
                            $activeClass = $booking['started_at'] ? 'completed' : ($booking['status'] === 'assigned' ? 'active' : '');
                            ?>
                            <li class="timeline-item <?= $activeClass ?>">
                                <span class="timeline-marker"></span>
                                <div class="timeline-content">
                                    <div class="fw-bold small">Trip Started</div>
                                    <?php if ($booking['started_at']): ?>
                                    <small class="text-muted d-block">Started: <?= date('h:i A', strtotime($booking['started_at'])) ?></small>
                                    <?php else: ?>
                                    <small class="text-muted d-block">Awaiting departure</small>
                                    <?php endif; ?>
                                </div>
                            </li>

                            <!-- Completed -->
                            <?php 
                            $completeClass = ($booking['status'] === 'completed') ? 'completed' : '';
                            ?>
                            <li class="timeline-item <?= $completeClass ?>">
                                <span class="timeline-marker"></span>
                                <div class="timeline-content">
                                    <div class="fw-bold small">Trip Completed</div>
                                    <?php if ($booking['completed_at']): ?>
                                    <small class="text-muted d-block">Ended: <?= date('M d, h:i A', strtotime($booking['completed_at'])) ?></small>
                                    <?php else: ?>
                                    <small class="text-muted d-block">Pending completion</small>
                                    <?php endif; ?>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <!-- Payment summary -->
                    <div class="detail-card">
                        <h5 class="fw-bold mb-3"><i class="fa-solid fa-credit-card text-primary me-2"></i>Payment Summary</h5>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Total Bill</span>
                            <span class="fw-semibold"><?= formatCurrency((float)$booking['total_amount']) ?></span>
                        </div>
                        <?php if ($booking['booking_type'] === 'vehicle_only'): ?>
                        <?php 
                        $payments = db()->fetchAll("SELECT amount, payment_status FROM payments WHERE booking_id=?", [$booking['id']]);
                        $depositPaid = false;
                        $finalPaid = false;
                        foreach ($payments as $p) {
                            if ($p['payment_status'] === 'verified') {
                                if (!$depositPaid) $depositPaid = true;
                                else $finalPaid = true;
                            }
                        }
                        ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Deposit Paid (50%)</span>
                            <span class="fw-semibold"><?= $depositPaid ? '<span class="text-success"><i class="fa-solid fa-check"></i> Verified</span>' : '<span class="text-muted">Not Paid</span>' ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Final Paid (50%)</span>
                            <span class="fw-semibold"><?= $finalPaid ? '<span class="text-success"><i class="fa-solid fa-check"></i> Verified</span>' : '<span class="text-muted">Not Paid</span>' ?></span>
                        </div>
                        <?php else: ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Method</span>
                            <span class="fw-semibold text-uppercase"><?= e($booking['payment_method'] ?? 'None Selected') ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Payment Status</span>
                            <span><?= paymentStatusBadge($booking['payment_status'] ?? 'pending') ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Cancel Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content animate-in">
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
