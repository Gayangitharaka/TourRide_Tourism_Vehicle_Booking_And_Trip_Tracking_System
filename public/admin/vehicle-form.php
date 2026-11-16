<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Vehicle.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$vehicles = new Vehicle();
$existing = null;
if (($_GET['id'] ?? '') !== '') {
    $existing = $vehicles->find((int) $_GET['id']);
    if ($existing === null) {
        setFlash('That vehicle could not be found.', 'error');
        header('Location: ' . BASE_URL . '/admin/vehicles.php');
        exit();
    }
}

$errors = [];
$old = $existing ? [
    'registration_number' => $existing['registration_number'],
    'make' => $existing['make'],
    'model' => $existing['model'],
    'vehicle_year' => $existing['vehicle_year'],
    'vehicle_type' => $existing['vehicle_type'],
    'fuel_type' => $existing['fuel_type'],
    'purchase_date' => $existing['purchase_date'],
    'capacity' => $existing['capacity'],
    'current_odometer' => $existing['current_odometer'],
    'status' => $existing['status'],
    'notes' => $existing['notes'],
] : [
    'vehicle_type' => 'Car',
    'fuel_type' => 'Petrol',
    'status' => 'AVAILABLE',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('Invalid request. Please try again.', 'error');
        header('Location: ' . BASE_URL . '/admin/vehicle-form.php' . ($existing ? '?id=' . (int) $existing['vehicle_id'] : ''));
        exit();
    }

    $old = $_POST;
    $errors = $vehicles->validate($_POST, $existing['vehicle_id'] ?? null);
    $newImage = null;
    if ($errors === [] && !empty($_FILES['vehicle_image']['name'])) {
        try {
            $newImage = store_upload($_FILES['vehicle_image'], 'vehicles');
        } catch (RuntimeException $e) {
            $errors['vehicle_image'] = $e->getMessage();
        }
    }

    if ($errors === []) {
        $imagePath = $newImage ?? ($existing['vehicle_image_path'] ?? null);
        try {
            if ($existing) {
                $vehicles->update((int) $existing['vehicle_id'], $_POST, $imagePath);
                if ($newImage && !empty($existing['vehicle_image_path'])) {
                    remove_upload($existing['vehicle_image_path']);
                }
                $id = (int) $existing['vehicle_id'];
                setFlash('Vehicle updated.', 'success');
            } else {
                $id = $vehicles->create($_POST, $imagePath);
                setFlash('Vehicle added.', 'success');
            }
            header('Location: ' . BASE_URL . '/admin/vehicle.php?id=' . $id);
            exit();
        } catch (PDOException $e) {
            if ($newImage) {
                remove_upload($newImage);
            }
            error_log('Vehicle save failed: ' . $e->getMessage());
            $errors['general'] = $e->getCode() === '23000'
                ? 'This registration number is already in the fleet.'
                : 'The vehicle could not be saved. Please try again.';
        }
    } elseif ($newImage) {
        remove_upload($newImage);
    }
}

$field = static function (string $key) use ($old): string {
    return (string) ($old[$key] ?? '');
};

ui_open([
    'title' => $existing ? 'Edit Vehicle' : 'Add Vehicle',
    'heading' => $existing ? 'Edit Vehicle' : 'Add New Vehicle',
    'active' => 'vehicles',
    'breadcrumb' => 'Transport Officer › Vehicle',
]);
?>
<form class="form-card" method="post" enctype="multipart/form-data" action="<?= e(BASE_URL) ?>/admin/vehicle-form.php<?= $existing ? '?id=' . (int) $existing['vehicle_id'] : '' ?>">
  <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['general']) ?></div>
  <?php endif; ?>
  <div class="form-grid">
    <div class="form-group">
      <label class="form-label" for="registration_number">Registration Number *</label>
      <input class="form-control<?= isset($errors['registration_number']) ? ' is-invalid' : '' ?>" id="registration_number" name="registration_number" required placeholder="e.g. CBA 1234" value="<?= e($field('registration_number')) ?>" />
      <?php if (isset($errors['registration_number'])): ?><div class="form-error"><?= e($errors['registration_number']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="make">Make *</label>
      <input class="form-control<?= isset($errors['make']) ? ' is-invalid' : '' ?>" id="make" name="make" required placeholder="e.g. Toyota" value="<?= e($field('make')) ?>" />
      <?php if (isset($errors['make'])): ?><div class="form-error"><?= e($errors['make']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="model">Model *</label>
      <input class="form-control<?= isset($errors['model']) ? ' is-invalid' : '' ?>" id="model" name="model" required placeholder="e.g. Corolla" value="<?= e($field('model')) ?>" />
      <?php if (isset($errors['model'])): ?><div class="form-error"><?= e($errors['model']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="vehicle_year">Year</label>
      <input class="form-control<?= isset($errors['vehicle_year']) ? ' is-invalid' : '' ?>" id="vehicle_year" name="vehicle_year" inputmode="numeric" placeholder="e.g. 2022" value="<?= e($field('vehicle_year')) ?>" />
      <?php if (isset($errors['vehicle_year'])): ?><div class="form-error"><?= e($errors['vehicle_year']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="vehicle_type">Vehicle Type *</label>
      <select class="form-control" id="vehicle_type" name="vehicle_type">
        <?php foreach (Vehicle::TYPES as $option): ?>
          <option value="<?= e($option) ?>" <?= $field('vehicle_type') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="fuel_type">Fuel Type *</label>
      <select class="form-control" id="fuel_type" name="fuel_type">
        <?php foreach (Vehicle::FUELS as $option): ?>
          <option value="<?= e($option) ?>" <?= $field('fuel_type') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="purchase_date">Purchase Date</label>
      <input class="form-control<?= isset($errors['purchase_date']) ? ' is-invalid' : '' ?>" id="purchase_date" type="date" name="purchase_date" value="<?= e($field('purchase_date')) ?>" />
      <?php if (isset($errors['purchase_date'])): ?><div class="form-error"><?= e($errors['purchase_date']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="capacity">Seating Capacity *</label>
      <input class="form-control<?= isset($errors['capacity']) ? ' is-invalid' : '' ?>" id="capacity" name="capacity" required inputmode="numeric" placeholder="e.g. 4" value="<?= e($field('capacity')) ?>" />
      <?php if (isset($errors['capacity'])): ?><div class="form-error"><?= e($errors['capacity']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="current_odometer">Current Mileage (km) *</label>
      <input class="form-control<?= isset($errors['current_odometer']) ? ' is-invalid' : '' ?>" id="current_odometer" name="current_odometer" required inputmode="decimal" placeholder="e.g. 45000" value="<?= e($field('current_odometer')) ?>" />
      <?php if (isset($errors['current_odometer'])): ?><div class="form-error"><?= e($errors['current_odometer']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="status">Status *</label>
      <select class="form-control" id="status" name="status">
        <?php foreach (Vehicle::STATUSES as $code => $label): ?>
          <option value="<?= e($code) ?>" <?= $field('status') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group span-2">
      <label class="form-label" for="notes">Notes</label>
      <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Optional notes about this vehicle"><?= e($field('notes')) ?></textarea>
    </div>
    <div class="form-group span-2">
      <label class="form-label" for="vehicle_image">Vehicle Image</label>
      <?php if (!empty($existing['vehicle_image_path'])): ?>
        <img class="photo-preview" src="<?= e(upload_url($existing['vehicle_image_path'])) ?>" alt="Current vehicle image" />
      <?php endif; ?>
      <div class="upload-box">
        <strong><?= $existing ? 'Replace the vehicle image' : 'Add a vehicle image' ?></strong>
        JPG, PNG, or WebP up to 5MB
        <input id="vehicle_image" name="vehicle_image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" style="margin-top:0.7rem;" />
      </div>
      <?php if (isset($errors['vehicle_image'])): ?><div class="form-error"><?= e($errors['vehicle_image']) ?></div><?php endif; ?>
    </div>
  </div>
  <div class="form-actions">
    <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/admin/vehicles.php">Cancel</a>
    <button class="btn btn-primary" type="submit"><?= $existing ? 'Update Vehicle' : 'Save Vehicle' ?></button>
  </div>
</form>
<?php ui_close(); ?>
