<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AuthController.php';

if (Auth::check()) redirect(Auth::getDashboard());

$errors  = [];
$section = max(0, min(9, (int)get('section', 0)));

if (isPost()) {
    if (!Auth::verifyCsrf(post('csrf_token'))) {
        $errors[] = 'Invalid request. Please refresh and try again.';
    } else {
        $result = AuthController::registerDriver();
        if ($result['success']) {
            flash('Application submitted! Your profile is under review. You will be notified once approved.', 'success');
            redirect(APP_URL . '/auth/login.php');
        } else {
            $errors = $result['errors'];
        }
    }
}

$licenceClasses = ['B','C','D','E','CE','DE','A','A1'];
$languages      = ['English','Kiswahili','Arabic','French','Chinese','Portuguese','Other'];

$pageTitle = 'Driver Registration — DriveForHire';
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
    <link href="<?= APP_URL ?>/assets/css/auth.css" rel="stylesheet">
</head>
<body>
<div class="driver-register-page">
    <div class="driver-reg-card">
        <!-- Header -->
        <div class="driver-reg-header">
            <div class="d-flex align-items-center justify-content-between">
                <a href="<?= APP_URL ?>/" class="d-flex align-items-center gap-2 text-decoration-none">
                    <div class="auth-logo-icon"><i class="fa-solid fa-car-side"></i></div>
                    <span class="auth-logo-text">Drive<span class="accent">ForHire</span></span>
                </a>
                <div class="text-end">
                    <div class="text-white fw-bold">Driver Application</div>
                    <div class="text-white-50 small">Complete all 10 sections</div>
                </div>
            </div>
        </div>

        <!-- Progress -->
        <div class="reg-progress">
            <?php
            $sectionNames = ['Personal','DoB & ID','Documents','Driving','Vehicle','Experience','Languages','Medical','Emergency','Account'];
            foreach ($sectionNames as $i => $name): ?>
            <div class="reg-step <?= $i < $section ? 'done' : ($i === $section ? 'active' : '') ?>" id="sec-step-<?= $i ?>">
                <div class="step-bubble"><?= $i < $section ? '<i class="fa-solid fa-check"></i>' : ($i + 1) ?></div>
                <span class="step-label"><?= $name ?></span>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Errors -->
        <?php if ($errors): ?>
        <div class="alert alert-danger mx-4 mt-4 mb-0">
            <div class="fw-semibold mb-1"><i class="fa-solid fa-circle-xmark me-1"></i>Please fix the errors below:</div>
            <ul class="mb-0 ps-3 small">
                <?php foreach ($errors as $err): ?><li><?= Security::escape($err) ?></li><?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" id="driverRegForm" novalidate>
            <?= Auth::csrfField() ?>

            <!-- ── SECTION 1: Personal Information ─────────────────────────── -->
            <div class="reg-form-section <?= $section === 0 ? 'active' : '' ?>" id="section-0">
                <div class="section-header-reg">
                    <h3><i class="fa-solid fa-user me-2" style="color:#1a365d;"></i>Personal Information</h3>
                    <p>Basic personal details of the driver</p>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Full Name (as in NIDA) *</label>
                        <input type="text" name="full_name" class="form-control" value="<?= e(post('full_name')) ?>" required placeholder="Full legal name">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Gender *</label>
                        <select name="gender" class="form-select" required>
                            <option value="">Select</option>
                            <option value="male" <?= post('gender')==='male'?'selected':'' ?>>Male</option>
                            <option value="female" <?= post('gender')==='female'?'selected':'' ?>>Female</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Nationality *</label>
                        <input type="text" name="nationality" class="form-control" value="<?= e(post('nationality','Tanzanian')) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone Number *</label>
                        <input type="tel" name="phone" class="form-control" value="<?= e(post('phone')) ?>" placeholder="+255 7XX XXX XXX" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email Address *</label>
                        <input type="email" name="email" class="form-control" value="<?= e(post('email')) ?>" required placeholder="driver@email.com">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Physical Address *</label>
                        <textarea name="physical_address" class="form-control" rows="2" required placeholder="Street, Ward, District, Region"><?= e(post('physical_address')) ?></textarea>
                    </div>
                </div>
            </div>

            <!-- ── SECTION 2: Date of Birth & NIDA ─────────────────────────── -->
            <div class="reg-form-section <?= $section === 1 ? 'active' : '' ?>" id="section-1">
                <div class="section-header-reg">
                    <h3><i class="fa-solid fa-id-card me-2" style="color:#1a365d;"></i>Date of Birth & National ID</h3>
                    <p>Must be at least 21 years old to register as a driver</p>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Date of Birth *</label>
                        <input type="date" name="date_of_birth" class="form-control" value="<?= e(post('date_of_birth')) ?>"
                               max="<?= date('Y-m-d', strtotime('-21 years')) ?>" required>
                        <div class="form-text">Must be 21+ years old</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">NIDA Number *</label>
                        <input type="text" name="nida_number" class="form-control" value="<?= e(post('nida_number')) ?>" placeholder="XXXXXXXXXX-XXXXX-XXXXX-XX" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">NIDA Card (Front & Back) *</label>
                        <div class="file-preview-box" onclick="this.querySelector('input').click()">
                            <input type="file" name="nida_card" accept=".jpg,.jpeg,.png,.pdf" onchange="previewFile(this,'nida-preview','nida-name')">
                            <i class="fa-solid fa-id-card fa-2x text-muted mb-2 d-block"></i>
                            <div class="small fw-semibold">Click to upload NIDA card</div>
                            <div class="text-muted" style="font-size:11px;">JPG, PNG, PDF — Max 5MB</div>
                            <img id="nida-preview" class="file-preview-img" style="display:none;">
                            <div id="nida-name" class="text-success small mt-1"></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Passport Photo *</label>
                        <div class="file-preview-box" onclick="this.querySelector('input').click()">
                            <input type="file" name="passport_photo" accept=".jpg,.jpeg,.png" onchange="previewFile(this,'pp-preview','pp-name')">
                            <i class="fa-solid fa-image fa-2x text-muted mb-2 d-block"></i>
                            <div class="small fw-semibold">Click to upload passport photo</div>
                            <div class="text-muted" style="font-size:11px;">JPG, PNG — Max 2MB</div>
                            <img id="pp-preview" class="file-preview-img" style="display:none;">
                            <div id="pp-name" class="text-success small mt-1"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── SECTION 3: Other Documents ──────────────────────────────── -->
            <div class="reg-form-section <?= $section === 2 ? 'active' : '' ?>" id="section-2">
                <div class="section-header-reg">
                    <h3><i class="fa-solid fa-file-alt me-2" style="color:#1a365d;"></i>Supporting Documents</h3>
                    <p>Upload police clearance and recommendation letter</p>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Police Clearance Certificate</label>
                        <div class="file-preview-box" onclick="this.querySelector('input').click()">
                            <input type="file" name="police_clearance" accept=".jpg,.jpeg,.png,.pdf" onchange="previewFile(this,'pc-preview','pc-name')">
                            <i class="fa-solid fa-shield-halved fa-2x text-muted mb-2 d-block"></i>
                            <div class="small fw-semibold">Police Clearance</div>
                            <div class="text-muted" style="font-size:11px;">JPG, PNG, PDF — Max 5MB</div>
                            <img id="pc-preview" class="file-preview-img" style="display:none;">
                            <div id="pc-name" class="text-success small mt-1"></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Recommendation Letter</label>
                        <div class="file-preview-box" onclick="this.querySelector('input').click()">
                            <input type="file" name="recommendation_letter" accept=".jpg,.jpeg,.png,.pdf" onchange="previewFile(this,'rl-preview','rl-name')">
                            <i class="fa-solid fa-envelope-open-text fa-2x text-muted mb-2 d-block"></i>
                            <div class="small fw-semibold">Recommendation Letter</div>
                            <div class="text-muted" style="font-size:11px;">JPG, PNG, PDF — Max 5MB</div>
                            <img id="rl-preview" class="file-preview-img" style="display:none;">
                            <div id="rl-name" class="text-success small mt-1"></div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="alert alert-info small">
                            <i class="fa-solid fa-circle-info me-2"></i>
                            Police clearance and recommendation letters improve your chances of approval. You may also submit them later after registration.
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── SECTION 4: Driving Licence ──────────────────────────────── -->
            <div class="reg-form-section <?= $section === 3 ? 'active' : '' ?>" id="section-3">
                <div class="section-header-reg">
                    <h3><i class="fa-solid fa-car me-2" style="color:#1a365d;"></i>Driving Licence Details</h3>
                    <p>Your valid Tanzanian driving licence information</p>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Licence Number *</label>
                        <input type="text" name="licence_number" class="form-control" value="<?= e(post('licence_number')) ?>" required placeholder="Driving licence number">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Licence Class *</label>
                        <select name="licence_class" class="form-select" required>
                            <option value="">Select</option>
                            <?php foreach ($licenceClasses as $cls): ?>
                            <option value="<?= $cls ?>" <?= post('licence_class')===$cls?'selected':'' ?>>Class <?= $cls ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Expiry Date *</label>
                        <input type="date" name="licence_expiry" class="form-control" value="<?= e(post('licence_expiry')) ?>"
                               min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Licence Photo *</label>
                        <div class="file-preview-box" onclick="this.querySelector('input').click()">
                            <input type="file" name="licence_file" accept=".jpg,.jpeg,.png,.pdf" onchange="previewFile(this,'lic-preview','lic-name')">
                            <i class="fa-solid fa-id-badge fa-2x text-muted mb-2 d-block"></i>
                            <div class="small fw-semibold">Upload licence scan</div>
                            <div class="text-muted" style="font-size:11px;">JPG, PNG, PDF — Max 5MB</div>
                            <img id="lic-preview" class="file-preview-img" style="display:none;">
                            <div id="lic-name" class="text-success small mt-1"></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="alert alert-warning small mt-md-4">
                            <i class="fa-solid fa-triangle-exclamation me-2"></i>
                            Expired licences will be rejected. Ensure your licence is valid for at least 6 months.
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── SECTION 5: Vehicle Info ──────────────────────────────────── -->
            <div class="reg-form-section <?= $section === 4 ? 'active' : '' ?>" id="section-4">
                <div class="section-header-reg">
                    <h3><i class="fa-solid fa-car-side me-2" style="color:#1a365d;"></i>Vehicle Familiarity</h3>
                    <p>Types of vehicles you are comfortable driving</p>
                </div>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Vehicle Types You Can Drive *</label>
                        <div class="row g-2">
                            <?php
                            $vTypes = ['Sedan','Executive Sedan','SUV','Luxury SUV','Van','Executive Van','Minibus','Coach Bus'];
                            foreach ($vTypes as $vt): ?>
                            <div class="col-md-3 col-6">
                                <div class="form-check border rounded p-2">
                                    <input class="form-check-input" type="checkbox" name="vehicle_types[]" value="<?= $vt ?>" id="vt_<?= md5($vt) ?>"
                                           <?= in_array($vt, (array)post('vehicle_types',[])) ? 'checked' : '' ?>>
                                    <label class="form-check-label small" for="vt_<?= md5($vt) ?>"><?= $vt ?></label>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Do you own a vehicle?</label>
                        <select name="owns_vehicle" class="form-select">
                            <option value="no">No</option>
                            <option value="yes" <?= post('owns_vehicle')==='yes'?'selected':'' ?>>Yes</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">If yes, vehicle type</label>
                        <input type="text" name="owned_vehicle_type" class="form-control" value="<?= e(post('owned_vehicle_type')) ?>" placeholder="E.g. Toyota Corolla">
                    </div>
                </div>
            </div>

            <!-- ── SECTION 6: Experience ────────────────────────────────────── -->
            <div class="reg-form-section <?= $section === 5 ? 'active' : '' ?>" id="section-5">
                <div class="section-header-reg">
                    <h3><i class="fa-solid fa-briefcase me-2" style="color:#1a365d;"></i>Driving Experience</h3>
                    <p>Your professional driving background</p>
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Years of Experience *</label>
                        <input type="number" name="years_experience" class="form-control" value="<?= e(post('years_experience','1')) ?>" min="0" max="50" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Previous Employer</label>
                        <input type="text" name="previous_employer" class="form-control" value="<?= e(post('previous_employer')) ?>" placeholder="Company or individual name">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Previous Role</label>
                        <input type="text" name="previous_role" class="form-control" value="<?= e(post('previous_role')) ?>" placeholder="E.g. Personal Driver, Fleet Driver">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Reference Contact</label>
                        <input type="text" name="reference_contact" class="form-control" value="<?= e(post('reference_contact')) ?>" placeholder="Phone or email of reference">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Special Skills (select all that apply)</label>
                        <div class="row g-2">
                            <?php
                            $skills = ['VIP/Protocol Driving','Airport Transfers','Long Distance','Night Driving','First Aid Certified','Security Awareness','Vehicle Maintenance'];
                            foreach ($skills as $sk): ?>
                            <div class="col-md-4 col-6">
                                <div class="form-check border rounded p-2">
                                    <input class="form-check-input" type="checkbox" name="skills[]" value="<?= $sk ?>" id="sk_<?= md5($sk) ?>">
                                    <label class="form-check-label small" for="sk_<?= md5($sk) ?>"><?= $sk ?></label>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── SECTION 7: Languages ─────────────────────────────────────── -->
            <div class="reg-form-section <?= $section === 6 ? 'active' : '' ?>" id="section-6">
                <div class="section-header-reg">
                    <h3><i class="fa-solid fa-language me-2" style="color:#1a365d;"></i>Languages & Communication</h3>
                    <p>Languages you can communicate fluently with clients</p>
                </div>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Languages Spoken (select at least one) *</label>
                        <div class="row g-2">
                            <?php foreach ($languages as $lang): ?>
                            <div class="col-md-3 col-6">
                                <div class="form-check border rounded p-2">
                                    <input class="form-check-input" type="checkbox" name="languages[]" value="<?= $lang ?>" id="lang_<?= md5($lang) ?>"
                                           <?= in_array($lang, (array)post('languages',['Kiswahili'])) ? 'checked' : ($lang==='Kiswahili'?'checked':'') ?>>
                                    <label class="form-check-label small" for="lang_<?= md5($lang) ?>"><?= $lang ?></label>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Communication Style</label>
                        <select name="communication_style" class="form-select">
                            <option value="professional">Professional & Formal</option>
                            <option value="friendly">Friendly & Casual</option>
                            <option value="silent">Quiet — client preference first</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- ── SECTION 8: Medical ───────────────────────────────────────── -->
            <div class="reg-form-section <?= $section === 7 ? 'active' : '' ?>" id="section-7">
                <div class="section-header-reg">
                    <h3><i class="fa-solid fa-heart-pulse me-2" style="color:#1a365d;"></i>Medical & Fitness</h3>
                    <p>Your health status relevant to driving duties</p>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Vision Condition</label>
                        <select name="vision_condition" class="form-select">
                            <option value="perfect">Perfect Vision</option>
                            <option value="corrected">Corrected with glasses/lenses</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Any physical limitations?</label>
                        <select name="physical_limitations" class="form-select">
                            <option value="none">None</option>
                            <option value="minor">Minor (does not affect driving)</option>
                            <option value="declare">Will declare separately</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="medical_fit" id="medFit" value="1" required>
                            <label class="form-check-label small" for="medFit">
                                I declare that I am medically fit to drive and have no conditions that could impair safe vehicle operation. *
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── SECTION 9: Emergency Contact ────────────────────────────── -->
            <div class="reg-form-section <?= $section === 8 ? 'active' : '' ?>" id="section-8">
                <div class="section-header-reg">
                    <h3><i class="fa-solid fa-phone-volume me-2" style="color:#1a365d;"></i>Emergency Contact</h3>
                    <p>Contact person in case of emergency during duty</p>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Contact Name *</label>
                        <input type="text" name="emergency_name" class="form-control" value="<?= e(post('emergency_name')) ?>" required placeholder="Full name">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Relationship *</label>
                        <select name="emergency_relationship" class="form-select" required>
                            <option value="">Select</option>
                            <option value="Spouse">Spouse</option>
                            <option value="Parent">Parent</option>
                            <option value="Sibling">Sibling</option>
                            <option value="Child">Child</option>
                            <option value="Friend">Friend</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Emergency Phone *</label>
                        <input type="tel" name="emergency_phone" class="form-control" value="<?= e(post('emergency_phone')) ?>" required placeholder="+255 7XX XXX XXX">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Alternative Phone</label>
                        <input type="tel" name="emergency_alt_phone" class="form-control" value="<?= e(post('emergency_alt_phone')) ?>" placeholder="+255 7XX XXX XXX">
                    </div>
                </div>
            </div>

            <!-- ── SECTION 10: Account Setup ────────────────────────────────── -->
            <div class="reg-form-section <?= $section === 9 ? 'active' : '' ?>" id="section-9">
                <div class="section-header-reg">
                    <h3><i class="fa-solid fa-user-lock me-2" style="color:#1a365d;"></i>Account Setup</h3>
                    <p>Create your login credentials</p>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Username *</label>
                        <input type="text" name="username" class="form-control" value="<?= e(post('username')) ?>" required pattern="[a-zA-Z0-9_]+" placeholder="Only letters, numbers, underscore">
                        <div class="form-text">This is how you'll log into the system</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Password *</label>
                        <div class="position-relative">
                            <input type="password" name="password" id="drvPw" class="form-control" required placeholder="Min 8 characters">
                            <button type="button" class="btn btn-link position-absolute end-0 top-50 translate-middle-y pe-3" onclick="toggleDrvPw()" style="z-index:5;">
                                <i class="fa-solid fa-eye text-muted" id="drvPwIcon"></i>
                            </button>
                        </div>
                        <div class="pw-strength-bar mt-1"><div class="pw-strength-fill" id="drvPwStrength"></div></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Confirm Password *</label>
                        <input type="password" name="confirm_password" id="drvPwCf" class="form-control" required placeholder="Repeat password">
                        <div class="small mt-1" id="drvPwMatch"></div>
                    </div>
                    <div class="col-12">
                        <div class="alert alert-info small">
                            <i class="fa-solid fa-circle-info me-2"></i>
                            Your password must be at least 8 characters with uppercase, lowercase, and a number.
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="drvAgree" required>
                            <label class="form-check-label small" for="drvAgree">
                                I agree to the <a href="#">Terms & Conditions</a>, declare all information provided is accurate, and understand that false information will result in application rejection. *
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Navigation Buttons -->
            <div class="reg-nav-buttons">
                <button type="button" class="btn btn-outline-secondary" id="regPrevBtn" onclick="regPrev()" style="display:none;">
                    <i class="fa-solid fa-arrow-left me-2"></i>Previous
                </button>
                <div class="ms-auto d-flex gap-2">
                    <div class="text-muted small align-self-center" id="sectionIndicator">Step 1 of 10</div>
                    <button type="button" class="btn btn-primary" id="regNextBtn" onclick="regNext()">
                        Next <i class="fa-solid fa-arrow-right ms-2"></i>
                    </button>
                    <button type="submit" class="btn btn-success" id="regSubmitBtn" style="display:none;">
                        <i class="fa-solid fa-paper-plane me-2"></i>Submit Application
                    </button>
                </div>
            </div>
        </form>

        <div class="p-3 border-top text-center">
            <small class="text-muted">Already have an account? <a href="<?= APP_URL ?>/auth/login.php">Sign in</a> | Customer? <a href="<?= APP_URL ?>/auth/register.php">Register here</a> | Owner? <a href="<?= APP_URL ?>/auth/owner-register.php">Register here</a></small>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
let currentSection = 0;
const totalSections = 10;

function regNext() {
    if (!validateSection(currentSection)) return;
    goSection(currentSection + 1);
}

function regPrev() { goSection(currentSection - 1); }

function goSection(n) {
    document.getElementById('section-' + currentSection).classList.remove('active');
    document.getElementById('sec-step-' + currentSection).classList.remove('active');
    document.getElementById('sec-step-' + currentSection).classList.add('done');

    if (n < currentSection) {
        document.getElementById('sec-step-' + currentSection).classList.remove('done');
    }

    currentSection = n;
    document.getElementById('section-' + currentSection).classList.add('active');
    document.getElementById('sec-step-' + currentSection).classList.add('active');
    document.getElementById('sec-step-' + currentSection).classList.remove('done');

    document.getElementById('regPrevBtn').style.display  = currentSection > 0 ? '' : 'none';
    const isLast = currentSection === totalSections - 1;
    document.getElementById('regNextBtn').style.display   = isLast ? 'none' : '';
    document.getElementById('regSubmitBtn').style.display = isLast ? '' : 'none';
    document.getElementById('sectionIndicator').textContent = `Step ${currentSection + 1} of ${totalSections}`;
    window.scrollTo({top:0,behavior:'smooth'});
}

function validateSection(n) {
    const section = document.getElementById('section-' + n);
    const required = section.querySelectorAll('[required]');
    let ok = true;
    required.forEach(el => {
        if (!el.value.trim() && el.type !== 'checkbox') {
            el.classList.add('is-invalid');
            el.addEventListener('input', () => el.classList.remove('is-invalid'), {once:true});
            ok = false;
        } else if (el.type === 'checkbox' && !el.checked) {
            el.classList.add('is-invalid');
            ok = false;
        }
    });
    if (!ok) { alert('Please fill in all required fields before continuing.'); }
    return ok;
}

// Password
document.getElementById('drvPw').addEventListener('input', function() {
    const bar = document.getElementById('drvPwStrength');
    let score = 0;
    if(this.value.length>=8)score++;
    if(/[A-Z]/.test(this.value))score++;
    if(/[0-9]/.test(this.value))score++;
    if(/[^A-Za-z0-9]/.test(this.value))score++;
    bar.className='pw-strength-fill '+(['','weak','fair','good','strong'][score]||'');
    checkPwMatch();
});
document.getElementById('drvPwCf').addEventListener('input', checkPwMatch);
function checkPwMatch() {
    const pw=document.getElementById('drvPw').value;
    const cf=document.getElementById('drvPwCf').value;
    const el=document.getElementById('drvPwMatch');
    if(!cf)return;
    el.textContent=pw===cf?'✓ Passwords match':'✗ Do not match';
    el.style.color=pw===cf?'#059669':'#dc2626';
}

function toggleDrvPw() {
    const pw=document.getElementById('drvPw');
    const ic=document.getElementById('drvPwIcon');
    pw.type=pw.type==='password'?'text':'password';
    ic.className='fa-solid fa-eye'+(pw.type==='text'?'-slash':'');
}

// File preview
function previewFile(input, previewId, nameId) {
    if(!input.files[0]) return;
    const prev=document.getElementById(previewId);
    const name=document.getElementById(nameId);
    name.textContent='✓ '+input.files[0].name;
    input.closest('.file-preview-box').classList.add('has-file');
    if(input.files[0].type.startsWith('image/')) {
        const r=new FileReader();
        r.onload=e=>{prev.src=e.target.result;prev.style.display='block';};
        r.readAsDataURL(input.files[0]);
    }
}

// Submit validation
document.getElementById('driverRegForm').addEventListener('submit', function(e) {
    const pw=document.getElementById('drvPw').value;
    const cf=document.getElementById('drvPwCf').value;
    const agreed=document.getElementById('drvAgree').checked;
    if(pw!==cf){e.preventDefault();alert('Passwords do not match.');return;}
    if(!agreed){e.preventDefault();alert('Please agree to the terms.');return;}
    const btn=document.getElementById('regSubmitBtn');
    btn.innerHTML='<span class="spinner-border spinner-border-sm me-2"></span>Submitting Application...';
    btn.disabled=true;
});
</script>
</body>
</html>
