<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Booking.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$trips = (new Booking())->allTrips();

ui_open([
    'title' => 'Trips',
    'heading' => 'Trips',
    'active' => 'trips',
    'breadcrumb' => 'Transport Officer › Trips',
]);
?>
<p class="page-lead">Trips created when a vehicle and driver are assigned to a booking.</p>
<div class="table-card">
  <table class="data-table">
    <thead><tr><th>Booking</th><th>Customer</th><th>Route</th><th>Driver</th><th>Vehicle</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php if (!$trips): ?>
        <tr><td colspan="7">No trips yet. Assign a vehicle and driver from a pending booking.</td></tr>
      <?php endif; ?>
      <?php foreach ($trips as $trip): ?>
        <tr>
          <td><?= e(Booking::reference((int) $trip['booking_id'])) ?></td>
          <td><?= e($trip['customer_name']) ?></td>
          <td><?= e($trip['pickup_location'] . ' → ' . $trip['destination']) ?></td>
          <td><?= e($trip['driver_name']) ?></td>
          <td><?= e($trip['vehicle_make'] . ' ' . $trip['vehicle_model']) ?></td>
          <td><?= ui_status(Booking::tripLabel($trip['trip_status'])) ?></td>
          <td>
            <a href="<?= e(BASE_URL) ?>/admin/booking.php?id=<?= (int) $trip['booking_id'] ?>">View</a>
            <?php if ($trip['trip_status'] === 'IN_PROGRESS'): ?>
              · <a href="<?= e(BASE_URL) ?>/admin/tracking.php?id=<?= (int) $trip['booking_id'] ?>">Track</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php ui_close(); ?>
