<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$existing = sample_fleet_item((string) ($_GET['id'] ?? ''));
$editing = $existing !== null;

ui_open([
    'title' => $editing ? 'Edit Vehicle' : 'Add Vehicle',
    'heading' => $editing ? 'Edit Vehicle' : 'Add New Vehicle',
    'active' => 'vehicles',
    'breadcrumb' => 'Transport Officer › Vehicle',
]);
?>
<form class="form-card" method="get" action="<?= e(BASE_URL) ?>/admin/vehicles.php">
  <input type="hidden" name="saved" value="1" />
  <div class="form-grid">
    <div class="form-group">
      <label class="form-label" for="reg">Registration Number *</label>
      <input class="form-control" id="reg" name="reg" required placeholder="e.g. CBA 1234" value="<?= e($existing['reg'] ?? '') ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="model">Make / Model *</label>
      <input class="form-control" id="model" name="model" required placeholder="e.g. Toyota Corolla" value="<?= e($existing['model'] ?? '') ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="type">Vehicle Type *</label>
      <select class="form-control" id="type" name="type">
        <?php foreach (['Car', 'SUV', 'Van', 'Bus', 'Minibus'] as $option): ?>
          <option <?= ($existing['type'] ?? 'Car') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="fuel">Fuel Type *</label>
      <select class="form-control" id="fuel" name="fuel">
        <?php foreach (['Petrol', 'Diesel', 'Hybrid'] as $option): ?>
          <option <?= ($existing['fuel'] ?? 'Petrol') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="purchased">Purchase Date</label>
      <input class="form-control" id="purchased" type="date" name="purchased" />
    </div>
    <div class="form-group">
      <label class="form-label" for="seats">Seating Capacity *</label>
      <input class="form-control" id="seats" name="seats" required placeholder="e.g. 4" value="<?= e((string) ($existing['capacity'] ?? '')) ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="mileage">Current Mileage *</label>
      <input class="form-control" id="mileage" name="mileage" required placeholder="e.g. 45000" value="<?= e($existing['mileage'] ?? '') ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="status">Status *</label>
      <select class="form-control" id="status" name="status">
        <?php foreach (['Available', 'In Service', 'Maintenance'] as $option): ?>
          <option <?= ($existing['status'] ?? 'Available') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group span-2">
      <label class="form-label">Vehicle Image</label>
      <div class="upload-box">
        <strong>Click to upload vehicle image</strong>
        or drag and drop<br>JPG/PNG up to 5MB<br>(Recommended size: 800×600)
        <input type="file" accept=".jpg,.jpeg,.png" style="margin-top:0.7rem;" />
      </div>
    </div>
  </div>
  <div class="form-actions">
    <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/admin/vehicles.php">Cancel</a>
    <button class="btn btn-primary" type="submit">Save Vehicle</button>
  </div>
</form>
<?php ui_close(); ?>
