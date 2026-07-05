<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AuthController.php';

if (Auth::check()) redirect(Auth::getDashboard());

$token = get('token', '');
$error = '';
$success = false;
$validToken = false;

if (!empty($token)) {
    $resetData = Auth::validateResetToken($token);
    if ($resetData) {
        $validToken = true;
    } else {
        $error = 'Your password reset link is invalid or has expired. Please request a new one.';
    }
} else {
    $error = 'No token provided. Please use the link sent to your email.';
}

if ($validToken && isPost()) {
    $password = post('password');
    $confirm  = post('confirm_password');

    $result = AuthController::resetPassword($token, $password, $confirm);
    if ($result['success']) {
        $success = true;
    } else {
        $error = implode(' ', $result['errors']);
    }
}

$pageTitle = 'Reset Password — DriveForHire';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/auth.css" rel="stylesheet">
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <a href="<?= APP_URL ?>/" class="auth-logo">
                <div class="auth-logo-icon"><i class="fa-solid fa-car-side"></i></div>
                <span class="auth-logo-text">Drive<span class="accent">ForHire</span></span>
            </a>
            <p class="auth-subtitle mt-2">Create New Password</p>
        </div>
        <div class="auth-body">
            <?php if ($success): ?>
            <div class="text-center py-2">
                <i class="fa-solid fa-circle-check fa-4x mb-3 d-block" style="color:#059669;"></i>
                <h3 class="fw-bold">Password Reset</h3>
                <p class="text-muted">Your password has been successfully updated. You can now log in with your new password.</p>
                <a href="<?= APP_URL ?>/auth/login.php" class="btn-auth mt-3">
                    <i class="fa-solid fa-sign-in me-2"></i>Go to Login
                </a>
            </div>
            <?php else: ?>
            <h2 class="auth-title">Reset Password</h2>
            <p class="auth-desc">Choose a strong password containing letters, numbers, and symbols.</p>

            <?php if ($error): ?>
            <div class="alert auth-alert alert-danger"><i class="fa-solid fa-circle-xmark me-2"></i><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($validToken): ?>
            <form method="POST">
                <div class="auth-input-group mb-3">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <input type="password" name="password" class="form-control" placeholder="New Password" required minlength="8" autofocus>
                </div>
                <div class="auth-input-group mb-3">
                    <i class="fa-solid fa-lock-open input-icon"></i>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Confirm Password" required minlength="8">
                </div>
                <button type="submit" class="btn-auth mt-2">
                    <i class="fa-solid fa-save me-2"></i>Reset Password
                </button>
            </form>
            <?php else: ?>
            <div class="text-center mt-3">
                <a href="<?= APP_URL ?>/auth/forgot-password.php" class="btn-auth">
                    <i class="fa-solid fa-paper-plane me-2"></i>Request New Link
                </a>
            </div>
            <?php endif; ?>

            <?php endif; ?>
        </div>
        <div class="auth-footer">
            Back to <a href="<?= APP_URL ?>/auth/login.php">Sign in</a>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
