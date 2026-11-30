<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Booking.php';
ui_guard(ROLE_CUSTOMER);

$bookings = new Booking();
$status = (string) ($_GET['status'] ?? 'All');
$rows = $bookings->forCustomer((int) getUserId(), $status);
$filters = ['All', 'Pending', 'Assigned', 'In Progress', 'Completed', 'Rejected'];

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
          <td><?= e(Booking::reference((int) $row['booking_id'])) ?></td>
          <td><?= e(date('d M Y', strtotime((string) $row['booking_date']))) ?></td>
          <td><?= e($row['trip_type']) ?></td>
          <td><?= e($row['pickup_location'] . ' → ' . $row['destination']) ?></td>
          <td><?= ui_status(Booking::label($row['status'])) ?></td>
          <td><a href="<?= e(BASE_URL) ?>/customer/booking.php?id=<?= (int) $row['booking_id'] ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php ui_close(); ?>
