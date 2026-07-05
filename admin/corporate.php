<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AdminController.php';

Auth::requireRole('admin');

$page   = max(1, (int)get('page', 1));
$search = Security::clean(get('search', ''));

// Handle POST actions
if (isPost()) {
    if (!Auth::verifyCsrf(post('csrf_token'))) {
        flash('Invalid CSRF token.', 'danger');
    } else {
        $action = post('action');

        if ($action === 'add') {
            $companyName    = Security::clean(post('company_name'));
            $registrationNo = Security::clean(post('registration_no'));
            $address        = Security::clean(post('address'));
            $phone          = Security::clean(post('phone'));
            $email          = Security::sanitizeEmail(post('email'));
            $creditLimit    = (float)post('credit_limit', 0);
            $managerId      = post('account_manager_id') ? (int)post('account_manager_id') : null;

            if (empty($companyName)) {
                flash('Company name is required.', 'danger');
            } else {
                // Check uniqueness
                $exists = db()->fetchOne("SELECT id FROM corporate_accounts WHERE company_name = ?", [$companyName]);
                if ($exists) {
                    flash('A corporate account with this company name already exists.', 'danger');
                } else {
                    $insertId = db()->insert(
                        "INSERT INTO corporate_accounts (company_name, registration_no, address, phone, email, credit_limit, account_manager_id, status, created_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())",
                        [$companyName, $registrationNo, $address, $phone, $email, $creditLimit, $managerId]
                    );

                    if ($insertId) {
                        flash("Corporate account '{$companyName}' has been added successfully.", 'success');
                    } else {
                        flash('Failed to add corporate account.', 'danger');
                    }
                }
            }
        } elseif ($action === 'edit') {
            $id             = (int)post('id');
            $companyName    = Security::clean(post('company_name'));
            $registrationNo = Security::clean(post('registration_no'));
            $address        = Security::clean(post('address'));
            $phone          = Security::clean(post('phone'));
            $email          = Security::sanitizeEmail(post('email'));
            $creditLimit    = (float)post('credit_limit', 0);
            $managerId      = post('account_manager_id') ? (int)post('account_manager_id') : null;
            $status         = post('status') === 'suspended' ? 'suspended' : 'active';

            if (empty($companyName)) {
                flash('Company name is required.', 'danger');
            } else {
                // Check uniqueness excluding self
                $exists = db()->fetchOne("SELECT id FROM corporate_accounts WHERE company_name = ? AND id != ?", [$companyName, $id]);
                if ($exists) {
                    flash('Another corporate account with this company name already exists.', 'danger');
                } else {
                    $ok = db()->execute(
                        "UPDATE corporate_accounts 
                         SET company_name = ?, registration_no = ?, address = ?, phone = ?, email = ?, credit_limit = ?, account_manager_id = ?, status = ?
                         WHERE id = ?",
                        [$companyName, $registrationNo, $address, $phone, $email, $creditLimit, $managerId, $status, $id]
                    );

                    flash("Corporate account '{$companyName}' updated successfully.", 'success');
                }
            }
        } elseif ($action === 'toggle_status') {
            $id = (int)post('id');
            $account = db()->fetchOne("SELECT * FROM corporate_accounts WHERE id = ?", [$id]);
            if ($account) {
                $newStatus = $account['status'] === 'active' ? 'suspended' : 'active';
                db()->execute("UPDATE corporate_accounts SET status = ? WHERE id = ?", [$newStatus, $id]);
                flash("Corporate account status set to {$newStatus}.", 'success');
            } else {
                flash('Account not found.', 'danger');
            }
        }
    }
    redirect(APP_URL . '/admin/corporate.php?page=' . $page . '&search=' . urlencode($search));
}

// Fetch list of accounts with search and pagination
$where  = "WHERE 1=1";
$params = [];
if ($search) {
    $where .= " AND (ca.company_name LIKE ? OR ca.registration_no LIKE ? OR ca.phone LIKE ? OR ca.email LIKE ?)";
    $s = "%{$search}%";
    $params = [$s, $s, $s, $s];
}

$sql = "SELECT ca.*, up.full_name AS manager_name,
               (SELECT COUNT(*) FROM corporate_users cu WHERE cu.corporate_id = ca.id) AS user_count
        FROM corporate_accounts ca
        LEFT JOIN user_profiles up ON up.user_id = ca.account_manager_id
        $where ORDER BY ca.created_at DESC";

$result = db()->paginate($sql, $params, $page, 10);
$corporates = $result['data'];
$total = $result['total'];
$pages = $result['pages'];

// Fetch account managers (admins)
$managers = db()->fetchAll(
    "SELECT u.id, up.full_name FROM users u
     JOIN user_profiles up ON up.user_id = u.id
     WHERE u.role = 'admin' AND u.status = 'active'
     ORDER BY up.full_name"
);

$activePage = 'corporate';
$pageTitle  = 'Corporate Accounts — Admin';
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

            <!-- Page Header / Actions -->
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h4 class="fw-bold text-navy mb-0"><i class="fa-solid fa-building text-warning me-2"></i>Corporate Accounts</h4>
                    <p class="text-muted small mb-0">Manage registered corporate entities, credit limits, and account managers.</p>
                </div>
                <button type="button" class="btn btn-navy text-white fw-semibold" style="background:#1a365d;" data-bs-toggle="modal" data-bs-target="#addCorporateModal">
                    <i class="fa-solid fa-plus me-1"></i>Add Account
                </button>
            </div>

            <!-- Search Bar -->
            <div class="p-4 rounded-xl border bg-white shadow-sm mb-4">
                <form method="GET" class="row g-3">
                    <div class="col-md-9">
                        <input type="text" name="search" class="form-control" placeholder="Search by company name, registration number, phone, or email..." value="<?= e($search) ?>">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-navy w-100 text-white" style="background:#1a365d;">
                            <i class="fa-solid fa-magnifying-glass me-1"></i>Search
                        </button>
                    </div>
                </form>
            </div>

            <!-- Corporate Directory Table -->
            <div class="dfh-table">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Company Name</th>
                                <th>Reg. No</th>
                                <th>Contact Information</th>
                                <th class="text-end">Credit Limit</th>
                                <th class="text-center">Employees</th>
                                <th>Account Manager</th>
                                <th>Status</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($corporates): ?>
                            <?php foreach ($corporates as $c): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-navy small"><?= e($c['company_name']) ?></div>
                                    <span class="text-muted small" style="font-size:11px;"><?= e(truncate($c['address'], 40)) ?></span>
                                </td>
                                <td><span class="small font-monospace"><?= e($c['registration_no'] ?: 'N/A') ?></span></td>
                                <td>
                                    <span class="small"><?= e($c['email'] ?: 'N/A') ?></span><br>
                                    <small class="text-muted"><i class="fa-solid fa-phone me-1"></i><?= e($c['phone'] ?: 'N/A') ?></small>
                                </td>
                                <td class="text-end fw-semibold text-navy"><?= formatCurrency((float)$c['credit_limit']) ?></td>
                                <td class="text-center">
                                    <span class="badge bg-light text-navy border fw-bold"><?= e($c['user_count']) ?> users</span>
                                </td>
                                <td>
                                    <span class="small"><?= e($c['manager_name'] ?: 'Unassigned') ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $c['status'] === 'active' ? 'success' : 'danger' ?> text-white">
                                        <?= strtoupper(e($c['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-2 justify-content-center">
                                        <button type="button" class="btn btn-xs btn-outline-primary" style="font-size:11px;padding:3px 8px;"
                                                onclick="openEditModal(<?= htmlspecialchars(json_encode($c)) ?>)">
                                            <i class="fa-solid fa-edit me-1"></i>Edit
                                        </button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Toggle status for this corporate account?')">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                            <?php if ($c['status'] === 'active'): ?>
                                            <button type="submit" class="btn btn-xs btn-outline-danger" style="font-size:11px;padding:3px 8px;">
                                                <i class="fa-solid fa-ban me-1"></i>Suspend
                                            </button>
                                            <?php else: ?>
                                            <button type="submit" class="btn btn-xs btn-success text-white" style="font-size:11px;padding:3px 8px;">
                                                <i class="fa-solid fa-check me-1"></i>Activate
                                            </button>
                                            <?php endif; ?>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="fa-solid fa-building-circle-xmark fa-3x text-muted mb-3 d-block"></i>
                                    <div class="text-muted">No corporate accounts found</div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pages > 1): ?>
                <div class="p-3 border-top"><?= renderPagination($page, $pages, '?search=' . urlencode($search)) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add Corporate Modal -->
<div class="modal fade" id="addCorporateModal" tabindex="-1" aria-labelledby="addCorporateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="addCorporateModalLabel"><i class="fa-solid fa-building me-2"></i>Add New Corporate Account</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Company Name *</label>
                            <input type="text" name="company_name" class="form-control" placeholder="e.g. Acme Corporation Ltd" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Registration Number</label>
                            <input type="text" name="registration_no" class="form-control" placeholder="e.g. REG-123-456">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Phone Number</label>
                            <input type="text" name="phone" class="form-control" placeholder="e.g. +255 22 260 0001">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email Address</label>
                            <input type="email" name="email" class="form-control" placeholder="e.g. info@acme.com">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Physical Address</label>
                            <textarea name="address" class="form-control" rows="2" placeholder="e.g. Plot 45, Masaki, Dar es Salaam"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Credit Limit (TZS)</label>
                            <input type="number" name="credit_limit" class="form-control" min="0" value="0" step="1000">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Account Manager</label>
                            <select name="account_manager_id" class="form-select">
                                <option value="">Select Manager...</option>
                                <?php foreach ($managers as $m): ?>
                                    <option value="<?= $m['id'] ?>"><?= e($m['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-navy text-white" style="background:#1a365d;">Save Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Corporate Modal -->
<div class="modal fade" id="editCorporateModal" tabindex="-1" aria-labelledby="editCorporateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                <div class="modal-header bg-primary">
                    <h5 class="modal-title" id="editCorporateModalLabel"><i class="fa-solid fa-edit me-2"></i>Edit Corporate Account</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Company Name *</label>
                            <input type="text" name="company_name" id="edit_company_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Registration Number</label>
                            <input type="text" name="registration_no" id="edit_registration_no" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Phone Number</label>
                            <input type="text" name="phone" id="edit_phone" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email Address</label>
                            <input type="email" name="email" id="edit_email" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Physical Address</label>
                            <textarea name="address" id="edit_address" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Credit Limit (TZS)</label>
                            <input type="number" name="credit_limit" id="edit_credit_limit" class="form-control" min="0" step="1000">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Account Manager</label>
                            <select name="account_manager_id" id="edit_account_manager_id" class="form-select">
                                <option value="">Select Manager...</option>
                                <?php foreach ($managers as $m): ?>
                                    <option value="<?= $m['id'] ?>"><?= e($m['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Account Status</label>
                            <select name="status" id="edit_status" class="form-select" required>
                                <option value="active">Active</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function openEditModal(c) {
    document.getElementById('edit_id').value = c.id;
    document.getElementById('edit_company_name').value = c.company_name;
    document.getElementById('edit_registration_no').value = c.registration_no || '';
    document.getElementById('edit_phone').value = c.phone || '';
    document.getElementById('edit_email').value = c.email || '';
    document.getElementById('edit_address').value = c.address || '';
    document.getElementById('edit_credit_limit').value = parseFloat(c.credit_limit) || 0;
    document.getElementById('edit_account_manager_id').value = c.account_manager_id || '';
    document.getElementById('edit_status').value = c.status || 'active';

    const editModal = new bootstrap.Modal(document.getElementById('editCorporateModal'));
    editModal.show();
}
</script>
</body>
</html>
