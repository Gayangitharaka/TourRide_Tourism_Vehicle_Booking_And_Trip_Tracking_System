<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$existing = sample_driver((string) ($_GET['id'] ?? ''));

ui_open([
    'title' => $existing ? 'Edit Driver' : 'Add Driver',
    'heading' => $existing ? 'Edit Driver' : 'Add New Driver',
    'active' => 'drivers',
    'breadcrumb' => 'Transport Officer › Driver',
]);
?>
<form class="form-card" method="get" action="<?= e(BASE_URL) ?>/admin/drivers.php">
  <input type="hidden" name="saved" value="1" />
  <div class="form-grid">
    <div class="form-group"><label class="form-label" for="name">Full Name *</label><input class="form-control" id="name" name="name" required placeholder="e.g. Kasun Perera" value="<?= e($existing['name'] ?? '') ?>" /></div>
    <div class="form-group"><label class="form-label" for="phone">Phone Number *</label><input class="form-control" id="phone" name="phone" required placeholder="e.g. 0771234567" value="<?= e($existing['phone'] ?? '') ?>" /></div>
    <div class="form-group"><label class="form-label" for="email">Email Address</label><input class="form-control" id="email" name="email" placeholder="e.g. kasun@example.com" value="<?= e($existing['email'] ?? '') ?>" /></div>
    <div class="form-group"><label class="form-label" for="address">Address</label><input class="form-control" id="address" name="address" placeholder="e.g. No. 12, Colombo Road" value="<?= e($existing['address'] ?? '') ?>" /></div>
    <div class="form-group"><label class="form-label" for="nic">NIC Number *</label><input class="form-control" id="nic" name="nic" required placeholder="e.g. 901234567V" value="<?= e($existing['nic'] ?? '') ?>" /></div>
    <div class="form-group"><label class="form-label" for="licence">Driving Licence No. *</label><input class="form-control" id="licence" name="licence" required placeholder="e.g. B1234567" value="<?= e($existing['licence'] ?? '') ?>" /></div>
    <div class="form-group"><label class="form-label" for="expiry">Licence Expiry Date *</label><input class="form-control" id="expiry" type="date" name="expiry" required /></div>
    <div class="form-group">
      <label class="form-label" for="status">Status *</label>
      <select class="form-control" id="status" name="status">
        <?php foreach (['Active', 'Available', 'On Trip'] as $option): ?>
          <option <?= ($existing['status'] ?? 'Active') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <h2 style="margin-top:0.5rem;">Document Uploads</h2>
  <?php foreach (['NIC (Front Side)', 'NIC (Back Side)', 'Driving Licence (Front Side)', 'Driving Licence (Back Side)', 'Driver Photo (Selfie)'] as $label): ?>
    <div class="file-row">
      <span><?= e($label) ?></span>
      <input type="file" aria-label="<?= e($label) ?>" />
    </div>
  <?php endforeach; ?>
  <div class="form-actions">
    <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/admin/drivers.php">Cancel</a>
    <button class="btn btn-primary" type="submit">Save Driver</button>
  </div>
</form>
<?php ui_close(); ?>
