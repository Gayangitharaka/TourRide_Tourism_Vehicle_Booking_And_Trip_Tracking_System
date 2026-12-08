<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/helpers/maps.php';
require_once __DIR__ . '/../../src/models/Booking.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$bookings = new Booking();
$requested = maps_booking_id();
$trip = $requested > 0 ? $bookings->tripByBooking($requested) : null;
if ($requested > 0 && $trip === null) {
    setFlash('That trip could not be found.', 'error');
    header('Location: ' . BASE_URL . '/admin/tracking.php');
    exit();
}

ui_open([
    'title' => 'Live Tracking',
    'heading' => 'Live Trip Tracking',
    'active' => 'trips',
    'breadcrumb' => 'Transport Officer › Tracking',
]);

if ($trip === null):
    $trips = $bookings->inProgressTrips();
    ?>
    <p class="page-lead">Trips that are in progress. Open one to see the latest location shared by the driver.</p>
    <div class="table-card">
      <table class="data-table">
        <thead><tr><th>Booking</th><th>Customer</th><th>Route</th><th>Driver</th><th></th></tr></thead>
        <tbody>
          <?php if (!$trips): ?>
            <tr><td colspan="5">No trip is in progress.</td></tr>
          <?php endif; ?>
          <?php foreach ($trips as $row): ?>
            <tr>
              <td><?= e(Booking::reference((int) $row['booking_id'])) ?></td>
              <td><?= e($row['customer_name']) ?></td>
              <td><?= e($row['pickup_location'] . ' → ' . $row['destination']) ?></td>
              <td><?= e($row['driver_name']) ?></td>
              <td><a href="<?= e(BASE_URL) ?>/admin/tracking.php?id=<?= (int) $row['booking_id'] ?>">Track</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    ui_close();
    return;
endif;

$point = $bookings->latestLocation((int) $trip['trip_id']);
$pointUrl = BASE_URL . '/admin/tracking-point.php?id=' . (int) $trip['booking_id'];
$backUrl = BASE_URL . '/admin/booking.php?id=' . (int) $trip['booking_id'];
$backLabel = 'View booking';
$audience = 'officer';
require __DIR__ . '/../../src/views/live_tracking.php';
ui_close();
