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

// Fetch driver documents and certifications
$docs  = db()->fetchAll("SELECT * FROM driver_documents WHERE driver_id=?", [$driverId]);
$certs = db()->fetchAll("SELECT * FROM driver_certifications WHERE driver_id=?", [$driverId]);

$docTypeLabels = [
    'nida' => 'National ID (NIDA)',
    'licence' => 'Driving License',
    'police_clearance' => 'Police Clearance Certificate',
    'recommendation' => 'Recommendation Letter',
    'good_conduct' => 'Certificate of Good Conduct',
    'passport_photo' => 'Passport Photo',
];

$activePage = 'documents';
$pageTitle  = 'My Documents — DriveForHire';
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
                <h1 class="h5 mb-0 fw-bold">My Verification Documents</h1>
                <small class="text-muted">Status of uploaded identification, licensing, and certification documents</small>
            </div>
        </header>

        <div class="admin-content">
            <?= renderFlash() ?>

            <div class="row g-4">
                <!-- Core Documents -->
                <div class="col-lg-8">
                    <div class="dfh-table mb-4">
                        <div class="table-toolbar">
                            <h6 class="fw-bold mb-0"><i class="fa-solid fa-id-card text-primary me-2"></i>Identification & Licensing</h6>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>Document Type</th>
                                        <th>Document No.</th>
                                        <th>Expiry Date</th>
                                        <th>Status</th>
                                        <th>Notes</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($docs): ?>
                                    <?php foreach ($docs as $d): ?>
                                    <tr>
                                        <td>
                                            <span class="small fw-semibold"><?= e($docTypeLabels[$d['document_type']] ?? ucfirst($d['document_type'])) ?></span>
                                        </td>
                                        <td><span class="small text-muted"><?= e($d['document_number'] ?: 'N/A') ?></span></td>
                                        <td><span class="small"><?= $d['expiry_date'] ? formatDate($d['expiry_date']) : 'N/A' ?></span></td>
                                        <td>
                                            <?php if ($d['status'] === 'verified'): ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">Verified</span>
                                            <?php elseif ($d['status'] === 'rejected'): ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Rejected</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="small text-muted"><?= e($d['notes'] ?: '—') ?></span></td>
                                        <td>
                                            <?php if ($d['file_path']): ?>
                                            <a href="<?= APP_URL ?>/uploads/<?= e($d['file_path']) ?>" target="_blank" class="btn btn-xs btn-outline-secondary" style="font-size:11px;padding:3px 8px;">
                                                <i class="fa-solid fa-file-pdf me-1"></i>View
                                            </a>
                                            <?php else: ?>
                                            <span class="text-muted small">No file</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5">
                                            <i class="fa-solid fa-folder-open fa-3x text-muted mb-3 d-block"></i>
                                            <div class="text-muted">No documents uploaded yet.</div>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Certifications -->
                <div class="col-lg-4">
                    <div class="dfh-table">
                        <div class="table-toolbar">
                            <h6 class="fw-bold mb-0"><i class="fa-solid fa-award text-success me-2"></i>Certifications</h6>
                        </div>
                        <div class="p-3">
                            <?php if ($certs): ?>
                            <?php foreach ($certs as $c): ?>
                            <div class="border rounded-xl p-3 mb-3">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h6 class="fw-bold small text-navy mb-0"><?= e(ucwords(str_replace('_', ' ', $c['certification_type']))) ?></h6>
                                    <?php if ($c['verified_status'] === 'verified'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 10px;">Verified</span>
                                    <?php elseif ($c['verified_status'] === 'rejected'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 10px;">Rejected</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size: 10px;">Pending</span>
                                    <?php endif; ?>
                                </div>
                                <div class="small text-muted mb-1">Issued by: <?= e($c['institute_name'] ?: 'N/A') ?></div>
                                <div class="small text-muted mb-2">Expires: <?= $c['expiry_date'] ? formatDate($c['expiry_date']) : 'N/A' ?></div>
                                <?php if ($c['certificate_file']): ?>
                                <a href="<?= APP_URL ?>/uploads/<?= e($c['certificate_file']) ?>" target="_blank" class="btn btn-xs btn-outline-secondary w-100 text-center" style="font-size:11px;padding:3px 8px;">
                                    <i class="fa-solid fa-file-pdf me-1"></i>View Certificate File
                                </a>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fa-solid fa-award fa-2x text-muted mb-2 d-block"></i>
                                <p class="text-muted small">No certifications uploaded</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
