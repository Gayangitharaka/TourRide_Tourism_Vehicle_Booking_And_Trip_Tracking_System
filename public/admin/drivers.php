<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$status = $_GET['status'] ?? 'All';
$rows = sample_drivers();
if ($status !== 'All') {
    $rows = array_values(array_filter($rows, fn(array $row): bool => $row['status'] === $status));
}

ui_open([
    'title' => 'Drivers',
    'heading' => 'Driver Management',
    'active' => 'drivers',
    'breadcrumb' => 'Transport Officer › Drivers',
]);
?>
<div class="toolbar">
  <p class="page-lead">Licensed drivers available for assignment.</p>
  <a class="btn btn-primary btn-sm" href="<?= e(BASE_URL) ?>/admin/driver-form.php">+ Add Driver</a>
</div>
<nav class="tabs">
  <?php foreach (['All', 'Available', 'On Trip'] as $filter): ?>
    <a class="<?= $status === $filter ? 'is-active' : '' ?>" href="?status=<?= e($filter) ?>"><?= e($filter) ?></a>
  <?php endforeach; ?>
</nav>
<div class="table-card">
  <table class="data-table">
    <thead><tr><th>#</th><th>Name</th><th>Licence No.</th><th>Expiry Date</th><th>Phone</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><?= e($row['id']) ?></td>
          <td><?= e($row['name']) ?></td>
          <td><?= e($row['licence']) ?></td>
          <td><?= e($row['expiry']) ?></td>
          <td><?= e($row['phone']) ?></td>
          <td><?= ui_status($row['status']) ?></td>
          <td>
            <a href="<?= e(BASE_URL) ?>/admin/driver.php?id=<?= e($row['id']) ?>">View</a>
            · <a href="<?= e(BASE_URL) ?>/admin/driver-form.php?id=<?= e($row['id']) ?>">Edit</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <div class="table-foot"><?= ui_pager() ?></div>
</div>
<?php ui_close(); ?>
