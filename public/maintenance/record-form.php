<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_MAINTENANCE_OFFICER);

$record = null;
foreach (sample_maintenance() as $row) {
    if ($row['id'] === ($_GET['id'] ?? '')) {
        $record = $row;
    }
}
$selectedVehicle = $_GET['vehicle'] ?? ($record['vehicle'] ?? 'Toyota Corolla');

ui_open([
    'title' => 'Record Maintenance',
    'heading' => $record ? 'Maintenance ' . $record['id'] : 'Record Maintenance',
    'active' => 'records',
    'breadcrumb' => 'Maintenance Officer',
]);
?>
<form class="form-card" method="get" action="<?= e(BASE_URL) ?>/maintenance/records.php">
  <input type="hidden" name="saved" value="1" />
  <div class="form-grid">
    <div class="form-group">
      <label class="form-label" for="vehicle">Vehicle *</label>
      <select class="form-control" id="vehicle" name="vehicle">
        <?php foreach (['Toyota Corolla', 'Toyota Hiace', 'Nissan Sunny', 'KIA', 'BMW', 'Hyundai Staria', 'SUV'] as $option): ?>
          <option <?= $selectedVehicle === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label class="form-label" for="service">Service *</label><input class="form-control" id="service" name="service" required value="<?= e($record['service'] ?? 'Oil Service') ?>" /></div>
    <div class="form-group"><label class="form-label" for="last">Last Service</label><input class="form-control" id="last" type="date" name="last" value="2026-10-12" /></div>
    <div class="form-group"><label class="form-label" for="next">Next Service</label><input class="form-control" id="next" type="date" name="next" value="2027-01-12" /></div>
    <div class="form-group"><label class="form-label" for="mileage">Mileage</label><input class="form-control" id="mileage" name="mileage" value="<?= e($record['mileage'] ?? '') ?>" /></div>
    <div class="form-group">
      <label class="form-label" for="status">Status</label>
      <select class="form-control" id="status" name="status">
        <?php foreach (['OK', 'Due Soon'] as $option): ?>
          <option <?= ($record['status'] ?? '') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="form-actions">
    <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/maintenance/records.php">Cancel</a>
    <button class="btn btn-primary" type="submit">Save Record</button>
  </div>
</form>
<?php ui_close(); ?>
