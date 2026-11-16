<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Driver.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$drivers = new Driver();
$driver = $drivers->find((int) ($_GET['id'] ?? 0));
if ($driver === null) {
    setFlash('That driver could not be found.', 'error');
    header('Location: ' . BASE_URL . '/admin/drivers.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('Invalid request. Please try again.', 'error');
    } else {
        try {
            $reason = $drivers->delete((int) $driver['driver_id']);
        } catch (Throwable $e) {
            error_log('Driver delete failed: ' . $e->getMessage());
            $reason = 'The driver could not be deleted. Please try again.';
        }
        if ($reason === null) {
            setFlash('Driver deleted.', 'success');
            header('Location: ' . BASE_URL . '/admin/drivers.php');
            exit();
        }
        setFlash($reason, 'error');
    }
    header('Location: ' . BASE_URL . '/admin/driver.php?id=' . (int) $driver['driver_id']);
    exit();
}

ui_open([
    'title' => $driver['full_name'],
    'heading' => $driver['full_name'],
    'active' => 'drivers',
    'breadcrumb' => 'Transport Officer › Driver',
]);
?>
<section class="summary-card">
  <div class="pay-brand">
    <?php if (!empty($driver['driver_photo_path'])): ?>
      <img class="photo-preview" src="<?= e(upload_url($driver['driver_photo_path'])) ?>" alt="<?= e($driver['full_name']) ?>" />
    <?php endif; ?>
    <h2 style="margin:0;"><?= e($driver['full_name']) ?></h2>
    <?= ui_status(Driver::label($driver['availability_status'])) ?>
  </div>
  <div class="detail-row"><span>Phone</span><strong><?= e($driver['phone']) ?></strong></div>
  <div class="detail-row"><span>Email</span><strong><?= e($driver['email']) ?></strong></div>
  <div class="detail-row"><span>NIC</span><strong><?= e($driver['nic_number']) ?></strong></div>
  <div class="detail-row"><span>Licence</span><strong><?= e($driver['license_number']) ?></strong></div>
  <div class="detail-row"><span>Expiry</span><strong><?= e(date('d M Y', strtotime((string) $driver['license_expiry_date']))) ?></strong></div>
  <div class="detail-row"><span>Address</span><strong><?= e($driver['address'] ?: '—') ?></strong></div>
  <div class="doc-grid">
    <?php foreach (Driver::FILES as $meta): ?>
      <?php if ($meta['column'] === 'driver_photo_path' || empty($driver[$meta['column']])) { continue; } ?>
      <figure>
        <img src="<?= e(upload_url($driver[$meta['column']])) ?>" alt="<?= e($meta['label']) ?>" />
        <figcaption><?= e($meta['label']) ?></figcaption>
      </figure>
    <?php endforeach; ?>
  </div>
  <div class="form-actions">
    <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/admin/drivers.php">Back</a>
    <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/driver-form.php?id=<?= (int) $driver['driver_id'] ?>">Edit</a>
    <form class="inline-delete" method="post" onsubmit="return confirm('Delete this driver and their login?')">
      <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
      <input type="hidden" name="action" value="delete" />
      <button class="btn btn-danger" type="submit">Delete</button>
    </form>
  </div>
</section>
<?php ui_close(); ?>
