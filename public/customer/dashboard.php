<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/helpers/maps.php';
require_once __DIR__ . '/../../src/models/Booking.php';
ui_guard(ROLE_CUSTOMER);

$bookingModel = new Booking();
$bookings = $bookingModel->forCustomer((int) getUserId());
$counts = ['COMPLETED' => 0, 'IN_PROGRESS' => 0, 'PENDING' => 0];
$live = null;
$assigned = null;
foreach ($bookings as $booking) {
    if (isset($counts[$booking['status']])) {
        $counts[$booking['status']]++;
    }
    if ($live === null && $booking['status'] === 'IN_PROGRESS') {
        $live = $booking;
    }
    if ($assigned === null && $booking['status'] === 'ASSIGNED') {
        $assigned = $booking;
    }
}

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
    <div><div class="stat-value"><?= (int) $counts['IN_PROGRESS'] ?></div><div class="stat-label">In Progress</div></div>
  </a>
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/customer/bookings.php?status=Completed">
    <div class="stat-icon stat-icon-green"><?= ui_icon('calendar') ?></div>
    <div><div class="stat-value"><?= (int) $counts['COMPLETED'] ?></div><div class="stat-label">Completed</div></div>
  </a>
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/customer/bookings.php?status=Pending">
    <div class="stat-icon stat-icon-red"><?= ui_icon('bell') ?></div>
    <div><div class="stat-value"><?= (int) $counts['PENDING'] ?></div><div class="stat-label">Pending</div></div>
  </a>
</div>
<div class="two-col">
  <section class="table-card">
    <table class="data-table">
      <thead><tr><th>ID</th><th>Date</th><th>Trip</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php if (!$bookings): ?>
          <tr><td colspan="5">No bookings yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($bookings as $booking): ?>
          <tr>
            <td><?= e(Booking::reference((int) $booking['booking_id'])) ?></td>
            <td><?= e(date('d M Y', strtotime((string) $booking['booking_date']))) ?></td>
            <td><?= e($booking['pickup_location'] . ' → ' . $booking['destination']) ?></td>
            <td><?= ui_status(Booking::label($booking['status'])) ?></td>
            <td><a href="<?= e(BASE_URL) ?>/customer/booking.php?id=<?= (int) $booking['booking_id'] ?>">View</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <?php if ($live): ?>
    <aside class="trip-panel">
      <p class="trip-kicker">Live trip</p>
      <h2><?= e(Booking::reference((int) $live['booking_id'])) ?></h2>
      <div class="detail-row"><span>Vehicle</span><strong><?= e(trim(($live['vehicle_make'] ?? '') . ' ' . ($live['vehicle_model'] ?? '')) ?: 'Not assigned') ?></strong></div>
      <div class="detail-row"><span>Driver</span><strong><?= e($live['driver_name'] ?: 'Not assigned') ?></strong></div>
      <?php if (!empty($live['driver_phone'])): ?>
        <div class="detail-row"><span>Driver phone</span><strong><a href="tel:<?= e(preg_replace('/\s+/', '', (string) $live['driver_phone'])) ?>"><?= e($live['driver_phone']) ?></a></strong></div>
      <?php endif; ?>
      <div class="detail-row"><span>Route</span><strong><?= e($live['pickup_location'] . ' → ' . $live['destination']) ?></strong></div>
      <a class="btn btn-primary btn-full" style="margin-top:1rem;" href="<?= e(BASE_URL) ?>/customer/tracking.php?id=<?= (int) $live['booking_id'] ?>">Live Tracking</a>
      <a class="btn btn-outline btn-full" style="margin-top:0.6rem;" href="<?= e(BASE_URL) ?>/customer/book.php">Book a Ride</a>
    </aside>
  <?php elseif ($assigned): ?>
    <aside class="trip-panel">
      <p class="trip-kicker">Driver on the way</p>
      <h2><?= e(Booking::reference((int) $assigned['booking_id'])) ?></h2>
      <p class="page-lead">Your driver is coming to the pickup. Live tracking starts when the trip begins.</p>
      <div class="detail-row"><span>Driver</span><strong><?= e($assigned['driver_name'] ?: 'Not assigned') ?></strong></div>
      <?php if (!empty($assigned['driver_phone'])): ?>
        <div class="detail-row"><span>Driver phone</span><strong><a href="<?= e(maps_phone_href((string) $assigned['driver_phone'])) ?>"><?= e($assigned['driver_phone']) ?></a></strong></div>
      <?php endif; ?>
      <div class="detail-row"><span>Vehicle</span><strong><?= e(maps_vehicle($assigned)) ?></strong></div>
      <div class="detail-row"><span>Pickup</span><strong><?= e($assigned['pickup_location']) ?></strong></div>
      <a class="btn btn-primary btn-full" style="margin-top:1rem;" href="<?= e(BASE_URL) ?>/customer/booking.php?id=<?= (int) $assigned['booking_id'] ?>">View booking</a>
    </aside>
  <?php else: ?>
    <aside class="trip-panel">
      <p class="trip-kicker">Next ride</p>
      <h2>Book a vehicle</h2>
      <p class="page-lead">Send a request with the pickup, destination, date, and passenger count. A transport officer assigns the vehicle and driver.</p>
      <a class="btn btn-primary btn-full" href="<?= e(BASE_URL) ?>/customer/book.php">Book a Ride</a>
    </aside>
  <?php endif; ?>
</div>
<?php ui_close(); ?>
