<?php
/**
 * Public-facing shared header
 * @var string $pageTitle
 * @var string $pageDesc
 */
if (!isset($pageTitle)) $pageTitle = 'DriveForHire — Executive Transport';
if (!isset($pageDesc))  $pageDesc  = 'Premier executive transport booking service in Dar es Salaam. Driver Only, Vehicle Only, or Driver + Vehicle packages.';
$appUrl     = APP_URL;
$isLoggedIn = Auth::check();
$userRole   = Auth::role();
$unreadCount = $isLoggedIn ? Notification::getUnreadCount(Auth::id()) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDesc) ?>">
    <meta name="keywords" content="executive transport, driver hire, vehicle hire, Dar es Salaam, Tanzania, VIP transport, corporate transport">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDesc) ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= $appUrl ?>">
    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts: Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= $appUrl ?>/assets/css/style.css" rel="stylesheet">
    <link rel="icon" href="<?= $appUrl ?>/assets/images/favicon.ico" type="image/x-icon">
</head>
<body>

<!-- ── Navigation ──────────────────────────────────────────────────────────── -->
<nav class="navbar navbar-expand-lg navbar-dark dfh-navbar sticky-top" id="mainNav">
    <div class="container">
        <a class="navbar-brand dfh-logo" href="<?= $appUrl ?>/">
            <span class="logo-icon"><i class="fa-solid fa-car-side"></i></span>
            <span class="logo-text">Drive<span class="logo-accent">ForHire</span></span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
            <i class="fa-solid fa-bars"></i>
        </button>
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="<?= $appUrl ?>/#services">Services</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= $appUrl ?>/#fleet">Our Fleet</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= $appUrl ?>/#drivers">Drivers</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= $appUrl ?>/#how-it-works">How It Works</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= $appUrl ?>/#contact">Contact</a></li>
            </ul>
            <div class="d-flex align-items-center gap-3">
                <?php if ($isLoggedIn): ?>
                    <!-- Notification Bell -->
                    <div class="dropdown">
                        <button class="btn btn-link text-white p-0 position-relative" data-bs-toggle="dropdown" id="notifBell">
                            <i class="fa-solid fa-bell fa-lg"></i>
                            <?php if ($unreadCount > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:10px;"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end notif-dropdown p-0" style="width:340px;max-height:400px;overflow-y:auto;">
                            <div class="p-3 border-bottom d-flex justify-content-between align-items-center" style="background:#1a365d;color:#d4af37;">
                                <strong><i class="fa-solid fa-bell me-2"></i>Notifications</strong>
                                <a href="#" class="text-white text-decoration-none small" id="markAllRead">Mark all read</a>
                            </div>
                            <div id="notifList">
                                <?php
                                $notifs = Notification::getUnread(Auth::id(), 5);
                                if ($notifs):
                                    foreach ($notifs as $n): ?>
                                    <a href="#" class="dropdown-item notif-item py-2 px-3 border-bottom <?= $n['is_read'] ? '' : 'bg-light' ?>" data-id="<?= $n['id'] ?>">
                                        <div class="d-flex gap-2">
                                            <span class="notif-dot bg-<?= e($n['type']) ?> rounded-circle flex-shrink-0 mt-1" style="width:8px;height:8px;"></span>
                                            <div>
                                                <div class="fw-semibold small"><?= e($n['title']) ?></div>
                                                <div class="text-muted" style="font-size:12px;"><?= $n['message'] ?></div>
                                                <div class="text-muted" style="font-size:11px;"><?= timeAgo($n['created_at']) ?></div>
                                            </div>
                                        </div>
                                    </a>
                                    <?php endforeach;
                                else: ?>
                                    <div class="text-center text-muted py-4 small"><i class="fa-solid fa-check-circle text-success me-1"></i>All caught up!</div>
                                <?php endif; ?>
                            </div>
                            <div class="p-2 text-center border-top">
                                <a href="<?= $appUrl ?>/<?= $userRole ?>/notifications.php" class="small text-primary">View all notifications</a>
                            </div>
                        </div>
                    </div>
                    <!-- User Menu -->
                    <div class="dropdown">
                        <button class="btn btn-outline-warning btn-sm d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                            <?= profilePic($_SESSION['profile_pic']??null, $_SESSION['full_name']??'U', 28) ?>
                            <span class="d-none d-md-inline"><?= e($_SESSION['full_name']??'User') ?></span>
                            <i class="fa-solid fa-chevron-down fa-xs"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= Auth::getDashboard() ?>"><i class="fa-solid fa-gauge-high me-2 text-primary"></i>Dashboard</a></li>
                            <li><a class="dropdown-item" href="<?= $appUrl ?>/<?= $userRole ?>/profile.php"><i class="fa-solid fa-user me-2 text-info"></i>My Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= $appUrl ?>/auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?= $appUrl ?>/auth/login.php" class="btn btn-outline-warning btn-sm">
                        <i class="fa-solid fa-right-to-bracket me-1"></i>Login
                    </a>
                    <a href="<?= $appUrl ?>/auth/register.php" class="btn btn-warning btn-sm text-dark fw-semibold">
                        <i class="fa-solid fa-user-plus me-1"></i>Register
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
