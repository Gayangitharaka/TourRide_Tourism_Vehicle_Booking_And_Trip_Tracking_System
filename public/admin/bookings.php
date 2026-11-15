<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$status = $_GET['status'] ?? 'All';
$rows = sample_admin_bookings();
if ($status !== 'All') {
    $rows = array_values(array_filter($rows, fn(array $row): bool => $row['status'] === $status));
}

ui_open([
    'title' => 'Bookings',
    'heading' => 'Bookings',
    'active' => 'bookings',
    'breadcrumb' => 'Transport Officer › Bookings',
]);
?>
<nav class="tabs">
  <?php foreach (['All', 'Pending', 'Confirmed', 'In Progress', 'Completed', 'Cancelled'] as $filter): ?>
    <a class="<?= $status === $filter ? 'is-active' : '' ?>" href="?status=<?= e($filter) ?>"><?= e($filter) ?></a>
  <?php endforeach; ?>
</nav>
<div class="table-card">
  <table class="data-table">
    <thead><tr><th>ID</th><th>Customer</th><th>Date</th><th>Trip Type</th><th>Pickup / Destination</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr><td colspan="7">No bookings with this status.</td></tr><?php endif; ?>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><?= e($row['id']) ?></td>
          <td><?= e($row['customer']) ?></td>
          <td><?= e($row['date']) ?></td>
          <td><?= e($row['type']) ?></td>
          <td><?= e($row['route']) ?></td>
          <td><?= ui_status($row['status']) ?></td>
          <td><a href="<?= e(BASE_URL) ?>/admin/booking.php?id=<?= e($row['id']) ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <div class="table-foot"><?= ui_pager() ?></div>
</div>
<?php ui_close(); ?>
