<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$status = $_GET['status'] ?? 'All';
$rows = sample_fleet();
if ($status !== 'All') {
    $rows = array_values(array_filter($rows, fn(array $row): bool => $row['status'] === $status));
}

ui_open([
    'title' => 'Vehicles',
    'heading' => 'Vehicle Management',
    'active' => 'vehicles',
    'breadcrumb' => 'Transport Officer › Vehicles',
]);
?>
<div class="toolbar">
  <p class="page-lead">Registration, capacity, and current fleet status.</p>
  <a class="btn btn-primary btn-sm" href="<?= e(BASE_URL) ?>/admin/vehicle-form.php">Add Vehicle</a>
</div>
<nav class="tabs">
  <?php foreach (['All', 'Available', 'In Service', 'Maintenance'] as $filter): ?>
    <a class="<?= $status === $filter ? 'is-active' : '' ?>" href="?status=<?= e($filter) ?>"><?= e($filter) ?></a>
  <?php endforeach; ?>
</nav>
<div class="table-card">
  <table class="data-table">
    <thead><tr><th>#</th><th>Reg. No.</th><th>Model</th><th>Type</th><th>Capacity</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><?= e($row['id']) ?></td>
          <td><?= e($row['reg']) ?></td>
          <td><?= e($row['model']) ?></td>
          <td><?= e($row['type']) ?></td>
          <td><?= (int) $row['capacity'] ?></td>
          <td><?= ui_status($row['status']) ?></td>
          <td>
            <a href="<?= e(BASE_URL) ?>/admin/vehicle.php?id=<?= e($row['id']) ?>">View</a>
            · <a href="<?= e(BASE_URL) ?>/admin/vehicle-form.php?id=<?= e($row['id']) ?>">Edit</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <div class="table-foot"><?= ui_pager() ?></div>
</div>
<?php ui_close(); ?>
