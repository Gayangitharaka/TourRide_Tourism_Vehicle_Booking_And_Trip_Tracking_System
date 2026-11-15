<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_CUSTOMER);

$status = $_GET['status'] ?? 'All';
$rows = sample_customer_bookings();
if ($status !== 'All') {
    $rows = array_values(array_filter($rows, fn(array $row): bool => $row['status'] === $status));
}
$filters = ['All', 'Pending', 'Confirmed', 'In Progress', 'Completed', 'Cancelled'];

ui_open([
    'title' => 'My Bookings',
    'heading' => 'My Bookings',
    'active' => 'bookings',
    'breadcrumb' => 'Customer › Bookings',
]);
?>
<nav class="tabs" aria-label="Booking status">
  <?php foreach ($filters as $filter): ?>
    <a class="<?= $status === $filter ? 'is-active' : '' ?>" href="?status=<?= e($filter) ?>"><?= e($filter) ?></a>
  <?php endforeach; ?>
</nav>
<div class="table-card">
  <table class="data-table">
    <thead>
      <tr><th>ID</th><th>Date</th><th>Trip Type</th><th>Pickup / Destination</th><th>Status</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="6">No bookings with this status.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><?= e($row['id']) ?></td>
          <td><?= e($row['date']) ?></td>
          <td><?= e($row['type']) ?></td>
          <td><?= e($row['route']) ?></td>
          <td><?= ui_status($row['status']) ?></td>
          <td><a href="<?= e(BASE_URL) ?>/customer/booking.php?id=<?= e($row['id']) ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php ui_close(); ?>
