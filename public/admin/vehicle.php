<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Vehicle.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$vehicles = new Vehicle();
$vehicle = $vehicles->find((int) ($_GET['id'] ?? 0));
if ($vehicle === null) {
    setFlash('That vehicle could not be found.', 'error');
    header('Location: ' . BASE_URL . '/admin/vehicles.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('Invalid request. Please try again.', 'error');
    } else {
        $reason = $vehicles->delete((int) $vehicle['vehicle_id']);
        if ($reason === null) {
            setFlash('Vehicle deleted.', 'success');
            header('Location: ' . BASE_URL . '/admin/vehicles.php');
            exit();
        }
        setFlash($reason, 'error');
    }
    header('Location: ' . BASE_URL . '/admin/vehicle.php?id=' . (int) $vehicle['vehicle_id']);
    exit();
}

$mileage = (float) $vehicle['current_odometer'];
$mileageText = fmod($mileage, 1.0) === 0.0 ? number_format($mileage, 0) : number_format($mileage, 1);

ui_open([
    'title' => $vehicle['registration_number'],
    'heading' => $vehicle['make'] . ' ' . $vehicle['model'],
    'active' => 'vehicles',
    'breadcrumb' => 'Transport Officer › Vehicle',
]);
?>
<div class="split">
  <section class="summary-card">
    <div class="pay-brand">
      <h2 style="margin:0;"><?= e($vehicle['registration_number']) ?></h2>
      <?= ui_status(Vehicle::label($vehicle['status'])) ?>
    </div>
    <div class="detail-row"><span>Make</span><strong><?= e($vehicle['make']) ?></strong></div>
    <div class="detail-row"><span>Model</span><strong><?= e($vehicle['model']) ?></strong></div>
    <div class="detail-row"><span>Year</span><strong><?= e($vehicle['vehicle_year'] ?: '—') ?></strong></div>
    <div class="detail-row"><span>Type</span><strong><?= e($vehicle['vehicle_type']) ?></strong></div>
    <div class="detail-row"><span>Fuel</span><strong><?= e($vehicle['fuel_type'] ?: '—') ?></strong></div>
    <div class="detail-row"><span>Seating capacity</span><strong><?= (int) $vehicle['capacity'] ?></strong></div>
    <div class="detail-row"><span>Current mileage</span><strong><?= e($mileageText) ?> km</strong></div>
    <div class="detail-row"><span>Purchase date</span><strong><?= e($vehicle['purchase_date'] ? date('d M Y', strtotime((string) $vehicle['purchase_date'])) : '—') ?></strong></div>
    <?php if (!empty($vehicle['notes'])): ?>
      <div class="detail-row"><span>Notes</span><strong><?= e($vehicle['notes']) ?></strong></div>
    <?php endif; ?>
    <div class="form-actions">
      <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/admin/vehicles.php">Back</a>
      <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/vehicle-form.php?id=<?= (int) $vehicle['vehicle_id'] ?>">Edit</a>
      <form class="inline-delete" method="post" onsubmit="return confirm('Delete this vehicle?')">
        <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
        <input type="hidden" name="action" value="delete" />
        <button class="btn btn-danger" type="submit">Delete</button>
      </form>
    </div>
  </section>
  <aside class="v-card">
    <?php if (!empty($vehicle['vehicle_image_path'])): ?>
      <img class="detail-photo" src="<?= e(upload_url($vehicle['vehicle_image_path'])) ?>" alt="<?= e($vehicle['make'] . ' ' . $vehicle['model']) ?>" />
    <?php else: ?>
      <div class="v-card-media"><?= ui_logo_mark() ?></div>
    <?php endif; ?>
    <div class="v-card-body">
      <h3><?= e($vehicle['make'] . ' ' . $vehicle['model']) ?></h3>
      <p class="v-meta"><?= e($vehicle['vehicle_type']) ?> · <?= (int) $vehicle['capacity'] ?> seats</p>
    </div>
  </aside>
</div>
<?php ui_close(); ?>
