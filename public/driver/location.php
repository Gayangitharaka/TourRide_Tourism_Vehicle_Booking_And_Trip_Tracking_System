<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/helpers/maps.php';
require_once __DIR__ . '/../../src/models/Booking.php';
ui_guard(ROLE_DRIVER);

$bookings = new Booking();
$driver = $bookings->driverForUser((int) getUserId());
$trip = $driver ? $bookings->activeTripForDriver((int) $driver['driver_id']) : null;
$point = $trip ? $bookings->latestLocation((int) $trip['trip_id']) : null;

ui_open([
    'title' => 'Location',
    'heading' => 'Update Location',
    'active' => 'location',
    'breadcrumb' => 'Driver › Location',
]);

if ($trip === null): ?>
  <section class="trip-panel">
    <p class="trip-kicker">Location</p>
    <h2>No trip is in progress</h2>
    <p class="page-lead">Start a trip before sharing a location. The customer and the transport officer can see that point only while the trip is running.</p>
    <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/driver/trips.php?tab=in-progress">My trips</a>
  </section>
<?php ui_close(); return; endif;

$reference = Booking::reference((int) $trip['booking_id']);
$vehicle = maps_vehicle($trip);
?>
<div class="split">
  <section>
    <div id="location-alert" class="alert alert-error" hidden></div>
    <?php if (maps_key() === ''): ?>
      <div class="alert alert-warning" role="status">Add GOOGLE_MAPS_API_KEY to the .env file to show the map. A shared point is still saved.</div>
    <?php endif; ?>
    <div
      id="live-map"
      class="live-map"
      data-mode="driver"
      data-auto="1"
      data-status="IN_PROGRESS"
      data-trip-id="<?= (int) $trip['trip_id'] ?>"
      data-csrf="<?= e(generateCsrfToken()) ?>"
      data-update-url="<?= e(BASE_URL) ?>/driver/location-update.php"
      <?php if ($point): ?>
        data-lat="<?= e((string) $point['latitude']) ?>"
        data-lng="<?= e((string) $point['longitude']) ?>"
      <?php endif; ?>
    ></div>
    <p class="field-hint" id="location-note">Your location is shared automatically while this trip is in progress. Allow location access if the browser asks. A new point is sent about every 20 seconds.</p>
    <button class="btn btn-outline" id="share-location" type="button" hidden>Try again</button>
  </section>
  <aside class="trip-panel">
    <p class="trip-kicker">Current trip</p>
    <h2><?= e($trip['customer_name']) ?></h2>
    <div class="detail-row"><span>Booking</span><strong><?= e($reference) ?></strong></div>
    <div class="detail-row"><span>Vehicle</span><strong><?= e($vehicle) ?></strong></div>
    <div class="detail-row"><span>Route</span><strong><?= e($trip['pickup_location'] . ' → ' . $trip['destination']) ?></strong></div>
    <div class="detail-row"><span>Status</span><strong><?= ui_status('In Progress') ?></strong></div>
    <div class="detail-row"><span>Last location</span><strong id="location-time"><?= e($point ? maps_time((string) $point['recorded_time']) : 'Not shared yet') ?></strong></div>
    <a class="btn btn-outline btn-full" style="margin-top:1rem;" href="<?= e(BASE_URL) ?>/driver/trips.php?tab=in-progress">Back to trips</a>
  </aside>
</div>
<?php
maps_scripts();
ui_close();
