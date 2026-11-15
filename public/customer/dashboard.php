<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_CUSTOMER);

$bookings = sample_customer_bookings();
$counts = ['Completed' => 0, 'In Progress' => 0, 'Pending' => 0];
foreach ($bookings as $booking) {
    if (isset($counts[$booking['status']])) {
        $counts[$booking['status']]++;
    }
}
$live = sample_customer_booking('BK003');

ui_open([
    'title' => 'Dashboard',
    'heading' => 'Dashboard',
    'active' => 'dashboard',
    'breadcrumb' => 'Customer',
]);
?>
<div class="stat-grid">
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/customer/bookings.php">
    <div class="stat-icon stat-icon-blue"><?= ui_icon('list') ?></div>
    <div><div class="stat-value"><?= count($bookings) ?></div><div class="stat-label">My Bookings</div></div>
  </a>
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/customer/tracking.php">
    <div class="stat-icon stat-icon-orange"><?= ui_icon('pin') ?></div>
    <div><div class="stat-value"><?= (int) $counts['In Progress'] ?></div><div class="stat-label">In Progress</div></div>
  </a>
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/customer/bookings.php?status=Completed">
    <div class="stat-icon stat-icon-green"><?= ui_icon('calendar') ?></div>
    <div><div class="stat-value"><?= (int) $counts['Completed'] ?></div><div class="stat-label">Completed</div></div>
  </a>
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/customer/bookings.php?status=Pending">
    <div class="stat-icon stat-icon-red"><?= ui_icon('bell') ?></div>
    <div><div class="stat-value"><?= (int) $counts['Pending'] ?></div><div class="stat-label">Pending</div></div>
  </a>
</div>
<div class="two-col">
  <section class="table-card">
    <table class="data-table">
      <thead><tr><th>ID</th><th>Date</th><th>Trip</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($bookings as $booking): ?>
          <tr>
            <td><?= e($booking['id']) ?></td>
            <td><?= e($booking['date']) ?></td>
            <td><?= e($booking['route']) ?></td>
            <td><?= ui_status($booking['status']) ?></td>
            <td><a href="<?= e(BASE_URL) ?>/customer/booking.php?id=<?= e($booking['id']) ?>">View</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <?php if ($live): ?>
    <aside class="trip-panel">
      <p class="trip-kicker">Live trip</p>
      <h2><?= e($live['id']) ?></h2>
      <div class="detail-row"><span>Vehicle</span><strong><?= e($live['vehicle']) ?></strong></div>
      <div class="detail-row"><span>Driver</span><strong><?= e($live['driver']) ?></strong></div>
      <div class="detail-row"><span>Route</span><strong><?= e($live['route']) ?></strong></div>
      <a class="btn btn-primary btn-full" style="margin-top:1rem;" href="<?= e(BASE_URL) ?>/customer/tracking.php?ref=<?= e($live['id']) ?>">Live Tracking</a>
      <a class="btn btn-outline btn-full" style="margin-top:0.6rem;" href="<?= e(BASE_URL) ?>/customer/book.php">Book a Ride</a>
    </aside>
  <?php endif; ?>
</div>
<?php ui_close(); ?>
