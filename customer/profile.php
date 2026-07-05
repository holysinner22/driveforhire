<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

Auth::requireRole('customer');

$userId = Auth::id();
$user   = Auth::user();

$profileError = '';
$profileSuccess = false;
$passwordError = '';
$passwordSuccess = false;

if (isPost()) {
    $action = post('action', '');
    
    if ($action === 'update_profile') {
        $data = [
            'full_name'    => Security::clean(post('full_name')),
            'phone'         => Security::clean(post('phone')),
            'organization'  => Security::clean(post('organization')),
            'address'       => Security::clean(post('address')),
            'notify_email'  => post('notify_email') !== null ? 1 : 0
        ];
        
        $result = CustomerController::updateProfile($userId, $data);
        if ($result['success']) {
            $profileSuccess = true;
            flash('Profile updated successfully.', 'success');
            redirect(APP_URL . '/customer/profile.php');
        } else {
            $profileError = implode(' ', $result['errors']);
        }
    } elseif ($action === 'change_password') {
        $current = post('current_password');
        $newPw   = post('new_password');
        $confirm = post('confirm_password');
        
        $result = CustomerController::changePassword($userId, $current, $newPw, $confirm);
        if ($result['success']) {
            $passwordSuccess = true;
            flash('Password changed successfully.', 'success');
            redirect(APP_URL . '/customer/profile.php');
        } else {
            $passwordError = implode(' ', $result['errors']);
        }
    }
}

$activePage = 'profile';
$pageTitle  = 'My Profile — DriveForHire';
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
                <h1 class="h5 mb-0 fw-bold">My Profile</h1>
                <small class="text-muted">Manage your personal info and security settings</small>
            </div>
        </header>

        <div class="admin-content">
            <?= renderFlash() ?>

            <div class="row g-4">
                <!-- Profile Settings -->
                <div class="col-lg-8">
                    <div class="p-4 rounded-xl border bg-white shadow-sm mb-4">
                        <h5 class="fw-bold mb-4 text-navy"><i class="fa-solid fa-user-gear me-2"></i>Personal Details</h5>
                        
                        <?php if ($profileError): ?>
                        <div class="alert alert-danger"><?= e($profileError) ?></div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="update_profile">
                            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                            
                            <div class="d-flex align-items-center gap-4 mb-4 flex-wrap">
                                <div class="profile-pic-container position-relative" style="width: 100px; height: 100px;">
                                    <?php if (!empty($user['profile_pic'])): ?>
                                    <img src="<?= APP_URL ?>/<?= e($user['profile_pic']) ?>" alt="Profile" class="w-100 h-100 rounded-circle object-fit-cover border">
                                    <?php else: ?>
                                    <div class="w-100 h-100 rounded-circle bg-navy text-white d-flex align-items-center justify-content-center border" style="font-size: 36px; background:#1a365d;">
                                        <?= strtoupper(substr($user['full_name'] ?? $user['username'], 0, 1)) ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <label class="form-label fw-bold">Profile Image</label>
                                    <input type="file" name="profile_pic" class="form-control form-control-sm" accept="image/*">
                                    <small class="text-muted">Max size: 2MB. Allowed: JPG, PNG, JPEG</small>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Username</label>
                                        <input type="text" class="form-control" value="<?= e($user['username']) ?>" disabled>
                                        <small class="text-muted">Username cannot be changed</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                                        <small class="text-muted">Contact support to change email</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Full Name *</label>
                                        <input type="text" name="full_name" class="form-control" required value="<?= e($user['full_name'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Phone Number *</label>
                                        <input type="text" name="phone" class="form-control" required value="<?= e($user['phone'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="mb-3">
                                        <label class="form-label">Organization / Company Name (Optional)</label>
                                        <input type="text" name="organization" class="form-control" value="<?= e($user['organization'] ?? '') ?>" placeholder="e.g. Karibu NGO, TZ Corp">
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="mb-3">
                                        <label class="form-label">Physical Address</label>
                                        <textarea name="address" class="form-control" rows="3" placeholder="Enter physical/billing address..."><?= e($user['address'] ?? '') ?></textarea>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" name="notify_email" id="notifyEmail" value="1" <?= ($user['notify_email'] ?? 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-semibold" for="notifyEmail">Email Notifications</label>
                                        <div class="text-muted small">Receive invoices, confirmation, and status updates via email</div>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-navy text-white mt-4" style="background:#1a365d;">
                                <i class="fa-solid fa-save me-1"></i>Save Changes
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Password and Security Settings -->
                <div class="col-lg-4">
                    <div class="p-4 rounded-xl border bg-white shadow-sm mb-4">
                        <h5 class="fw-bold mb-4 text-navy"><i class="fa-solid fa-shield-halved me-2"></i>Change Password</h5>
                        
                        <?php if ($passwordError): ?>
                        <div class="alert alert-danger small"><?= e($passwordError) ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <input type="hidden" name="action" value="change_password">
                            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                            
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Current Password</label>
                                <input type="password" name="current_password" class="form-control form-control-sm" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">New Password</label>
                                <input type="password" name="new_password" class="form-control form-control-sm" required minlength="8">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control form-control-sm" required minlength="8">
                            </div>
                            
                            <button type="submit" class="btn btn-warning btn-sm w-100 text-dark fw-bold mt-2">
                                <i class="fa-solid fa-key me-1"></i>Update Password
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
