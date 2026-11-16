<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Driver.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$drivers = new Driver();
$status = (string) ($_GET['status'] ?? 'All');
$rows = $drivers->all($status);

ui_open([
    'title' => 'Drivers',
    'heading' => 'Driver Management',
    'active' => 'drivers',
    'breadcrumb' => 'Transport Officer › Drivers',
]);
?>
<div class="toolbar">
  <p class="page-lead">Licensed drivers, their documents, and who can be assigned.</p>
  <a class="btn btn-primary btn-sm" href="<?= e(BASE_URL) ?>/admin/driver-form.php">+ Add Driver</a>
</div>
<nav class="tabs">
  <?php foreach (['All', 'Available', 'On Trip'] as $filter): ?>
    <a class="<?= $status === $filter ? 'is-active' : '' ?>" href="?status=<?= e($filter) ?>"><?= e($filter) ?></a>
  <?php endforeach; ?>
</nav>
<div class="table-card">
  <table class="data-table">
    <thead><tr><th></th><th>Name</th><th>Licence No.</th><th>Expiry Date</th><th>Phone</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php if ($rows === []): ?>
        <tr><td colspan="7" class="empty-state">No drivers in this list yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td>
            <?php if (!empty($row['driver_photo_path'])): ?>
              <img class="record-thumb" src="<?= e(upload_url($row['driver_photo_path'])) ?>" alt="" />
            <?php else: ?>
              <span class="thumb-fallback"></span>
            <?php endif; ?>
          </td>
          <td><?= e($row['full_name']) ?></td>
          <td><?= e($row['license_number']) ?></td>
          <td><?= e(date('d M Y', strtotime((string) $row['license_expiry_date']))) ?></td>
          <td><?= e($row['phone']) ?></td>
          <td><?= ui_status(Driver::label($row['availability_status'])) ?></td>
          <td class="row-actions">
            <a href="<?= e(BASE_URL) ?>/admin/driver.php?id=<?= (int) $row['driver_id'] ?>">View</a>
            <a href="<?= e(BASE_URL) ?>/admin/driver-form.php?id=<?= (int) $row['driver_id'] ?>">Edit</a>
            <form class="inline-delete" method="post" action="<?= e(BASE_URL) ?>/admin/driver.php?id=<?= (int) $row['driver_id'] ?>" onsubmit="return confirm('Delete this driver and their login?')">
              <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
              <input type="hidden" name="action" value="delete" />
              <button class="text-action text-action-danger" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php ui_close(); ?>
