<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$driver = sample_driver((string) ($_GET['id'] ?? 'D001')) ?? sample_drivers()[0];

ui_open([
    'title' => $driver['name'],
    'heading' => $driver['name'],
    'active' => 'drivers',
    'breadcrumb' => 'Transport Officer › Driver',
]);
?>
<section class="summary-card">
  <div class="pay-brand"><h2 style="margin:0;"><?= e($driver['id']) ?></h2><?= ui_status($driver['status']) ?></div>
  <div class="detail-row"><span>Phone</span><strong><?= e($driver['phone']) ?></strong></div>
  <div class="detail-row"><span>Email</span><strong><?= e($driver['email']) ?></strong></div>
  <div class="detail-row"><span>NIC</span><strong><?= e($driver['nic']) ?></strong></div>
  <div class="detail-row"><span>Licence</span><strong><?= e($driver['licence']) ?></strong></div>
  <div class="detail-row"><span>Expiry</span><strong><?= e($driver['expiry']) ?></strong></div>
  <div class="detail-row"><span>Address</span><strong><?= e($driver['address']) ?></strong></div>
  <div class="form-actions">
    <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/admin/drivers.php">Back</a>
    <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/driver-form.php?id=<?= e($driver['id']) ?>">Edit</a>
  </div>
</section>
<?php ui_close(); ?>
