<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/DriverController.php';

Auth::requireRole('driver');

$userId = Auth::id();
$driver = DriverController::getDriverByUserId($userId);

if (!$driver) {
    flash('Driver profile not found.', 'danger');
    redirect(APP_URL . '/auth/login.php');
}

$driverId = $driver['id'];
$errors = [];
$success = false;

// Fetch documents
$documents = db()->fetchAll("SELECT * FROM driver_documents WHERE driver_id=?", [$driverId]);
$docsMap = [];
foreach ($documents as $doc) {
    $docsMap[$doc['document_type']] = $doc;
}

// Fetch experience and emergency contact
$experience = db()->fetchOne("SELECT * FROM driver_experience WHERE driver_id=?", [$driverId]) ?: [];
$emergency  = db()->fetchOne("SELECT * FROM driver_emergency_contact WHERE driver_id=?", [$driverId]) ?: [];

if (isPost()) {
    $action = post('action', '');
    
    if ($action === 'update_profile') {
        $data = [
            'full_name'   => Security::clean(post('full_name')),
            'phone'       => Security::clean(post('phone')),
            'address'     => Security::clean(post('address')),
            'nationality' => Security::clean(post('nationality'))
        ];
        
        $result = DriverController::updateProfile($driverId, $userId, $data);
        if ($result['success']) {
            flash('Profile updated successfully.', 'success');
            redirect(APP_URL . '/driver/profile.php');
        } else {
            $errors = $result['errors'];
        }
    } elseif ($action === 'upload_doc') {
        $docType = Security::clean(post('document_type'));
        $docNo   = Security::clean(post('document_number',''));
        $expiry  = post('expiry_date','');
        
        if (empty($_FILES['doc_file']['tmp_name'])) {
            $errors[] = 'Please select a file to upload.';
        } else {
            $fileErr = Security::validateUpload($_FILES['doc_file'], ALLOWED_DOC_TYPES);
            if ($fileErr) {
                $errors = array_merge($errors, $fileErr);
            } else {
                $filePath = Security::moveUpload($_FILES['doc_file'], 'driver-docs', $docType . '_' . $driverId);
                if ($filePath) {
                    // Check if already exists
                    $existingDoc = db()->fetchOne("SELECT id FROM driver_documents WHERE driver_id=? AND document_type=?", [$driverId, $docType]);
                    if ($existingDoc) {
                        db()->execute(
                            "UPDATE driver_documents SET document_number=?, file_path=?, expiry_date=?, status='pending', verified_by=NULL, verified_at=NULL, notes=NULL WHERE id=?",
                            [$docNo ?: null, $filePath, $expiry ?: null, $existingDoc['id']]
                        );
                    } else {
                        db()->execute(
                            "INSERT INTO driver_documents (driver_id, document_type, document_number, file_path, expiry_date, status) VALUES (?,?,?,?,?, 'pending')",
                            [$driverId, $docType, $docNo ?: null, $filePath, $expiry ?: null]
                        );
                    }
                    flash(ucfirst($docType) . ' uploaded and queued for verification.', 'success');
                    redirect(APP_URL . '/driver/profile.php');
                } else {
                    $errors[] = 'File upload failed.';
                }
            }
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
    <?php require_once __DIR__ . '/../includes/driver-sidebar.php'; ?>
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="btn btn-link text-dark p-0 me-3 d-lg-none" onclick="document.getElementById('driverSidebar').classList.toggle('open');document.getElementById('drvrSidebarOverlay').classList.toggle('active');">
                <i class="fa-solid fa-bars fa-lg"></i>
            </button>
            <div class="topbar-title">
                <h1 class="h5 mb-0 fw-bold">Driver Profile</h1>
                <small class="text-muted">Manage your personal credentials and compliance documents</small>
            </div>
        </header>

        <div class="admin-content">
            <?= renderFlash() ?>
            
            <?php if ($errors): ?>
            <div class="alert alert-danger"><?= implode(' ', $errors) ?></div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Personal details form -->
                <div class="col-lg-7">
                    <div class="p-4 rounded-xl border bg-white shadow-sm mb-4">
                        <h5 class="fw-bold mb-4 text-navy"><i class="fa-solid fa-user-tie me-2"></i>Personal Information</h5>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="update_profile">
                            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                            
                            <div class="d-flex align-items-center gap-4 mb-4 flex-wrap">
                                <div class="profile-pic-container position-relative" style="width: 100px; height: 100px;">
                                    <?php if (!empty($driver['profile_pic'])): ?>
                                    <img src="<?= APP_URL ?>/<?= e($driver['profile_pic']) ?>" alt="Profile" class="w-100 h-100 rounded-circle object-fit-cover border">
                                    <?php else: ?>
                                    <div class="w-100 h-100 rounded-circle bg-navy text-white d-flex align-items-center justify-content-center border" style="font-size: 36px; background:#1a365d;">
                                        <?= strtoupper(substr($driver['full_name'], 0, 1)) ?>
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
                                        <label class="form-label">Full Name *</label>
                                        <input type="text" name="full_name" class="form-control" required value="<?= e($driver['full_name']) ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Phone Number *</label>
                                        <input type="text" name="phone" class="form-control" required value="<?= e($driver['phone']) ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Nationality</label>
                                        <input type="text" name="nationality" class="form-control" value="<?= e($driver['nationality'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Gender</label>
                                        <input type="text" class="form-control" value="<?= e(ucfirst($driver['gender'])) ?>" disabled>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="mb-3">
                                        <label class="form-label">Physical Address</label>
                                        <textarea name="address" class="form-control" rows="3"><?= e($driver['address'] ?? '') ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-navy text-white" style="background:#1a365d;">
                                <i class="fa-solid fa-save me-1"></i>Save Details
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Document verification and upload side column -->
                <div class="col-lg-5">
                    <!-- Verification Badge -->
                    <div class="p-4 rounded-xl border bg-white shadow-sm mb-4 text-center">
                        <div class="mb-3">
                            <?php if ($driver['status'] === 'approved'): ?>
                            <i class="fa-solid fa-circle-check fa-4x text-success"></i>
                            <h4 class="fw-bold text-success mt-2">Verified Professional</h4>
                            <p class="small text-muted mb-0">Your profile is verified and you are eligible to accept bookings.</p>
                            <?php else: ?>
                            <i class="fa-solid fa-spinner fa-spin fa-4x text-warning"></i>
                            <h4 class="fw-bold text-warning mt-2">Pending Approval</h4>
                            <p class="small text-muted mb-0">Your verification documents are being reviewed by administrative personnel.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Documents List -->
                    <div class="p-4 rounded-xl border bg-white shadow-sm mb-4">
                        <h5 class="fw-bold mb-4 text-navy"><i class="fa-solid fa-file-shield me-2"></i>My Documents</h5>
                        
                        <?php
                        $supportedDocs = [
                            'licence'          => 'Driving Licence',
                            'nida'             => 'NIDA ID Card',
                            'police_clearance' => 'Police Clearance',
                        ];
                        foreach ($supportedDocs as $type => $label): 
                            $doc = $docsMap[$type] ?? null;
                        ?>
                        <div class="border rounded p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-navy small"><?= $label ?></span>
                                <?php if ($doc): ?>
                                    <?= docStatusBadge($doc['status']) ?>
                                <?php else: ?>
                                    <span class="badge bg-secondary text-white">Missing</span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($doc): ?>
                            <div class="small text-muted mb-2">
                                <?php if ($doc['document_number']): ?>
                                <strong>No:</strong> <?= e($doc['document_number']) ?><br>
                                <?php endif; ?>
                                <?php if ($doc['expiry_date']): ?>
                                <strong>Expiry:</strong> <?= formatDate($doc['expiry_date']) ?><br>
                                <?php endif; ?>
                                <?php if ($doc['notes']): ?>
                                <strong class="text-danger">Admin Notes:</strong> <?= e($doc['notes']) ?><br>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>

                            <!-- Upload/Re-upload Trigger -->
                            <button class="btn btn-xs btn-outline-primary" style="font-size:11px;padding:3px 8px;" onclick="triggerDocUpload('<?= $type ?>', '<?= $label ?>')">
                                <i class="fa-solid fa-upload me-1"></i><?= $doc ? 'Re-upload' : 'Upload' ?>
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="docUploadModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content animate-in">
            <div class="modal-header">
                <h5 class="modal-title" id="uploadTitle">Upload Document</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload_doc">
                <input type="hidden" name="document_type" id="uploadDocType">
                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Document Number (if applicable)</label>
                        <input type="text" name="document_number" class="form-control" placeholder="e.g. DL-12983-TZ">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Expiry Date (if applicable)</label>
                        <input type="date" name="expiry_date" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Select File *</label>
                        <input type="file" name="doc_file" class="form-control" required accept="image/*,application/pdf">
                        <small class="text-muted">Allowed: Image or PDF. Max: 5MB</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-1"></i>Upload & Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function triggerDocUpload(type, label) {
    document.getElementById('uploadDocType').value = type;
    document.getElementById('uploadTitle').textContent = 'Upload ' + label;
    new bootstrap.Modal(document.getElementById('docUploadModal')).show();
}
</script>
</body>
</html>
