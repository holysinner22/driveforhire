<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AuthController.php';

if (Auth::check()) redirect(Auth::getDashboard());

$errors = [];
$success = false;

if (isPost()) {
    $token = post('csrf_token');
    if (!Auth::verifyCsrf($token)) {
        $errors[] = 'Invalid request. Please refresh and try again.';
    } else {
        $result = AuthController::register();
        if ($result['success']) {
            flash('Account created! Please log in.', 'success');
            redirect(APP_URL . '/auth/login.php');
        } else {
            $errors = $result['errors'];
        }
    }
}

$pageTitle = 'Register — DriveForHire';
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
<div class="auth-page">
    <div class="auth-card" style="max-width:520px;">
        <div class="auth-header">
            <a href="<?= APP_URL ?>/" class="auth-logo">
                <div class="auth-logo-icon"><i class="fa-solid fa-car-side"></i></div>
                <span class="auth-logo-text">Drive<span class="accent">ForHire</span></span>
            </a>
            <p class="auth-subtitle mt-2">Create Your Customer Account</p>
        </div>

        <div class="auth-body">
            <h2 class="auth-title">Create Account</h2>
            <p class="auth-desc">Join DriveForHire and book executive transport today</p>

            <?php if ($errors): ?>
            <div class="alert auth-alert alert-danger">
                <div class="fw-semibold mb-1"><i class="fa-solid fa-circle-xmark me-1"></i>Please fix the following:</div>
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $e_): ?><li class="small"><?= Security::escape($e_) ?></li><?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <form method="POST" id="registerForm" novalidate>
                <?= Auth::csrfField() ?>

                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Full Name *</label>
                        <div class="auth-input-group" style="margin-bottom:0;">
                            <i class="fa-solid fa-user input-icon"></i>
                            <input type="text" name="full_name" class="form-control" placeholder="Your full name"
                                   value="<?= e(post('full_name')) ?>" required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Username *</label>
                        <div class="auth-input-group" style="margin-bottom:0;">
                            <i class="fa-solid fa-at input-icon"></i>
                            <input type="text" name="username" class="form-control" placeholder="username"
                                   value="<?= e(post('username')) ?>" required pattern="[a-zA-Z0-9_]+">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Phone Number *</label>
                        <div class="auth-input-group" style="margin-bottom:0;">
                            <i class="fa-solid fa-phone input-icon"></i>
                            <input type="tel" name="phone" class="form-control" placeholder="+255 7XX XXX XXX"
                                   value="<?= e(post('phone')) ?>" required>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Email Address *</label>
                        <div class="auth-input-group" style="margin-bottom:0;">
                            <i class="fa-solid fa-envelope input-icon"></i>
                            <input type="email" name="email" class="form-control" placeholder="your@email.com"
                                   value="<?= e(post('email')) ?>" required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Password *</label>
                        <div class="auth-input-group" style="margin-bottom:0;">
                            <i class="fa-solid fa-lock input-icon"></i>
                            <input type="password" name="password" id="regPassword" class="form-control"
                                   placeholder="Min 8 characters" required>
                            <button type="button" class="toggle-pw" id="toggleRegPw">
                                <i class="fa-solid fa-eye" id="regPwIcon"></i>
                            </button>
                        </div>
                        <div class="pw-strength-bar"><div class="pw-strength-fill" id="pwStrength"></div></div>
                        <div class="pw-strength-text text-muted" id="pwStrengthText"></div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Confirm Password *</label>
                        <div class="auth-input-group" style="margin-bottom:0;">
                            <i class="fa-solid fa-lock input-icon"></i>
                            <input type="password" name="confirm_password" id="regConfirm" class="form-control"
                                   placeholder="Repeat password" required>
                        </div>
                        <div class="small mt-1" id="confirmMatch"></div>
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="agreeTerms" required>
                            <label class="form-check-label small" for="agreeTerms">
                                I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
                            </label>
                        </div>
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn-auth" id="regBtn">
                            <i class="fa-solid fa-user-plus"></i> Create Account
                        </button>
                    </div>
                </div>
            </form>

            <p class="small text-muted text-center mt-3 mb-0">
                <i class="fa-solid fa-shield-halved text-success me-1"></i>
                Your data is protected with enterprise-grade security
            </p>
        </div>

        <div class="auth-footer">
            Already have an account? <a href="<?= APP_URL ?>/auth/login.php">Sign In</a>
            <br><small class="text-muted mt-1 d-block">Applying as a driver? <a href="<?= APP_URL ?>/auth/driver-register.php">Register here</a> | Vehicle Owner? <a href="<?= APP_URL ?>/auth/owner-register.php">Register here</a></small>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Password toggle
document.getElementById('toggleRegPw').addEventListener('click', function() {
    const pw = document.getElementById('regPassword');
    const icon = document.getElementById('regPwIcon');
    pw.type = pw.type === 'password' ? 'text' : 'password';
    icon.className = 'fa-solid fa-eye' + (pw.type === 'text' ? '-slash' : '');
});

// Password strength meter
document.getElementById('regPassword').addEventListener('input', function() {
    const val = this.value;
    const bar = document.getElementById('pwStrength');
    const txt = document.getElementById('pwStrengthText');
    let score = 0;
    if (val.length >= 8) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const levels = [{cls:'weak',label:'Weak'},{cls:'fair',label:'Fair'},{cls:'good',label:'Good'},{cls:'strong',label:'Strong'}];
    bar.className = 'pw-strength-fill ' + (score > 0 ? levels[score-1].cls : '');
    txt.textContent = score > 0 ? levels[score-1].label : '';
    txt.style.color = ['','#dc2626','#d97706','#0284c7','#059669'][score];
    checkConfirm();
});

// Confirm match
function checkConfirm() {
    const pw = document.getElementById('regPassword').value;
    const cf = document.getElementById('regConfirm').value;
    const el = document.getElementById('confirmMatch');
    if (!cf) { el.textContent = ''; return; }
    el.textContent = pw === cf ? '✓ Passwords match' : '✗ Passwords do not match';
    el.style.color = pw === cf ? '#059669' : '#dc2626';
}
document.getElementById('regConfirm').addEventListener('input', checkConfirm);

// Loading state
document.getElementById('registerForm').addEventListener('submit', function(e) {
    const pw = document.getElementById('regPassword').value;
    const cf = document.getElementById('regConfirm').value;
    const agreed = document.getElementById('agreeTerms').checked;
    if (pw !== cf) { e.preventDefault(); alert('Passwords do not match.'); return; }
    if (!agreed) { e.preventDefault(); alert('Please agree to the terms.'); return; }
    const btn = document.getElementById('regBtn');
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating Account...';
    btn.disabled = true;
});
</script>
</body>
</html>
