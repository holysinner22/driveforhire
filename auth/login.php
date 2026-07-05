<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AuthController.php';

if (Auth::check()) redirect(Auth::getDashboard());

$error = '';
$flash = getFlash();

if (isPost()) {
    $token = post('csrf_token');
    if (!Auth::verifyCsrf($token)) {
        $error = 'Invalid request. Please try again.';
    } else {
        $result = Auth::login(
            Security::clean(post('identifier')),
            post('password'),
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        );
        if ($result['success']) {
            $intended = $_SESSION['intended'] ?? null;
            unset($_SESSION['intended']);
            redirect($intended ?: Auth::getDashboard($result['role']));
        } else {
            $error = $result['message'];
        }
    }
}

$pageTitle = 'Login — DriveForHire';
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
    <div class="auth-card">
        <!-- Header -->
        <div class="auth-header">
            <a href="<?= APP_URL ?>/" class="auth-logo">
                <div class="auth-logo-icon"><i class="fa-solid fa-car-side"></i></div>
                <span class="auth-logo-text">Drive<span class="accent">ForHire</span></span>
            </a>
            <p class="auth-subtitle mt-2">Executive Transport Management System</p>
        </div>

        <!-- Body -->
        <div class="auth-body">
            <h2 class="auth-title">Welcome back</h2>
            <p class="auth-desc">Sign in to your account to continue</p>

            <?php if ($flash): ?>
            <div class="alert auth-alert alert-<?= e($flash['type']) ?> d-flex align-items-center gap-2">
                <i class="fa-solid fa-<?= $flash['type']==='success' ? 'circle-check' : 'triangle-exclamation' ?>"></i>
                <?= e($flash['message']) ?>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert auth-alert alert-danger d-flex align-items-center gap-2">
                <i class="fa-solid fa-circle-xmark"></i> <?= e($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" id="loginForm" novalidate>
                <?= Auth::csrfField() ?>

                <div class="auth-input-group">
                    <i class="fa-solid fa-user input-icon"></i>
                    <input type="text" name="identifier" id="identifier"
                           class="form-control" placeholder="Username or email"
                           value="<?= e(post('identifier')) ?>" required autofocus>
                </div>

                <div class="auth-input-group">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <input type="password" name="password" id="password"
                           class="form-control" placeholder="Password" required>
                    <button type="button" class="toggle-pw" id="togglePw" aria-label="Toggle password">
                        <i class="fa-solid fa-eye" id="pwIcon"></i>
                    </button>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label small" for="remember">Remember me</label>
                    </div>
                    <a href="<?= APP_URL ?>/auth/forgot-password.php" class="small text-primary">Forgot password?</a>
                </div>

                <button type="submit" class="btn-auth" id="loginBtn">
                    <i class="fa-solid fa-right-to-bracket"></i> Sign In
                </button>
            </form>

            <div class="auth-divider"><span>or sign in as</span></div>

            <div class="d-grid gap-2">
                <a href="<?= APP_URL ?>/auth/login.php" onclick="prefill('admin','Admin@123')" class="btn btn-sm btn-outline-secondary">
                    <i class="fa-solid fa-user-shield me-2"></i>Demo: Admin
                </a>
                <div class="row g-2">
                    <div class="col-6">
                        <a href="#" onclick="prefill('customer1','Customer@123')" class="btn btn-sm btn-outline-secondary w-100">
                            <i class="fa-solid fa-user me-1"></i>Demo Customer
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="#" onclick="prefill('driver_mwamba','Driver@123')" class="btn btn-sm btn-outline-secondary w-100">
                            <i class="fa-solid fa-id-badge me-1"></i>Demo Driver
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="auth-footer">
            Don't have an account? <a href="<?= APP_URL ?>/auth/register.php">Create one free</a>
            <br><small class="text-muted mt-1 d-block">Driver? <a href="<?= APP_URL ?>/auth/driver-register.php">Apply here</a> | Vehicle Owner? <a href="<?= APP_URL ?>/auth/owner-register.php">Register here</a></small>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Password toggle
document.getElementById('togglePw').addEventListener('click', function() {
    const pw = document.getElementById('password');
    const icon = document.getElementById('pwIcon');
    if (pw.type === 'password') { pw.type = 'text'; icon.className = 'fa-solid fa-eye-slash'; }
    else { pw.type = 'password'; icon.className = 'fa-solid fa-eye'; }
});

// Demo prefill
function prefill(user, pass) {
    document.getElementById('identifier').value = user;
    document.getElementById('password').value = pass;
}

// Loading state
document.getElementById('loginForm').addEventListener('submit', function() {
    const btn = document.getElementById('loginBtn');
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Signing In...';
    btn.disabled = true;
});
</script>
</body>
</html>
