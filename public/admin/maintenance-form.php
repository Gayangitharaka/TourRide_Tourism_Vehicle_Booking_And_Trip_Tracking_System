<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$record = null;
foreach (sample_maintenance() as $row) {
    if ($row['id'] === ($_GET['id'] ?? '')) {
        $record = $row;
    }
}

ui_open([
    'title' => 'Record Maintenance',
    'heading' => $record ? 'Maintenance ' . $record['id'] : 'Record Maintenance',
    'active' => 'maintenance',
    'breadcrumb' => 'Transport Officer › Maintenance',
]);
?>
<form class="form-card" method="get" action="<?= e(BASE_URL) ?>/admin/maintenance.php">
  <input type="hidden" name="saved" value="1" />
  <div class="form-grid">
    <div class="form-group">
      <label class="form-label" for="vehicle">Vehicle *</label>
      <select class="form-control" id="vehicle" name="vehicle">
        <?php foreach (sample_fleet() as $vehicle): ?>
          <option <?= ($record['vehicle'] ?? '') === $vehicle['model'] ? 'selected' : '' ?>><?= e($vehicle['model']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="service">Service *</label>
      <input class="form-control" id="service" name="service" required value="<?= e($record['service'] ?? 'Oil Service') ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="last">Last Service</label>
      <input class="form-control" id="last" type="date" name="last" value="2026-10-12" />
    </div>
    <div class="form-group">
      <label class="form-label" for="next">Next Service</label>
      <input class="form-control" id="next" type="date" name="next" value="2027-01-12" />
    </div>
    <div class="form-group">
      <label class="form-label" for="mileage">Mileage</label>
      <input class="form-control" id="mileage" name="mileage" value="<?= e($record['mileage'] ?? '85,000 km') ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="status">Status</label>
      <select class="form-control" id="status" name="status">
        <?php foreach (['OK', 'Due Soon'] as $option): ?>
          <option <?= ($record['status'] ?? 'OK') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group span-2">
      <label class="form-label" for="notes">Notes</label>
      <textarea class="form-control" id="notes" name="notes" placeholder="Parts replaced, workshop, or follow-up"></textarea>
    </div>
  </div>
  <div class="form-actions">
    <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/admin/maintenance.php">Cancel</a>
    <button class="btn btn-primary" type="submit">Save Record</button>
  </div>
</form>
<?php ui_close(); ?>
