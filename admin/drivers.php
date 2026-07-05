<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AdminController.php';

Auth::requireRole('admin');

$page   = max(1, (int)get('page', 1));
$search = Security::clean(get('search', ''));
$status = Security::clean(get('status', 'pending'));

$result  = AdminController::getPendingDrivers($page, $search, $status);
$drivers = $result['data'];
$total   = $result['total'];
$pages   = $result['pages'];

// Single driver detail view
$viewId = Security::sanitizeInt(get('id'));
$driver = null;
$docs   = [];
if ($viewId) {
    $driver = db()->fetchOne(
        "SELECT d.*, u.username, u.email AS user_email, u.status AS user_status,
                up.profile_pic, da.is_available,
                de.years_experience, de.previous_employer, de.previous_role,
                dec_.name AS emergency_name, dec_.relationship, dec_.phone AS emergency_phone,
                GROUP_CONCAT(dl.language SEPARATOR ', ') AS languages
         FROM drivers d
         LEFT JOIN users u ON u.id=d.user_id
         LEFT JOIN user_profiles up ON up.user_id=d.user_id
         LEFT JOIN driver_availability da ON da.driver_id=d.id
         LEFT JOIN driver_experience de ON de.driver_id=d.id
         LEFT JOIN driver_emergency_contact dec_ ON dec_.driver_id=d.id
         LEFT JOIN driver_languages dl ON dl.driver_id=d.id
         WHERE d.id=? GROUP BY d.id",
        [$viewId]
    );
    $docs = AdminController::getDriverDocuments($viewId);
}

// Handle admin actions
if (isPost() && isAjax()) {
    if (!Auth::verifyCsrf(post('csrf_token'))) { Security::jsonResponse(['success'=>false,'message'=>'Invalid token'],403); }
    $action   = post('action');
    $driverId = Security::sanitizeInt(post('driver_id'));
    $adminId  = Auth::id();
    if ($action === 'approve') {
        $result = AdminController::approveDriver($driverId, $adminId, post('notes',''));
    } elseif ($action === 'reject') {
        $result = AdminController::rejectDriver($driverId, $adminId, post('reason',''));
    } else {
        $result = ['success'=>false,'message'=>'Unknown action'];
    }
    Security::jsonResponse($result);
}

$activePage = 'drivers';
$pageTitle  = 'Driver Management — DriveForHire Admin';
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
    <?php require_once __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <div class="admin-main">
        <?php require_once __DIR__ . '/../includes/admin-header.php'; ?>
        <div class="admin-content">
            <?= renderFlash() ?>

            <?php if ($driver): ?>
            <!-- Single Driver Detail -->
            <div class="mb-3">
                <a href="?" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i>Back to Drivers</a>
            </div>

            <div class="row g-4">
                <div class="col-lg-4">
                    <!-- Profile Card -->
                    <div class="dfh-table mb-4">
                        <div style="background:linear-gradient(135deg,#0f2241,#1a365d);padding:32px;text-align:center;">
                            <?= profilePic($driver['profile_pic']??null, $driver['full_name'], 80, 'border:3px solid rgba(212,175,55,0.5);margin-bottom:12px;') ?>
                            <h5 class="text-white fw-bold mb-1"><?= e($driver['full_name']) ?></h5>
                            <div><?= driverStatusBadge($driver['status']) ?></div>
                        </div>
                        <div class="p-4">
                            <?php
                            $pInfo = [
                                'Phone'         => $driver['phone'],
                                'Email'         => $driver['email'],
                                'Gender'        => ucfirst($driver['gender']??''),
                                'Nationality'   => $driver['nationality']??'',
                                'Address'       => truncate($driver['address']??'',40),
                                'Languages'     => $driver['languages']??'',
                                'Experience'    => ($driver['years_experience']??0) . ' years',
                                'Rating'        => number_format((float)($driver['rating']??0),1) . '/5',
                                'Total Trips'   => $driver['total_trips']??0,
                                'Applied'       => formatDate($driver['created_at']),
                            ];
                            foreach ($pInfo as $k => $v): ?>
                            <div class="d-flex justify-content-between border-bottom py-2 small">
                                <span class="text-muted"><?= $k ?></span>
                                <span class="fw-semibold text-end"><?= e($v) ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($driver['status'] === 'pending'): ?>
                        <div class="p-3 border-top d-flex gap-2">
                            <button class="btn btn-success btn-sm flex-grow-1" onclick="approveDriver(<?= $viewId ?>, '<?= e($driver['full_name']) ?>')">
                                <i class="fa-solid fa-check me-1"></i>Approve
                            </button>
                            <button class="btn btn-danger btn-sm flex-grow-1" onclick="rejectDriver(<?= $viewId ?>, '<?= e($driver['full_name']) ?>')">
                                <i class="fa-solid fa-times me-1"></i>Reject
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-8">
                    <!-- Documents -->
                    <div class="dfh-table mb-4">
                        <div class="table-toolbar">
                            <h6 class="fw-bold mb-0"><i class="fa-solid fa-file-alt text-primary me-2"></i>Submitted Documents</h6>
                        </div>
                        <?php if ($docs): ?>
                        <div class="row g-3 p-3">
                            <?php foreach ($docs as $doc): ?>
                            <div class="col-md-6">
                                <div class="border rounded-xl p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-semibold small"><?= ucwords(str_replace('_',' ',$doc['document_type'])) ?></span>
                                        <?= $doc['status']==='verified' ? '<span class="badge bg-success">Verified</span>' : '<span class="badge bg-warning text-dark">Pending</span>' ?>
                                    </div>
                                    <?php if ($doc['document_number']): ?>
                                    <div class="small text-muted mb-1">No: <?= e($doc['document_number']) ?></div>
                                    <?php endif; ?>
                                    <?php if ($doc['expiry_date']): ?>
                                    <div class="small text-muted mb-2">Exp: <?= formatDate($doc['expiry_date']) ?></div>
                                    <?php endif; ?>
                                    <?php if ($doc['file_path'] && file_exists(ROOT_PATH.'/'.$doc['file_path'])): ?>
                                    <a href="<?= APP_URL ?>/<?= e($doc['file_path']) ?>" target="_blank" class="btn btn-xs btn-outline-primary w-100" style="font-size:12px;padding:4px;">
                                        <i class="fa-solid fa-eye me-1"></i>View Document
                                    </a>
                                    <?php else: ?>
                                    <div class="text-muted small"><i class="fa-solid fa-file-slash me-1"></i>No file uploaded</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="text-center p-4 text-muted">No documents submitted</div>
                        <?php endif; ?>
                    </div>

                    <!-- Emergency Contact -->
                    <?php if ($driver['emergency_name']??null): ?>
                    <div class="dfh-table">
                        <div class="table-toolbar"><h6 class="fw-bold mb-0"><i class="fa-solid fa-phone text-danger me-2"></i>Emergency Contact</h6></div>
                        <div class="p-3">
                            <div class="row g-2">
                                <div class="col-md-4"><div class="small text-muted">Name</div><div class="fw-semibold"><?= e($driver['emergency_name']??'') ?></div></div>
                                <div class="col-md-4"><div class="small text-muted">Relationship</div><div class="fw-semibold"><?= e($driver['relationship']??'') ?></div></div>
                                <div class="col-md-4"><div class="small text-muted">Phone</div><div class="fw-semibold"><?= e($driver['emergency_phone']??'') ?></div></div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php else: ?>
            <!-- Drivers List -->
            <div class="filters-bar mb-4">
                <form method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
                    <div>
                        <label class="form-label small mb-1">Status</label>
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="pending" <?= $status==='pending'?'selected':'' ?>>Pending Verification</option>
                            <option value="approved" <?= $status==='approved'?'selected':'' ?>>Approved</option>
                            <option value="rejected" <?= $status==='rejected'?'selected':'' ?>>Rejected</option>
                        </select>
                    </div>
                    <div style="flex:1;min-width:200px;">
                        <label class="form-label small mb-1">Search</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Name, phone, email..." value="<?= e($search) ?>">
                    </div>
                    <button class="btn btn-primary btn-sm">Search</button>
                    <a href="?" class="btn btn-outline-secondary btn-sm">Clear</a>
                    <span class="ms-auto text-muted small align-self-center"><?= $total ?> driver(s)</span>
                </form>
            </div>

            <div class="dfh-table">
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr>
                            <th>Driver</th>
                            <th>Phone</th>
                            <th>Nationality</th>
                            <th>Status</th>
                            <th>Availability</th>
                            <th>Rating</th>
                            <th>Applied</th>
                            <th>Actions</th>
                        </tr></thead>
                        <tbody>
                            <?php if ($drivers): ?>
                            <?php foreach ($drivers as $d): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <?= profilePic(null, $d['full_name'], 32) ?>
                                        <div>
                                            <div class="fw-semibold small"><?= e($d['full_name']) ?></div>
                                            <div class="text-muted" style="font-size:11px;"><?= e($d['user_email']??$d['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="small"><?= e($d['phone']) ?></td>
                                <td class="small"><?= e($d['nationality']??'') ?></td>
                                <td><?= driverStatusBadge($d['status']) ?></td>
                                <td>
                                    <?php $avail = $d['is_available']??'offline';
                                    $aColors = ['available'=>'success','busy'=>'warning text-dark','offline'=>'secondary','vacation'=>'info'];
                                    echo '<span class="badge bg-'.($aColors[$avail]??'secondary').'">'.ucfirst($avail).'</span>'; ?>
                                </td>
                                <td><?= renderStars((float)($d['rating']??0), 14) ?></td>
                                <td class="small text-muted"><?= timeAgo($d['created_at']) ?></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="?id=<?= $d['id'] ?>" class="btn btn-xs btn-outline-primary" style="font-size:11px;padding:3px 8px;">Review</a>
                                        <?php if ($d['status']==='pending'): ?>
                                        <button class="btn btn-xs btn-success text-white" style="font-size:11px;padding:3px 8px;" onclick="approveDriver(<?= $d['id'] ?>, '<?= e($d['full_name']) ?>')">✓</button>
                                        <button class="btn btn-xs btn-danger text-white" style="font-size:11px;padding:3px 8px;" onclick="rejectDriver(<?= $d['id'] ?>, '<?= e($d['full_name']) ?>')">✗</button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr><td colspan="8" class="text-center py-5"><i class="fa-solid fa-id-badge fa-3x text-muted mb-3 d-block"></i><div class="text-muted">No drivers found</div></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pages > 1): ?>
                <div class="p-3 border-top"><?= renderPagination($page, $pages, '?status='.urlencode($status).'&search='.urlencode($search)) ?></div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Approve/Reject Modals -->
<div class="modal fade" id="approveModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-white"><i class="fa-solid fa-check-circle me-2"></i>Approve Driver</h5>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="approveForm">
                <input type="hidden" name="action" value="approve">
                <input type="hidden" name="driver_id" id="approveDriverId">
                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                <div class="modal-body">
                    <p>Approve driver <strong id="approveDriverName"></strong>? They will be notified and able to receive bookings.</p>
                    <div class="mb-3">
                        <label class="form-label small">Notes (optional)</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Internal notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="fa-solid fa-check me-1"></i>Approve</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background:#dc2626;">
                <h5 class="modal-title text-white"><i class="fa-solid fa-ban me-2"></i>Reject Driver</h5>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="rejectForm">
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="driver_id" id="rejectDriverId">
                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                <div class="modal-body">
                    <p>Reject application of <strong id="rejectDriverName"></strong>?</p>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Reason for Rejection *</label>
                        <textarea name="reason" class="form-control" rows="3" placeholder="Provide clear reason..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="fa-solid fa-ban me-1"></i>Reject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function approveDriver(id, name) {
    document.getElementById('approveDriverId').value = id;
    document.getElementById('approveDriverName').textContent = name;
    new bootstrap.Modal(document.getElementById('approveModal')).show();
}

function rejectDriver(id, name) {
    document.getElementById('rejectDriverId').value = id;
    document.getElementById('rejectDriverName').textContent = name;
    new bootstrap.Modal(document.getElementById('rejectModal')).show();
}

async function submitModal(formId, modalId) {
    const form = document.getElementById(formId);
    const fd = new FormData(form);
    const btn = form.querySelector('[type="submit"]');
    const orig = btn.innerHTML;
    btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Processing...';
    try {
        const r = await fetch('<?= APP_URL ?>/admin/drivers.php', {method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}, body:fd});
        const d = await r.json();
        if (d.success) { alert('Done!'); location.reload(); }
        else { alert(d.message || 'Error'); btn.disabled=false; btn.innerHTML=orig; }
    } catch(e) { alert('Network error'); btn.disabled=false; btn.innerHTML=orig; }
}

document.getElementById('approveForm').addEventListener('submit', e => { e.preventDefault(); submitModal('approveForm','approveModal'); });
document.getElementById('rejectForm').addEventListener('submit',  e => { e.preventDefault(); submitModal('rejectForm','rejectModal'); });
</script>
</body>
</html>
