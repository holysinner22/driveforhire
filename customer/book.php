<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/BookingController.php';

Auth::requireRole('customer');

$userId = Auth::id();
$user   = Auth::user();

// Handle AJAX form submission
if (isPost() && isAjax()) {
    if (!Auth::verifyCsrf(post('csrf_token'))) {
        Security::jsonResponse(['success' => false, 'message' => 'Invalid token.'], 403);
    }
    $result = BookingController::create($userId);
    if ($result['success']) {
        // Proceed to payment
        BookingController::proceedToPayment($result['booking_id'], $userId);
        $invoice = BookingController::generateInvoice($result['booking_id']);
    }
    Security::jsonResponse($result);
}

$categories = db()->fetchAll("SELECT * FROM vehicle_categories ORDER BY id");
$activePage = 'book';
$pageTitle  = 'New Booking — DriveForHire';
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
</head>
<body class="admin-body">
<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/customer-sidebar.php'; ?>
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="btn btn-link text-dark p-0 me-3 d-lg-none" onclick="document.getElementById('customerSidebar').classList.toggle('open');document.getElementById('custSidebarOverlay').classList.toggle('active');">
                <i class="fa-solid fa-bars fa-lg"></i>
            </button>
            <div class="topbar-title"><h1 class="h5 mb-0 fw-bold">New Booking</h1><small class="text-muted">Complete all steps to confirm your booking</small></div>
        </header>

        <div class="admin-content">

        <div class="booking-wizard">
            <!-- Progress -->
            <div class="wizard-progress">
                <div class="wizard-steps">
                    <?php
                    $wSteps = ['Service','Details','Review','Payment','Upload','Confirm'];
                    foreach ($wSteps as $i => $label): ?>
                    <div class="wz-step <?= $i === 0 ? 'active' : '' ?>" id="wz-step-<?= $i ?>">
                        <div class="wz-bubble"><?= $i + 1 ?></div>
                        <span class="wz-label"><?= $label ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Step 1: Service Type -->
            <div class="wizard-body">
                <div id="step-0" class="wizard-step-content active">
                    <h2 class="step-title">Select Service Type</h2>
                    <p class="step-desc">Choose the transport service that best fits your needs</p>
                    <div class="service-type-grid">
                        <div class="service-type-card" onclick="selectType('driver_only', this)">
                            <div class="service-type-icon" style="background:#1a365d15;"><i class="fa-solid fa-user-tie" style="color:#1a365d;"></i></div>
                            <div class="service-type-name">Driver Only</div>
                            <div class="service-type-desc">I have a vehicle and need a professional driver</div>
                        </div>
                        <div class="service-type-card" onclick="selectType('vehicle_only', this)">
                            <div class="service-type-icon" style="background:#7c3aed15;"><i class="fa-solid fa-car" style="color:#7c3aed;"></i></div>
                            <div class="service-type-name">Vehicle Only</div>
                            <div class="service-type-desc">I have a driver and need a vehicle from your fleet</div>
                        </div>
                        <div class="service-type-card" onclick="selectType('driver_vehicle', this)" style="border-color:#d4af37;">
                            <div class="service-type-icon" style="background:#d4af3720;"><i class="fa-solid fa-car-side" style="color:#d4af37;"></i></div>
                            <div class="service-type-name">Driver + Vehicle</div>
                            <div class="service-type-desc">Complete executive transport package</div>
                            <div class="mt-2"><span class="badge" style="background:#d4af37;color:#0f2241;font-size:10px;">Most Popular</span></div>
                        </div>
                    </div>
                    <input type="hidden" id="selectedType" name="booking_type">
                </div>

                <!-- Step 2: Details Form -->
                <div id="step-1" class="wizard-step-content">
                    <h2 class="step-title">Booking Details</h2>
                    <p class="step-desc" id="stepDesc2">Fill in your trip information</p>

                    <!-- Common Fields -->
                    <div class="form-section-card">
                        <div class="form-section-title"><i class="fa-solid fa-user text-navy"></i> Contact Information</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="full_name" class="form-control" value="<?= e($user['full_name']??'') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone Number *</label>
                                <input type="tel" name="phone" class="form-control" value="<?= e($user['phone']??'') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address *</label>
                                <input type="email" name="email" class="form-control" value="<?= e($user['email']??'') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Organization <span class="text-muted">(optional)</span></label>
                                <input type="text" name="organization" class="form-control" value="<?= e($user['organization']??'') ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Trip Fields -->
                    <div class="form-section-card" id="trip-info-card">
                        <div class="form-section-title"><i class="fa-solid fa-route text-navy"></i> Trip Information</div>
                        <div class="row g-3">
                            <div class="col-md-6" id="pickup-location-group">
                                <label class="form-label">Pickup Location *</label>
                                <input type="text" name="pickup_location" id="pickup_location_input" class="form-control" placeholder="Enter pickup address" required>
                            </div>
                            <div class="col-md-6" id="destination-group">
                                <label class="form-label">Destination *</label>
                                <input type="text" name="destination" id="destination_input" class="form-control" placeholder="Enter destination" required>
                            </div>
                            <div id="trip-datetime-placeholder" class="col-12 p-0">
                                <div id="datetime-fields-wrapper" class="col-12">
                                    <div class="row g-3">
                                        <div class="col-md-3">
                                            <label class="form-label" id="dateLabel">Travel Date *</label>
                                            <input type="date" name="travel_date" id="travelDateInput" class="form-control" min="<?= date('Y-m-d') ?>" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" id="timeLabel">Travel Time *</label>
                                            <input type="time" name="travel_time" id="travelTimeInput" class="form-control" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" id="durationTypeLabel">Duration Unit *</label>
                                            <select name="duration_type" id="durationTypeSelect" class="form-select" required>
                                                <option value="hours" selected>Hours</option>
                                                <option value="days">Days</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" id="durationLabel">Duration (Hours) *</label>
                                            <input type="number" name="duration_hours" class="form-control" min="1" max="24" value="2" required id="durationField">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6" id="passenger-group">
                                <label class="form-label">Number of Passengers *</label>
                                <input type="number" name="passenger_count" id="passenger_count_input" class="form-control" min="1" max="50" value="1" required>
                            </div>
                            <div class="col-md-6" id="instructions-group">
                                <label class="form-label">Special Instructions</label>
                                <textarea name="special_instructions" class="form-control" rows="2" placeholder="Any special requirements..."></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Driver Only Fields -->
                    <div id="driver-only-fields" class="form-section-card" style="display:none;">
                        <div class="form-section-title"><i class="fa-solid fa-user-tie text-navy"></i> Driver Preferences</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Your Vehicle Type *</label>
                                <select name="vehicle_type_owned" class="form-select">
                                    <option value="">Select vehicle type</option>
                                    <option value="Sedan">Sedan</option>
                                    <option value="SUV">SUV</option>
                                    <option value="Luxury SUV">Luxury SUV</option>
                                    <option value="Van">Van</option>
                                    <option value="Bus">Bus</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Driver Gender Preference</label>
                                <select name="driver_gender_preference" class="form-select">
                                    <option value="no_preference">No Preference</option>
                                    <option value="male">Male Driver</option>
                                    <option value="female">Female Driver</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">End Time *</label>
                                <input type="time" name="end_time" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Preferred Language</label>
                                <select name="preferred_language" class="form-select">
                                    <option value="English">English</option>
                                    <option value="Kiswahili">Kiswahili</option>
                                    <option value="Both">Both</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">VIP Service Required</label>
                                <div class="d-flex gap-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="vip_required" id="vip_yes" value="yes">
                                        <label class="form-check-label" for="vip_yes">Yes <span class="text-muted small">(+25% surcharge)</span></label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="vip_required" id="vip_no" value="no" checked>
                                        <label class="form-check-label" for="vip_no">No</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Vehicle Only Fields -->
                    <div id="vehicle-only-fields" class="form-section-card" style="display:none;">
                        <div class="form-section-title"><i class="fa-solid fa-car text-navy"></i> Vehicle Preferences</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Vehicle Category *</label>
                                <select name="vehicle_category" class="form-select">
                                    <option value="">Select category</option>
                                    <?php foreach ($categories as $c): ?>
                                    <option value="<?= e($c['name']) ?>"><?= e($c['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Drop-off Location</label>
                                <input type="text" name="dropoff_location" class="form-control" placeholder="If different from destination">
                            </div>
                            <div id="vehicle-datetime-placeholder" class="col-12 p-0"></div>
                            <div class="col-12">
                                <label class="form-label">Special Requirements</label>
                                <textarea name="special_requirements" class="form-control" rows="2" placeholder="Wheelchair access, child seat, etc."></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Driver+Vehicle Fields -->
                    <div id="driver-vehicle-fields" class="form-section-card" style="display:none;">
                        <div class="form-section-title"><i class="fa-solid fa-car-side text-navy"></i> Package Preferences</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Vehicle Category *</label>
                                <select name="vehicle_category" class="form-select">
                                    <option value="">Select category</option>
                                    <?php foreach ($categories as $c): ?>
                                    <option value="<?= e($c['name']) ?>"><?= e($c['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Special Occasion</label>
                                <select name="special_occasion" class="form-select">
                                    <option value="">Select occasion</option>
                                    <option value="Airport Transfer">Airport Transfer</option>
                                    <option value="Corporate Meeting">Corporate Meeting</option>
                                    <option value="Wedding">Wedding</option>
                                    <option value="Funeral">Funeral</option>
                                    <option value="Conference">Conference</option>
                                    <option value="Tour">Tour</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">VIP Requirement</label>
                                <div class="d-flex gap-4 pt-1">
                                    <div class="form-check"><input class="form-check-input" type="radio" name="vip_requirement" value="yes" id="vr_yes"><label class="form-check-label" for="vr_yes">Yes <small class="text-muted">(+25%)</small></label></div>
                                    <div class="form-check"><input class="form-check-input" type="radio" name="vip_requirement" value="no" id="vr_no" checked><label class="form-check-label" for="vr_no">No</label></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Security Escort Required</label>
                                <div class="d-flex gap-4 pt-1">
                                    <div class="form-check"><input class="form-check-input" type="radio" name="security_escort" value="yes" id="se_yes"><label class="form-check-label" for="se_yes">Yes</label></div>
                                    <div class="form-check"><input class="form-check-input" type="radio" name="security_escort" value="no" id="se_no" checked><label class="form-check-label" for="se_no">No</label></div>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Additional Notes</label>
                                <textarea name="additional_notes" class="form-control" rows="2" placeholder="Any specific requirements..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 3: Review -->
                <div id="step-2" class="wizard-step-content">
                    <h2 class="step-title">Review Your Booking</h2>
                    <p class="step-desc">Please verify all details before proceeding to payment</p>
                    <div id="bookingSummaryCard" class="booking-summary">
                        <div class="summary-ref">Booking Preview</div>
                        <div class="summary-type-badge" id="summaryType"><i class="fa-solid fa-car-side me-2"></i>Service Type</div>
                        <div class="summary-detail"><span class="summary-label"><i class="fa-solid fa-user me-2"></i>Name</span><span class="summary-value" id="sumName">—</span></div>
                        <div class="summary-detail"><span class="summary-label"><i class="fa-solid fa-phone me-2"></i>Phone</span><span class="summary-value" id="sumPhone">—</span></div>
                        <div class="summary-detail" id="sumPickupRow"><span class="summary-label"><i class="fa-solid fa-map-marker-alt me-2"></i>Pickup</span><span class="summary-value" id="sumPickup">—</span></div>
                        <div class="summary-detail" id="sumDestRow"><span class="summary-label"><i class="fa-solid fa-location-dot me-2"></i>Destination</span><span class="summary-value" id="sumDest">—</span></div>
                        <div class="summary-detail"><span class="summary-label"><i class="fa-solid fa-calendar me-2"></i>Date & Time</span><span class="summary-value" id="sumDate">—</span></div>
                        <div class="summary-detail"><span class="summary-label"><i class="fa-solid fa-clock me-2"></i>Duration</span><span class="summary-value" id="sumDuration">—</span></div>
                        <div class="summary-detail"><span class="summary-label"><i class="fa-solid fa-users me-2"></i>Passengers</span><span class="summary-value" id="sumPassengers">—</span></div>
                    </div>
                    <div class="price-breakdown">
                        <h6 class="fw-bold mb-3">Price Breakdown</h6>
                        <div class="price-row"><span>Base Fare</span><span id="pBase">—</span></div>
                        <div class="price-row"><span>Service Duration</span><span id="pDuration">—</span></div>
                        <div class="price-row" id="pVipRow" style="display:none;"><span>VIP Surcharge (25%)</span><span id="pVip">—</span></div>
                        <div class="price-row"><span>Subtotal</span><span id="pSubtotal">—</span></div>
                        <div class="price-row"><span>VAT (18%)</span><span id="pTax">—</span></div>
                        <div class="price-row total"><span>Total Amount</span><span id="pTotal" style="color:#1a365d;">—</span></div>
                        <div class="price-row text-success fw-bold" id="pDepositRow" style="display:none; border-top:1px dashed #e2e8f0; padding-top:10px;"><span>Deposit (50% Upfront)</span><span id="pDeposit">—</span></div>
                    </div>
                </div>

                <!-- Step 4: Payment Method -->
                <div id="step-3" class="wizard-step-content">
                    <h2 class="step-title">Select Payment Method</h2>
                    <p class="step-desc">All payments are verified manually by our team</p>
                    <div class="payment-method-tab">
                        <div class="pay-method-btn active" id="btnBank" onclick="selectPayMethod('bank_transfer', this)">
                            <div class="method-icon"><i class="fa-solid fa-building-columns text-navy"></i></div>
                            <div class="method-name">Bank Transfer</div>
                        </div>
                        <div class="pay-method-btn" id="btnCheque" onclick="selectPayMethod('cheque', this)">
                            <div class="method-icon"><i class="fa-solid fa-money-check-dollar text-navy"></i></div>
                            <div class="method-name">Cheque</div>
                        </div>
                    </div>
                    <input type="hidden" name="payment_method" id="payMethod" value="bank_transfer">

                    <div id="bankFields" class="form-section-card">
                        <div class="form-section-title"><i class="fa-solid fa-building-columns text-navy"></i> Bank Transfer Details</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Bank Name *</label>
                                <select name="bank_name" class="form-select">
                                    <option value="">Select bank</option>
                                    <option>CRDB</option><option>NBC</option><option>ABSAT</option>
                                    <option>NMB</option><option>Stanbic</option><option>Equity</option><option>Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Account Name *</label>
                                <input type="text" name="account_name" class="form-control" placeholder="As per bank records">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Account Number *</label>
                                <input type="text" name="account_number" class="form-control" placeholder="Account number">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Reference Number *</label>
                                <input type="text" name="reference_no" class="form-control" placeholder="Transfer reference">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Transfer Date *</label>
                                <input type="date" name="payment_date" class="form-control" max="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Total Amount (TZS)</label>
                                <input type="number" name="amount" id="payAmount" class="form-control" readonly>
                            </div>
                        </div>
                    </div>

                    <div id="chequeFields" class="form-section-card" style="display:none;">
                        <div class="form-section-title"><i class="fa-solid fa-money-check-dollar text-navy"></i> Cheque Details</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Cheque Number *</label>
                                <input type="text" name="cheque_number" class="form-control" placeholder="Cheque number">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Bank Name *</label>
                                <select name="bank_name" class="form-select">
                                    <option value="">Select bank</option>
                                    <option>CRDB</option><option>NBC</option><option>ABSAT</option>
                                    <option>NMB</option><option>Stanbic</option><option>Equity</option><option>Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Account Name *</label>
                                <input type="text" name="account_name" class="form-control" placeholder="As printed on cheque">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Issue Date *</label>
                                <input type="date" name="payment_date" class="form-control">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 5: Upload Proof -->
                <div id="step-4" class="wizard-step-content">
                    <h2 class="step-title">Upload Payment Proof</h2>
                    <p class="step-desc">Upload your bank slip, screenshot, or cheque scan</p>
                    <div class="drop-zone" id="dropZone" onclick="document.getElementById('proofFile').click()">
                        <input type="file" id="proofFile" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf">
                        <i class="fa-solid fa-cloud-arrow-up fa-3x text-muted mb-3 d-block"></i>
                        <div class="fw-semibold mb-1">Click to upload or drag and drop</div>
                        <div class="text-muted small">JPG, PNG, PDF — Max 5MB</div>
                        <div id="filePreview" class="mt-3" style="display:none;"></div>
                    </div>
                </div>

                <!-- Step 6: Confirmation -->
                <div id="step-5" class="wizard-step-content">
                    <div class="confirmation-card">
                        <div class="confirm-icon"><i class="fa-solid fa-circle-check"></i></div>
                        <h2 class="h3 fw-bold text-success mb-2">Booking Submitted!</h2>
                        <p class="text-muted mb-4">Your booking and payment have been submitted successfully. Our team will verify your payment within 24 hours.</p>
                        <div class="booking-ref-display" id="confirmRef">BK/2025/XXXXX</div>
                        <div class="mt-4 p-4 text-start bg-light rounded-xl">
                            <h6 class="fw-bold mb-3">What happens next?</h6>
                            <div class="d-flex align-items-start gap-3 mb-2">
                                <div style="width:24px;height:24px;background:#1a365d;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#d4af37;font-size:11px;font-weight:bold;flex-shrink:0;">1</div>
                                <span class="small">Our team verifies your payment proof (within 24 hours)</span>
                            </div>
                            <div class="d-flex align-items-start gap-3 mb-2">
                                <div style="width:24px;height:24px;background:#1a365d;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#d4af37;font-size:11px;font-weight:bold;flex-shrink:0;">2</div>
                                <span class="small">Booking is confirmed and a driver/vehicle is assigned</span>
                            </div>
                            <div class="d-flex align-items-start gap-3">
                                <div style="width:24px;height:24px;background:#1a365d;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#d4af37;font-size:11px;font-weight:bold;flex-shrink:0;">3</div>
                                <span class="small">You receive a notification with driver details on travel day</span>
                            </div>
                        </div>
                        <div class="d-flex gap-3 justify-content-center mt-4 flex-wrap">
                            <a href="<?= APP_URL ?>/customer/bookings.php" class="btn" style="background:#1a365d;color:white;"><i class="fa-solid fa-list me-1"></i>View My Bookings</a>
                            <a href="<?= APP_URL ?>/customer/book.php" class="btn btn-outline-secondary"><i class="fa-solid fa-plus me-1"></i>New Booking</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Nav Buttons -->
            <div class="wizard-nav" id="wizardNav">
                <button class="btn-wz-prev" id="prevBtn" onclick="wizardPrev()" style="display:none;">
                    <i class="fa-solid fa-arrow-left me-2"></i>Previous
                </button>
                <div class="ms-auto">
                    <button class="btn-wz-next" id="nextBtn" onclick="wizardNext()">
                        Next <i class="fa-solid fa-arrow-right ms-2"></i>
                    </button>
                    <button class="btn-wz-submit" id="submitBtn" onclick="submitBooking()" style="display:none;">
                        <i class="fa-solid fa-paper-plane me-2"></i>Submit Booking
                    </button>
                </div>
            </div>
        </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const CSRF = '<?= Auth::csrfToken() ?>';
const API  = '<?= APP_URL ?>/api';
let currentStep = 0;
let selectedType = '';
let bookingId = null;
let calcAmounts = {};

function selectType(type, el) {
    selectedType = type;
    document.getElementById('selectedType').value = type;
    document.querySelectorAll('.service-type-card').forEach(c => c.classList.remove('selected'));
    el.classList.add('selected');
    ['driver-only-fields','vehicle-only-fields','driver-vehicle-fields'].forEach(id => document.getElementById(id).style.display='none');
    const fieldMap = {driver_only:'driver-only-fields', vehicle_only:'vehicle-only-fields', driver_vehicle:'driver-vehicle-fields'};
    document.getElementById(fieldMap[type]).style.display='block';
    
    // Toggle trip fields based on type
    const showRoute = (type === 'driver_vehicle');
    document.getElementById('pickup-location-group').style.display = showRoute ? 'block' : 'none';
    document.getElementById('destination-group').style.display = showRoute ? 'block' : 'none';
    document.getElementById('pickup_location_input').required = showRoute;
    document.getElementById('destination_input').required = showRoute;
    if (!showRoute) {
        document.getElementById('pickup_location_input').value = '';
        document.getElementById('destination_input').value = '';
    }

    // Move date/time/duration fields dynamically
    const wrapper = document.getElementById('datetime-fields-wrapper');
    const dateLabel = document.getElementById('dateLabel');
    const timeLabel = document.getElementById('timeLabel');
    const durationLabel = document.getElementById('durationLabel');
    const durationType = document.getElementById('durationTypeSelect')?.value || 'hours';
    
    if (type === 'vehicle_only') {
        document.getElementById('trip-info-card').style.display = 'none';
        document.getElementById('vehicle-datetime-placeholder').appendChild(wrapper);
        dateLabel.textContent = 'Rental Start Date *';
        timeLabel.textContent = 'Rental Start Time *';
        durationLabel.textContent = durationType === 'days' ? 'Rental Duration (Days) *' : 'Rental Duration (Hours) *';
        document.getElementById('passenger_count_input').required = false;
        document.getElementById('passenger_count_input').value = '1';
    } else {
        document.getElementById('trip-info-card').style.display = 'block';
        document.getElementById('trip-datetime-placeholder').appendChild(wrapper);
        dateLabel.textContent = 'Travel Date *';
        timeLabel.textContent = 'Travel Time *';
        durationLabel.textContent = durationType === 'days' ? 'Duration (Days) *' : 'Duration (Hours) *';
        document.getElementById('passenger_count_input').required = true;
    }

    updateStepDesc(type);
    updatePricePreview();
}

function updateStepDesc(type) {
    const descs = {
        driver_only:'Fill in details for your driver-only booking',
        vehicle_only:'Fill in details for your vehicle rental',
        driver_vehicle:'Fill in details for your complete transport package'
    };
    document.getElementById('stepDesc2').textContent = descs[type] || 'Fill in your trip information';
}

function selectPayMethod(method, el) {
    document.getElementById('payMethod').value = method;
    document.querySelectorAll('.pay-method-btn').forEach(b => b.classList.remove('active'));
    el.classList.add('active');
    document.getElementById('bankFields').style.display = method === 'bank_transfer' ? 'block' : 'none';
    document.getElementById('chequeFields').style.display = method === 'cheque' ? 'block' : 'none';
}

function updatePricePreview() {
    const hours = parseInt(document.querySelector('[name="duration_hours"]')?.value || 2);
    const durationType = document.querySelector('[name="duration_type"]')?.value || 'hours';
    const vip   = document.getElementById('vip_yes')?.checked || document.getElementById('vr_yes')?.checked;
    const base  = 5000;
    const perHour = 15000;
    const perDay = 200000;
    const rate = durationType === 'days' ? perDay : perHour;
    const baseFare = base + (rate * hours);
    const vipFee = vip ? baseFare * 0.25 : 0;
    const sub = baseFare + vipFee;
    const tax = sub * 0.18;
    const total = sub + tax;
    calcAmounts = {baseFare, vipFee, sub, tax, total};
    document.getElementById('pBase').textContent     = fmt(base);
    const unitLabel = durationType === 'days' ? ' days' : ' hrs';
    document.getElementById('pDuration').textContent = fmt(rate * hours) + ' ('+hours+unitLabel+')';
    document.getElementById('pVipRow').style.display = vip ? 'flex' : 'none';
    document.getElementById('pVip').textContent      = fmt(vipFee);
    document.getElementById('pSubtotal').textContent = fmt(sub);
    document.getElementById('pTax').textContent      = fmt(tax);
    document.getElementById('pTotal').textContent    = fmt(total);
    
    const depositRow = document.getElementById('pDepositRow');
    const amtEl = document.getElementById('payAmount');
    if (selectedType === 'vehicle_only') {
        if (depositRow) {
            depositRow.style.display = 'flex';
            document.getElementById('pDeposit').textContent = fmt(total / 2);
        }
        if (amtEl) amtEl.value = Math.round(total / 2);
    } else {
        if (depositRow) depositRow.style.display = 'none';
        if (amtEl) amtEl.value = Math.round(total);
    }
}

function fmt(n) { return 'TZS ' + Math.round(n).toLocaleString(); }

function buildSummary() {
    const v = n => document.querySelector('[name="'+n+'"]')?.value || '—';
    const typeLabels = {driver_only:'Driver Only', vehicle_only:'Vehicle Only', driver_vehicle:'Driver + Vehicle'};
    document.getElementById('summaryType').innerHTML = `<i class="fa-solid fa-car-side me-2"></i>${typeLabels[selectedType]||selectedType}`;
    document.getElementById('sumName').textContent      = v('full_name');
    document.getElementById('sumPhone').textContent     = v('phone');
    
    const showRoute = (selectedType === 'driver_vehicle');
    document.getElementById('sumPickupRow').style.display = showRoute ? 'flex' : 'none';
    document.getElementById('sumDestRow').style.display = showRoute ? 'flex' : 'none';
    
    document.getElementById('sumPickup').textContent    = showRoute ? v('pickup_location') : '';
    document.getElementById('sumDest').textContent      = showRoute ? v('destination') : '';
    
    document.getElementById('sumDate').textContent      = v('travel_date') + ' at ' + v('travel_time');
    const durationVal = v('duration_hours');
    const durationUnit = v('duration_type') === 'days' ? ' days' : ' hours';
    document.getElementById('sumDuration').textContent  = durationVal + durationUnit;
    document.getElementById('sumPassengers').textContent= v('passenger_count') + ' person(s)';
    updatePricePreview();
}

function wizardNext() {
    if (currentStep === 0 && !selectedType) { alert('Please select a service type.'); return; }
    if (currentStep === 1) {
        let required = ['full_name','phone','email','travel_date','travel_time'];
        if (selectedType === 'driver_vehicle') {
            required.push('pickup_location', 'destination');
        }
        for (const f of required) {
            const el = document.querySelector('[name="'+f+'"]');
            if (el && !el.value.trim()) { el.focus(); el.style.borderColor='red'; setTimeout(()=>el.style.borderColor='',2000); alert('Please fill in all required fields.'); return; }
        }
        buildSummary();
    }
    goStep(currentStep + 1);
}

function wizardPrev() { goStep(currentStep - 1); }

function goStep(n) {
    document.getElementById('step-'+currentStep).classList.remove('active');
    document.getElementById('wz-step-'+currentStep).classList.remove('active');
    document.getElementById('wz-step-'+currentStep).classList.add('done');
    if (n < currentStep) { document.getElementById('wz-step-'+currentStep).classList.remove('done'); }
    currentStep = n;
    document.getElementById('step-'+currentStep).classList.add('active');
    document.getElementById('wz-step-'+currentStep).classList.add('active');
    document.getElementById('prevBtn').style.display = currentStep > 0 ? '' : 'none';
    const isLast = currentStep === 4;
    document.getElementById('nextBtn').style.display   = isLast ? 'none' : '';
    document.getElementById('submitBtn').style.display = isLast ? '' : 'none';
    if (currentStep === 5) document.getElementById('wizardNav').style.display = 'none';
    window.scrollTo({top:0,behavior:'smooth'});
}

async function submitBooking() {
    const form = document.getElementById('proofFile');
    const fd = new FormData();
    fd.append('csrf_token', CSRF);
    fd.append('booking_type', selectedType);
    document.querySelectorAll('.wizard-body [name]').forEach(el => {
        if (el.name && el.name !== 'payment_proof') fd.append(el.name, el.value||el.textContent);
    });
    if (form.files[0]) fd.append('payment_proof', form.files[0]);

    const btn = document.getElementById('submitBtn');
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Submitting...';
    btn.disabled = true;

    try {
        // First create booking
        const r1 = await fetch('<?= APP_URL ?>/api/bookings.php', {method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}, body: fd});
        const d1 = await r1.json();
        if (!d1.success) { alert(d1.errors?.join('\n')||d1.message||'Booking failed'); btn.innerHTML='<i class="fa-solid fa-paper-plane me-2"></i>Submit Booking'; btn.disabled=false; return; }
        bookingId = d1.booking_id;

        // Upload payment
        const fd2 = new FormData();
        fd2.append('csrf_token', CSRF);
        fd2.append('action', 'pay');
        fd2.append('booking_id', bookingId);
        
        const method = document.getElementById('payMethod').value;
        fd2.append('payment_method', method);
        
        const activeContainer = method === 'bank_transfer' ? '#bankFields' : '#chequeFields';
        document.querySelectorAll(activeContainer + ' [name]').forEach(el => {
            if (el.name && el.value) fd2.append(el.name, el.value);
        });
        if (form.files[0]) fd2.append('payment_proof', form.files[0]);
        await fetch('<?= APP_URL ?>/api/payments.php', {method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}, body:fd2});

        document.getElementById('confirmRef').textContent = d1.booking_ref;
        goStep(5);
    } catch(e) {
        alert('Network error. Please try again.'); btn.innerHTML='<i class="fa-solid fa-paper-plane me-2"></i>Submit Booking'; btn.disabled=false;
    }
}

// File drop zone
const dz = document.getElementById('dropZone');
const fi = document.getElementById('proofFile');
['dragover','dragenter'].forEach(e => dz.addEventListener(e, ev => { ev.preventDefault(); dz.classList.add('dragover'); }));
['dragleave','drop'].forEach(e => dz.addEventListener(e, ev => { ev.preventDefault(); dz.classList.remove('dragover'); if(ev.dataTransfer?.files[0]) { fi.files = ev.dataTransfer.files; showFilePreview(fi.files[0]); } }));
fi.addEventListener('change', () => fi.files[0] && showFilePreview(fi.files[0]));
function showFilePreview(file) {
    const prev = document.getElementById('filePreview');
    if (file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = e => { prev.innerHTML = `<img src="${e.target.result}" style="max-height:120px;border-radius:8px;"><br><small class="text-success mt-1 d-block"><i class="fa-solid fa-check me-1"></i>${file.name}</small>`; prev.style.display='block'; };
        reader.readAsDataURL(file);
    } else {
        prev.innerHTML = `<i class="fa-solid fa-file-pdf fa-2x text-danger mb-1 d-block"></i><small class="text-success">${file.name}</small>`;
        prev.style.display = 'block';
    }
}

// Duration type change listener to adjust min/max bounds and labels
document.getElementById('durationTypeSelect')?.addEventListener('change', function() {
    const unit = this.value;
    const durationField = document.getElementById('durationField');
    const durationLabel = document.getElementById('durationLabel');
    const isVehicleOnly = (selectedType === 'vehicle_only');
    if (unit === 'days') {
        durationLabel.textContent = isVehicleOnly ? 'Rental Duration (Days) *' : 'Duration (Days) *';
        durationField.min = '1';
        durationField.max = '30';
        if (parseInt(durationField.value) > 30) {
            durationField.value = '30';
        }
    } else {
        durationLabel.textContent = isVehicleOnly ? 'Rental Duration (Hours) *' : 'Duration (Hours) *';
        durationField.min = '1';
        durationField.max = '24';
        if (parseInt(durationField.value) > 24) {
            durationField.value = '24';
        }
    }
    updatePricePreview();
});

// Duration change recalc
document.addEventListener('change', e => { if(e.target.name==='duration_hours'||e.target.name==='duration_type'||e.target.name==='vip_required'||e.target.name==='vip_requirement') updatePricePreview(); });
</script>
</body>
</html>
