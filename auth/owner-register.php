<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AuthController.php';

if (Auth::check()) redirect(Auth::getDashboard());

$errors = [];
$success = false;

if (isPost()) {
    if (!Auth::verifyCsrf(post('csrf_token'))) {
        $errors[] = 'Invalid request. Please refresh and try again.';
    } else {
        $result = AuthController::registerOwner();
        if ($result['success']) {
            flash('Registration successful! Please log in.', 'success');
            redirect(APP_URL . '/auth/login.php');
        } else {
            $errors = $result['errors'];
        }
    }
}

$licenceClasses = ['B','C','D','E','CE','DE','A','A1'];
$languages      = ['English','Kiswahili','Arabic','French','Chinese','Portuguese','Other'];

$pageTitle = 'Owner Registration — DriveForHire';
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
    <style>
        .owner-reg-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 24px 80px rgba(0,0,0,0.35);
            max-width: 800px;
            width: 100%;
            margin: 0 auto;
        }
    </style>
</head>
<body class="driver-register-page">
<div class="owner-reg-card">
    <!-- Header -->
    <div class="driver-reg-header">
        <div class="d-flex align-items-center justify-content-between">
            <a href="<?= APP_URL ?>/" class="d-flex align-items-center gap-2 text-decoration-none">
                <div class="auth-logo-icon"><i class="fa-solid fa-car-side"></i></div>
                <span class="auth-logo-text">Drive<span class="accent">ForHire</span></span>
            </a>
            <div class="text-end text-white">
                <div class="fw-bold">Vehicle Owner registration</div>
                <div class="text-white-50 small" id="stepIndicator">Step 1 of 2</div>
            </div>
        </div>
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

    <form method="POST" enctype="multipart/form-data" id="ownerRegForm" novalidate>
        <?= Auth::csrfField() ?>

        <!-- SECTION 1: Account details -->
        <div class="reg-form-section active" id="section-0">
            <div class="section-header-reg">
                <h3><i class="fa-solid fa-user-tie me-2" style="color:#1a365d;"></i>Owner Profile & Account</h3>
                <p>Register your account to manage your fleet</p>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="full_name" class="form-control" value="<?= e(post('full_name')) ?>" required placeholder="Full legal name">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Phone Number *</label>
                    <input type="tel" name="phone" class="form-control" value="<?= e(post('phone')) ?>" placeholder="+255 7XX XXX XXX" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email Address *</label>
                    <input type="email" name="email" class="form-control" value="<?= e(post('email')) ?>" required placeholder="owner@email.com">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Username *</label>
                    <input type="text" name="username" class="form-control" value="<?= e(post('username')) ?>" required pattern="[a-zA-Z0-9_]+" placeholder="Username">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Password *</label>
                    <div class="position-relative">
                        <input type="password" name="password" id="ownerPw" class="form-control" required placeholder="Min 8 characters">
                        <button type="button" class="btn btn-link position-absolute end-0 top-50 translate-middle-y pe-3" onclick="togglePw('ownerPw', 'ownerPwIcon')" style="z-index:5;">
                            <i class="fa-solid fa-eye text-muted" id="ownerPwIcon"></i>
                        </button>
                    </div>
                    <div class="pw-strength-bar mt-1"><div class="pw-strength-fill" id="ownerPwStrength"></div></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Confirm Password *</label>
                    <input type="password" name="confirm_password" id="ownerPwCf" class="form-control" required placeholder="Repeat password">
                    <div class="small mt-1" id="ownerPwMatch"></div>
                </div>

                <div class="col-12 mt-4">
                    <div class="p-3 border rounded bg-light">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="is_driver" id="isDriverCheck" value="yes" onchange="toggleDriverSection()">
                            <label class="form-check-label fw-semibold" for="isDriverCheck">I would also like to register as a driver to drive my own vehicles</label>
                        </div>
                        <div class="small text-muted mt-1">If enabled, you will be prompted to fill out driver profiles and licenses on the next page.</div>
                    </div>
                </div>

                <div class="col-12" id="tcOwnerBlock">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="ownerAgree" required>
                        <label class="form-check-label small" for="ownerAgree">
                            I agree to the <a href="#">Terms & Conditions</a> and declare all information is accurate. *
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION 2: Driver Details (Hidden by default) -->
        <div class="reg-form-section" id="section-1">
            <div class="section-header-reg">
                <h3><i class="fa-solid fa-car me-2" style="color:#1a365d;"></i>Driver Details</h3>
                <p>Complete your driver application details</p>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Date of Birth *</label>
                    <input type="date" name="date_of_birth" id="dobInput" class="form-control" value="<?= e(post('date_of_birth')) ?>" max="<?= date('Y-m-d', strtotime('-21 years')) ?>">
                    <div class="form-text">Must be 21+ years old</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Gender *</label>
                    <select name="gender" id="genderInput" class="form-select">
                        <option value="">Select</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Nationality *</label>
                    <input type="text" name="nationality" id="nationalityInput" class="form-control" value="Tanzanian">
                </div>
                <div class="col-12">
                    <label class="form-label">Physical Address *</label>
                    <textarea name="physical_address" id="addressInput" class="form-control" rows="2" placeholder="Street, Ward, District, Region"></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">NIDA ID Number *</label>
                    <input type="text" name="nida_number" id="nidaInput" class="form-control" placeholder="ID number">
                </div>
                <div class="col-md-6">
                    <label class="form-label">NIDA Card Scan</label>
                    <input type="file" name="nida_card" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Passport Photo</label>
                    <input type="file" name="passport_photo" class="form-control" accept=".jpg,.jpeg,.png">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Police Clearance Certificate</label>
                    <input type="file" name="police_clearance" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                </div>

                <hr class="my-4">

                <div class="col-md-6">
                    <label class="form-label">Licence Number *</label>
                    <input type="text" name="licence_number" id="licenceInput" class="form-control" placeholder="Driving licence number">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Licence Class *</label>
                    <select name="licence_class" id="licenceClassInput" class="form-select">
                        <option value="">Select</option>
                        <?php foreach ($licenceClasses as $cls): ?>
                        <option value="<?= $cls ?>">Class <?= $cls ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Licence Expiry *</label>
                    <input type="date" name="licence_expiry" id="licenceExpiryInput" class="form-control" min="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Driving Licence Scan</label>
                    <input type="file" name="licence_file" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Years of Experience *</label>
                    <input type="number" name="years_experience" id="expInput" class="form-control" value="1" min="0">
                </div>

                <div class="col-12">
                    <label class="form-label">Languages Spoken (select at least one) *</label>
                    <div class="row g-2">
                        <?php foreach ($languages as $lang): ?>
                        <div class="col-md-3 col-6">
                            <div class="form-check border rounded p-2">
                                <input class="form-check-input lang-cb" type="checkbox" name="languages[]" value="<?= $lang ?>" id="lang_<?= md5($lang) ?>" <?= $lang==='Kiswahili'?'checked':'' ?>>
                                <label class="form-check-label small" for="lang_<?= md5($lang) ?>"><?= $lang ?></label>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <hr class="my-4">
                <h5>Emergency Contact</h5>
                <div class="col-md-4">
                    <label class="form-label">Contact Name *</label>
                    <input type="text" name="emergency_name" id="emNameInput" class="form-control" placeholder="Emergency contact name">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Relationship *</label>
                    <select name="emergency_relationship" id="emRelInput" class="form-select">
                        <option value="">Select</option>
                        <option value="Spouse">Spouse</option>
                        <option value="Parent">Parent</option>
                        <option value="Sibling">Sibling</option>
                        <option value="Friend">Friend</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Emergency Phone *</label>
                    <input type="tel" name="emergency_phone" id="emPhoneInput" class="form-control" placeholder="+255 7XX XXX XXX">
                </div>

                <div class="col-12 mt-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="driverAgreeCheck" required>
                        <label class="form-check-label small" for="driverAgreeCheck">
                            I declare that I am medically fit to drive and agree to the driver terms of service. *
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- Navigation -->
        <div class="reg-nav-buttons">
            <button type="button" class="btn btn-outline-secondary" id="prevBtn" onclick="prevStep()" style="display:none;">
                <i class="fa-solid fa-arrow-left me-2"></i>Previous
            </button>
            <div class="ms-auto d-flex gap-2">
                <button type="button" class="btn btn-primary" id="nextBtn" onclick="nextStep()">
                    Next <i class="fa-solid fa-arrow-right ms-2"></i>
                </button>
                <button type="submit" class="btn btn-success" id="submitBtn" style="display:none;">
                    <i class="fa-solid fa-paper-plane me-2"></i>Submit Application
                </button>
            </div>
        </div>
    </form>

    <div class="p-3 border-top text-center">
        <small class="text-muted">Already have an account? <a href="<?= APP_URL ?>/auth/login.php">Sign in</a> | Customer? <a href="<?= APP_URL ?>/auth/register.php">Register here</a></small>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
let currentStep = 0;

function toggleDriverSection() {
    const isDriver = document.getElementById('isDriverCheck').checked;
    const nextBtn = document.getElementById('nextBtn');
    const submitBtn = document.getElementById('submitBtn');
    const stepInd = document.getElementById('stepIndicator');
    const tcBlock = document.getElementById('tcOwnerBlock');

    if (isDriver) {
        stepInd.textContent = "Step 1 of 2";
        nextBtn.style.display = "";
        submitBtn.style.display = "none";
        tcBlock.style.display = "none";
        document.getElementById('ownerAgree').required = false;
        
        // Mark driver inputs as required
        setDriverRequired(true);
    } else {
        stepInd.textContent = "Step 1 of 1";
        nextBtn.style.display = "none";
        submitBtn.style.display = "";
        tcBlock.style.display = "";
        document.getElementById('ownerAgree').required = true;

        // Mark driver inputs as not required
        setDriverRequired(false);
    }
}

function setDriverRequired(req) {
    const fields = ['dobInput', 'genderInput', 'nationalityInput', 'addressInput', 'nidaInput', 'licenceInput', 'licenceClassInput', 'licenceExpiryInput', 'expInput', 'emNameInput', 'emRelInput', 'emPhoneInput', 'driverAgreeCheck'];
    fields.forEach(fid => {
        const el = document.getElementById(fid);
        if (el) el.required = req;
    });
}

function nextStep() {
    if (!validateSection(0)) return;
    document.getElementById('section-0').classList.remove('active');
    document.getElementById('section-1').classList.add('active');
    document.getElementById('prevBtn').style.display = "";
    document.getElementById('nextBtn').style.display = "none";
    document.getElementById('submitBtn').style.display = "";
    document.getElementById('stepIndicator').textContent = "Step 2 of 2";
    currentStep = 1;
    window.scrollTo({top:0, behavior:'smooth'});
}

function prevStep() {
    document.getElementById('section-1').classList.remove('active');
    document.getElementById('section-0').classList.add('active');
    document.getElementById('prevBtn').style.display = "none";
    document.getElementById('nextBtn').style.display = "";
    document.getElementById('submitBtn').style.display = "none";
    document.getElementById('stepIndicator').textContent = "Step 1 of 2";
    currentStep = 0;
    window.scrollTo({top:0, behavior:'smooth'});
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

function togglePw(id, iconId) {
    const pw = document.getElementById(id);
    const ic = document.getElementById(iconId);
    pw.type = pw.type === 'password' ? 'text' : 'password';
    ic.className = 'fa-solid fa-eye' + (pw.type === 'text' ? '-slash' : '');
}

// Password strength & match check
document.getElementById('ownerPw').addEventListener('input', function() {
    const val = this.value;
    const bar = document.getElementById('ownerPwStrength');
    let score = 0;
    if (val.length >= 8) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    bar.className = 'pw-strength-fill ' + ['','weak','fair','good','strong'][score];
    checkPwMatch();
});
document.getElementById('ownerPwCf').addEventListener('input', checkPwMatch);

function checkPwMatch() {
    const pw = document.getElementById('ownerPw').value;
    const cf = document.getElementById('ownerPwCf').value;
    const matchEl = document.getElementById('ownerPwMatch');
    if (!cf) { matchEl.textContent = ''; return; }
    matchEl.textContent = pw === cf ? '✓ Passwords match' : '✗ Passwords do not match';
    matchEl.style.color = pw === cf ? '#059669' : '#dc2626';
}

// Initial switch check call
toggleDriverSection();

document.getElementById('ownerRegForm').addEventListener('submit', function(e) {
    const pw = document.getElementById('ownerPw').value;
    const cf = document.getElementById('ownerPwCf').value;
    if (pw !== cf) { e.preventDefault(); alert('Passwords do not match.'); return; }
    
    const isDriver = document.getElementById('isDriverCheck').checked;
    if (isDriver) {
        if (!validateSection(1)) { e.preventDefault(); return; }
    } else {
        if (!validateSection(0)) { e.preventDefault(); return; }
    }

    const btn = document.getElementById('submitBtn');
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Submitting Application...';
    btn.disabled = true;
});
</script>
</body>
</html>
