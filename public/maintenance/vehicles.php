<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_MAINTENANCE_OFFICER);

$status = $_GET['status'] ?? 'All';
$rows = sample_fleet();
if ($status !== 'All') {
    $rows = array_values(array_filter($rows, fn(array $row): bool => $row['status'] === $status));
}

ui_open([
    'title' => 'Vehicles',
    'heading' => 'Vehicles',
    'active' => 'vehicles',
    'breadcrumb' => 'Maintenance Officer › Vehicles',
]);
?>
<nav class="tabs">
  <?php foreach (['All', 'Available', 'In Service', 'Maintenance'] as $filter): ?>
    <a class="<?= $status === $filter ? 'is-active' : '' ?>" href="?status=<?= e($filter) ?>"><?= e($filter) ?></a>
  <?php endforeach; ?>
</nav>
<div class="table-card">
  <table class="data-table">
    <thead><tr><th>#</th><th>Reg. No.</th><th>Model</th><th>Type</th><th>Mileage</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><?= e($row['id']) ?></td>
          <td><?= e($row['reg']) ?></td>
          <td><?= e($row['model']) ?></td>
          <td><?= e($row['type']) ?></td>
          <td><?= e($row['mileage']) ?> km</td>
          <td><?= ui_status($row['status']) ?></td>
          <td><a href="<?= e(BASE_URL) ?>/maintenance/record-form.php?vehicle=<?= e($row['model']) ?>">Record service</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php ui_close(); ?>
