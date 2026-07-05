<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AuthController.php';

if (Auth::check()) redirect(Auth::getDashboard());

$error = '';
$success = false;

if (isPost()) {
    $email = Security::sanitizeEmail(post('email'));
    if (Security::validateEmail($email)) {
        AuthController::forgotPassword($email);
        // Always show success (don't reveal if email exists)
        $success = true;
    } else {
        $error = 'Please enter a valid email address.';
    }
}

$pageTitle = 'Forgot Password — DriveForHire';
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
            <p class="auth-subtitle mt-2">Password Recovery</p>
        </div>
        <div class="auth-body">
            <?php if ($success): ?>
            <div class="text-center py-2">
                <i class="fa-solid fa-envelope-circle-check fa-4x mb-3 d-block" style="color:#059669;"></i>
                <h3 class="fw-bold">Check Your Email</h3>
                <p class="text-muted">If your email is registered, you'll receive a password reset link within a few minutes. Check your spam folder if you don't see it.</p>
                <a href="<?= APP_URL ?>/auth/login.php" class="btn-auth mt-3">
                    <i class="fa-solid fa-arrow-left me-2"></i>Back to Login
                </a>
            </div>
            <?php else: ?>
            <h2 class="auth-title">Forgot Password?</h2>
            <p class="auth-desc">Enter your email address and we'll send you a reset link</p>
            <?php if ($error): ?>
            <div class="alert auth-alert alert-danger"><i class="fa-solid fa-circle-xmark me-2"></i><?= e($error) ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="auth-input-group">
                    <i class="fa-solid fa-envelope input-icon"></i>
                    <input type="email" name="email" class="form-control" placeholder="your@email.com" value="<?= e(post('email')) ?>" required autofocus>
                </div>
                <button type="submit" class="btn-auth mt-2">
                    <i class="fa-solid fa-paper-plane me-2"></i>Send Reset Link
                </button>
            </form>
            <?php endif; ?>
        </div>
        <div class="auth-footer">
            Remember your password? <a href="<?= APP_URL ?>/auth/login.php">Sign in</a>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
