<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Vehicle.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$vehicles = new Vehicle();
$status = (string) ($_GET['status'] ?? 'All');
$rows = $vehicles->all($status);

ui_open([
    'title' => 'Vehicles',
    'heading' => 'Vehicle Management',
    'active' => 'vehicles',
    'breadcrumb' => 'Transport Officer › Vehicles',
]);
?>
<div class="toolbar">
  <p class="page-lead">Registration, capacity, photos, and current fleet status.</p>
  <a class="btn btn-primary btn-sm" href="<?= e(BASE_URL) ?>/admin/vehicle-form.php">Add Vehicle</a>
</div>
<nav class="tabs">
  <?php foreach (['All', 'Available', 'In Service', 'Maintenance'] as $filter): ?>
    <a class="<?= $status === $filter ? 'is-active' : '' ?>" href="?status=<?= e($filter) ?>"><?= e($filter) ?></a>
  <?php endforeach; ?>
</nav>
<div class="table-card">
  <table class="data-table">
    <thead><tr><th></th><th>Reg. No.</th><th>Model</th><th>Type</th><th>Capacity</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php if ($rows === []): ?>
        <tr><td colspan="7" class="empty-state">No vehicles in this list yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td>
            <?php if (!empty($row['vehicle_image_path'])): ?>
              <img class="record-thumb" src="<?= e(upload_url($row['vehicle_image_path'])) ?>" alt="" />
            <?php else: ?>
              <span class="thumb-fallback"></span>
            <?php endif; ?>
          </td>
          <td><?= e($row['registration_number']) ?></td>
          <td><?= e($row['make'] . ' ' . $row['model']) ?></td>
          <td><?= e($row['vehicle_type']) ?></td>
          <td><?= (int) $row['capacity'] ?></td>
          <td><?= ui_status(Vehicle::label($row['status'])) ?></td>
          <td class="row-actions">
            <a href="<?= e(BASE_URL) ?>/admin/vehicle.php?id=<?= (int) $row['vehicle_id'] ?>">View</a>
            <a href="<?= e(BASE_URL) ?>/admin/vehicle-form.php?id=<?= (int) $row['vehicle_id'] ?>">Edit</a>
            <form class="inline-delete" method="post" action="<?= e(BASE_URL) ?>/admin/vehicle.php?id=<?= (int) $row['vehicle_id'] ?>" onsubmit="return confirm('Delete this vehicle?')">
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
