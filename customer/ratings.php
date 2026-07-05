<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/BookingController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

Auth::requireRole('customer');

$userId    = Auth::id();
$bookingId = (int)get('booking', 0);
$booking   = BookingController::getById($bookingId);

if (!$booking || $booking['customer_id'] !== $userId || $booking['status'] !== 'completed') {
    flash('Invalid booking for rating. Only completed trips can be rated.', 'danger');
    redirect(APP_URL . '/customer/bookings.php');
}

// Check if rating already exists
$existing = db()->fetchOne("SELECT * FROM ratings WHERE booking_id=?", [$bookingId]);
$isEdit = false;
if ($existing) {
    $isEdit = true;
    if (strtotime($existing['created_at']) < strtotime('-7 days')) {
        flash('Rating can no longer be edited (7-day limit passed).', 'info');
        redirect(APP_URL . '/customer/bookings.php');
    }
}

$error = '';
$success = false;

if (isPost()) {
    $result = CustomerController::submitRating($bookingId, $userId);
    if ($result['success']) {
        flash('Thank you! Your rating has been submitted.', 'success');
        redirect(APP_URL . '/customer/bookings.php');
    } else {
        $error = implode(' ', $result['errors']);
    }
}

$activePage = 'bookings';
$pageTitle  = "Rate Trip {$booking['booking_ref']} — DriveForHire";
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
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
    <style>
        .star-rating {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            gap: 5px;
        }
        .star-rating input {
            display: none;
        }
        .star-rating label {
            font-size: 24px;
            color: #cbd5e1;
            cursor: pointer;
            transition: color 0.15s ease-in-out;
        }
        .star-rating input:checked ~ label,
        .star-rating label:hover,
        .star-rating label:hover ~ label {
            color: #fbbf24;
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
                <h1 class="h5 mb-0 fw-bold">Rate Trip</h1>
                <small class="text-muted">Booking Ref: <?= e($booking['booking_ref']) ?></small>
            </div>
            <div class="ms-auto">
                <a href="<?= APP_URL ?>/customer/bookings.php" class="btn btn-sm btn-outline-secondary">Cancel</a>
            </div>
        </header>

        <div class="admin-content">
            <?= renderFlash() ?>

            <div class="row g-4 justify-content-center">
                <div class="col-lg-8">
                    <div class="p-4 rounded-xl border bg-white shadow-sm">
                        <h5 class="fw-bold mb-4 text-navy"><i class="fa-solid fa-star text-warning me-2"></i>Trip Feedback Form</h5>
                        
                        <?php if ($error): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                            
                            <!-- Driver Rating (if assigned) -->
                            <?php if ($booking['driver_id']): ?>
                            <div class="mb-4 pb-3 border-bottom">
                                <h6 class="fw-bold text-navy mb-2"><i class="fa-solid fa-user-tie text-muted me-2"></i>Rate Driver: <?= e($booking['driver_name']) ?></h6>
                                <p class="text-muted small">How would you rate the driver's professionalism and driving skills?</p>
                                <div class="star-rating">
                                    <?php for($i=5; $i>=1; $i--): ?>
                                    <input type="radio" name="driver_rating" id="d_star<?= $i ?>" value="<?= $i ?>" <?= ($existing && $existing['driver_rating'] == $i) ? 'checked' : '' ?>>
                                    <label for="d_star<?= $i ?>"><i class="fa-solid fa-star"></i></label>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Vehicle Ratings (if assigned) -->
                            <?php if ($booking['vehicle_id']): ?>
                            <div class="mb-4 pb-3 border-bottom">
                                <h6 class="fw-bold text-navy mb-3"><i class="fa-solid fa-car text-muted me-2"></i>Rate Vehicle: <?= e($booking['make']) ?> <?= e($booking['model']) ?> (<?= e($booking['registration_no']) ?>)</h6>
                                
                                <div class="mb-3">
                                    <span class="small fw-semibold d-block mb-1">Cleanliness</span>
                                    <div class="star-rating">
                                        <?php for($i=5; $i>=1; $i--): ?>
                                        <input type="radio" name="vehicle_cleanliness" id="vc_star<?= $i ?>" value="<?= $i ?>" <?= ($existing && $existing['vehicle_rating_cleanliness'] == $i) ? 'checked' : '' ?>>
                                        <label for="vc_star<?= $i ?>"><i class="fa-solid fa-star"></i></label>
                                        <?php endfor; ?>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <span class="small fw-semibold d-block mb-1">Comfort & Features</span>
                                    <div class="star-rating">
                                        <?php for($i=5; $i>=1; $i--): ?>
                                        <input type="radio" name="vehicle_comfort" id="vcom_star<?= $i ?>" value="<?= $i ?>" <?= ($existing && $existing['vehicle_rating_comfort'] == $i) ? 'checked' : '' ?>>
                                        <label for="vcom_star<?= $i ?>"><i class="fa-solid fa-star"></i></label>
                                        <?php endfor; ?>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <span class="small fw-semibold d-block mb-1">Condition & Safety</span>
                                    <div class="star-rating">
                                        <?php for($i=5; $i>=1; $i--): ?>
                                        <input type="radio" name="vehicle_condition" id="vcond_star<?= $i ?>" value="<?= $i ?>" <?= ($existing && $existing['vehicle_rating_condition'] == $i) ? 'checked' : '' ?>>
                                        <label for="vcond_star<?= $i ?>"><i class="fa-solid fa-star"></i></label>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- General Comments -->
                            <div class="mb-4">
                                <label class="form-label fw-semibold text-navy">General Comments / Reviews</label>
                                <textarea name="comment" class="form-control" rows="4" placeholder="Share your experience..."><?= e($existing['comment'] ?? '') ?></textarea>
                            </div>

                            <button type="submit" class="btn btn-navy text-white w-100 py-2 fw-semibold" style="background:#1a365d;">
                                <i class="fa-solid fa-check me-1"></i><?= $isEdit ? 'Update Rating & Review' : 'Submit Rating & Review' ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
