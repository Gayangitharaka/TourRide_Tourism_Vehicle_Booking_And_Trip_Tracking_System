<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$vehicle = sample_fleet_item((string) ($_GET['id'] ?? 'V001')) ?? sample_fleet()[0];

ui_open([
    'title' => $vehicle['reg'],
    'heading' => $vehicle['model'],
    'active' => 'vehicles',
    'breadcrumb' => 'Transport Officer › Vehicle',
]);
?>
<div class="split">
  <section class="summary-card">
    <div class="pay-brand"><h2 style="margin:0;"><?= e($vehicle['reg']) ?></h2><?= ui_status($vehicle['status']) ?></div>
    <div class="detail-row"><span>Model</span><strong><?= e($vehicle['model']) ?></strong></div>
    <div class="detail-row"><span>Type</span><strong><?= e($vehicle['type']) ?></strong></div>
    <div class="detail-row"><span>Fuel</span><strong><?= e($vehicle['fuel']) ?></strong></div>
    <div class="detail-row"><span>Seating capacity</span><strong><?= (int) $vehicle['capacity'] ?></strong></div>
    <div class="detail-row"><span>Current mileage</span><strong><?= e($vehicle['mileage']) ?> km</strong></div>
    <div class="detail-row"><span>Purchase date</span><strong><?= e($vehicle['purchased']) ?></strong></div>
    <div class="form-actions">
      <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/admin/vehicles.php">Back</a>
      <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/vehicle-form.php?id=<?= e($vehicle['id']) ?>">Edit</a>
    </div>
  </section>
  <aside class="v-card">
    <div class="v-card-media"><?= ui_logo_mark() ?></div>
    <div class="v-card-body"><h3><?= e($vehicle['model']) ?></h3><p class="v-meta"><?= e($vehicle['type']) ?> · <?= (int) $vehicle['capacity'] ?> seats</p></div>
  </aside>
</div>
<?php ui_close(); ?>
