<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

Auth::requireRole('owner');

$userId = Auth::id();
$db = db();

$categories = $db->fetchAll("SELECT * FROM vehicle_categories ORDER BY name");
$errors = [];

if (isPost()) {
    if (!Auth::verifyCsrf(post('csrf_token'))) {
        $errors[] = 'Invalid request token. Refresh page and try again.';
    } else {
        $make               = Security::clean(post('make'));
        $model              = Security::clean(post('model'));
        $year               = (int)post('year');
        $registration_no    = Security::clean(post('registration_no'));
        $color              = Security::clean(post('color'));
        $category_id        = (int)post('category_id');
        $passenger_capacity = (int)post('passenger_capacity', 4);
        $fuel_type          = Security::clean(post('fuel_type', 'petrol'));
        $hourly_rate        = (float)post('hourly_rate', 0);
        $daily_rate         = (float)post('daily_rate', 0);

        if (empty($make))            $errors[] = 'Make is required.';
        if (empty($model))           $errors[] = 'Model is required.';
        if (empty($registration_no)) $errors[] = 'Registration number (plate) is required.';
        if ($year < 2000 || $year > date('Y') + 1) $errors[] = 'Invalid manufacture year.';

        // Check uniqueness
        if (empty($errors)) {
            $existing = $db->fetchOne("SELECT id FROM vehicles WHERE registration_no=?", [$registration_no]);
            if ($existing) {
                $errors[] = 'This registration number (plate) is already registered in the system.';
            }
        }

        if (empty($errors)) {
            try {
                $db->beginTransaction();

                $imagePath = null;
                if (isset($_FILES['primary_image']) && $_FILES['primary_image']['error'] === UPLOAD_ERR_OK) {
                    $imagePath = Security::moveUpload($_FILES['primary_image'], 'vehicle-images', 'vehicle');
                }

                // Insert vehicle with owner_id
                $vehicleId = $db->insert(
                    "INSERT INTO vehicles (make, model, year, registration_no, color, category_id, passenger_capacity, fuel_type, status, hourly_rate, daily_rate, primary_image, owner_id)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)",
                    [$make, $model, $year, $registration_no, $color, $category_id, $passenger_capacity, $fuel_type, 'available', $hourly_rate, $daily_rate, $imagePath, $userId]
                );

                if ($imagePath) {
                    $db->execute("INSERT INTO vehicle_images (vehicle_id, image_path, is_primary) VALUES (?,?,1)", [$vehicleId, $imagePath]);
                }

                $db->commit();
                flash('Vehicle added successfully.', 'success');
                redirect(APP_URL . '/owner/vehicles.php');
            } catch (Exception $e) {
                $db->rollback();
                $errors[] = 'Failed to add vehicle: ' . $e->getMessage();
            }
        }
    }
}

$activePage = 'vehicles';
$pageTitle  = 'Add New Vehicle — Owner';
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
    <?php require_once __DIR__ . '/../includes/owner-sidebar.php'; ?>
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="btn btn-link text-dark p-0 me-3 d-lg-none" onclick="document.getElementById('ownerSidebar').classList.toggle('open');document.getElementById('ownSidebarOverlay').classList.toggle('active');">
                <i class="fa-solid fa-bars fa-lg"></i>
            </button>
            <div class="topbar-title">
                <h1 class="h5 mb-0 fw-bold">Add New Vehicle</h1>
            </div>
        </header>

        <div class="admin-content">
            <div class="mb-4">
                <a href="<?= APP_URL ?>/owner/vehicles.php" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i>Back to Fleet</a>
            </div>

            <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <div class="p-4 rounded-xl border bg-white shadow-sm">
                <form method="POST" enctype="multipart/form-data" novalidate>
                    <?= Auth::csrfField() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Make *</label>
                            <input type="text" name="make" class="form-control" required placeholder="e.g. Toyota, Mercedes" value="<?= e(post('make')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Model *</label>
                            <input type="text" name="model" class="form-control" required placeholder="e.g. Prado, E-Class" value="<?= e(post('model')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Year *</label>
                            <input type="number" name="year" class="form-control" required min="2000" max="<?= date('Y')+1 ?>" value="<?= post('year') ?: date('Y') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Registration Number (Plate) *</label>
                            <input type="text" name="registration_no" class="form-control" required placeholder="e.g. T 123 ABC" value="<?= e(post('registration_no')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Color</label>
                            <input type="text" name="color" class="form-control" placeholder="e.g. Obsidian Black" value="<?= e(post('color')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Vehicle Category *</label>
                            <select name="category_id" class="form-select" required>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= post('category_id') == $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Capacity (Passengers) *</label>
                            <input type="number" name="passenger_capacity" class="form-control" required min="1" max="50" value="<?= post('passenger_capacity') ?: '4' ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Fuel Type *</label>
                            <select name="fuel_type" class="form-select" required>
                                <option value="petrol" <?= post('fuel_type') === 'petrol' ? 'selected' : '' ?>>Petrol</option>
                                <option value="diesel" <?= post('fuel_type') === 'diesel' ? 'selected' : '' ?>>Diesel</option>
                                <option value="hybrid" <?= post('fuel_type') === 'hybrid' ? 'selected' : '' ?>>Hybrid</option>
                                <option value="electric" <?= post('fuel_type') === 'electric' ? 'selected' : '' ?>>Electric</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Hourly Rental Rate (TZS) *</label>
                            <input type="number" name="hourly_rate" class="form-control" required min="0" value="<?= post('hourly_rate') ?: '20000' ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Daily Rental Rate (TZS) *</label>
                            <input type="number" name="daily_rate" class="form-control" required min="0" value="<?= post('daily_rate') ?: '250000' ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Vehicle Cover Image</label>
                            <input type="file" name="primary_image" class="form-control" accept="image/*">
                            <small class="text-muted">Upload a photo of the vehicle (Max: 5MB)</small>
                        </div>
                        <div class="col-12 mt-4 text-end">
                            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save me-1"></i>Add Vehicle</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
