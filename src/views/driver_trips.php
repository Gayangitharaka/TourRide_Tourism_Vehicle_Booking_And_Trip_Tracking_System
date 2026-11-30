<?php
require_once __DIR__ . '/../models/Booking.php';

$bookings = new Booking();
$driver = $bookings->driverForUser((int) getUserId());
$tab = (string) ($_GET['tab'] ?? 'all');
$trips = $driver ? $bookings->tripsForDriver((int) $driver['driver_id'], $tab) : [];
$selectedId = (int) ($_GET['trip'] ?? 0);
$current = null;
foreach ($trips as $trip) {
    if ($selectedId > 0 && (int) $trip['trip_id'] === $selectedId) {
        $current = $trip;
        break;
    }
}
if ($current === null) {
    foreach ($trips as $trip) {
        if (in_array($trip['trip_status'], ['IN_PROGRESS', 'ASSIGNED'], true)) {
            $current = $trip;
            break;
        }
    }
}
$tabs = [
    'all' => 'All',
    'upcoming' => 'Upcoming',
    'in-progress' => 'In Progress',
    'completed' => 'Completed',
];
?>
<p class="page-lead">Trips assigned to you by the transport officer.</p>
<nav class="tabs" aria-label="Trip status">
  <?php foreach ($tabs as $key => $label): ?>
    <a class="<?= $tab === $key ? 'is-active' : '' ?>" href="?tab=<?= e($key) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
<div class="trip-layout">
  <div class="table-card">
    <table class="data-table">
      <thead>
        <tr><th>#</th><th>Date &amp; Time</th><th>Pickup → Destination</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (!$trips): ?>
          <tr><td colspan="5">No trips in this tab.</td></tr>
        <?php endif; ?>
        <?php foreach ($trips as $trip): ?>
          <tr>
            <td><?= e(Booking::reference((int) $trip['booking_id'])) ?></td>
            <td><?= e(date('d M Y', strtotime((string) $trip['booking_date']))) ?><br><?= e(date('h:i A', strtotime((string) $trip['booking_time']))) ?></td>
            <td><?= e($trip['pickup_location'] . ' → ' . $trip['destination']) ?></td>
            <td><?= ui_status(Booking::tripLabel($trip['trip_status'])) ?></td>
            <td><a href="?tab=<?= e($tab) ?>&trip=<?= (int) $trip['trip_id'] ?>">View</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($current): ?>
    <aside class="trip-panel">
      <p class="trip-kicker"><?= $current['trip_status'] === 'IN_PROGRESS' ? 'Current Trip' : 'Assigned Trip' ?></p>
      <h2><?= e(Booking::reference((int) $current['booking_id'])) ?> <?= ui_status(Booking::tripLabel($current['trip_status'])) ?></h2>
      <div class="detail-row"><span>Vehicle</span><strong><?= e($current['vehicle_make'] . ' ' . $current['vehicle_model'] . ' · ' . $current['registration_number']) ?></strong></div>
      <div class="detail-row"><span>Customer</span><strong><?= e($current['customer_name']) ?></strong></div>
      <div class="detail-row"><span>Phone</span><strong><?= e($current['customer_phone'] ?: '—') ?></strong></div>
      <div class="detail-row"><span>Booked</span><strong><?= e(date('d M Y', strtotime((string) $current['booking_date']))) ?>, <?= e(date('h:i A', strtotime((string) $current['booking_time']))) ?></strong></div>
      <div class="detail-row"><span>Passengers</span><strong><?= (int) $current['passenger_count'] ?></strong></div>
      <div class="detail-row"><span>Route</span><strong><?= e($current['pickup_location'] . ' → ' . $current['destination']) ?></strong></div>
    </aside>
  <?php endif; ?>
</div>
