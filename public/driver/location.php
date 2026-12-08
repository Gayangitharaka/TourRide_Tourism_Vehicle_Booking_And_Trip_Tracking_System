<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/helpers/maps.php';
require_once __DIR__ . '/../../src/models/Booking.php';
ui_guard(ROLE_DRIVER);

$bookings = new Booking();
$driver = $bookings->driverForUser((int) getUserId());

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'start') {
    $tripId = (int) ($_POST['trip_id'] ?? 0);
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('Invalid request. Please try again.', 'error');
    } elseif ($driver === null) {
        setFlash('Your driver profile could not be found.', 'error');
    } else {
        try {
            $reason = $bookings->startTrip((int) $driver['driver_id'], $tripId, (string) ($_POST['start_odometer'] ?? ''));
            setFlash($reason ?? 'Trip started. Your location is being shared.', $reason ? 'error' : 'success');
        } catch (Throwable $e) {
            error_log('Trip start failed: ' . $e->getMessage());
            setFlash('The trip could not be started. Please try again.', 'error');
        }
    }
    header('Location: ' . BASE_URL . '/driver/location.php');
    exit();
}

$trip = $driver ? $bookings->activeTripForDriver((int) $driver['driver_id']) : null;
$pickupTrip = $trip ? null : ($driver ? $bookings->assignedTripForDriver((int) $driver['driver_id']) : null);
$point = $trip ? $bookings->latestLocation((int) $trip['trip_id']) : null;

ui_open([
    'title' => 'Location',
    'heading' => 'Update Location',
    'active' => 'location',
    'breadcrumb' => 'Driver › Location',
]);

if ($trip === null && $pickupTrip): ?>
<div class="split">
  <section>
    <div id="location-alert" class="alert alert-error" hidden></div>
    <?php if (maps_key() === ''): ?>
      <div class="alert alert-warning" role="status">Add GOOGLE_MAPS_API_KEY to the .env file to show the map.</div>
    <?php endif; ?>
    <div
      id="live-map"
      class="live-map"
      data-mode="driver"
      data-leg="pickup"
      data-status="ASSIGNED"
      data-pickup="<?= e($pickupTrip['pickup_location']) ?>"
    ></div>
    <p class="field-hint" id="location-note">The line runs from your current location to the pickup. Allow location access if the browser asks.</p>
    <button class="btn btn-outline" id="share-location" type="button" hidden>Try again</button>
  </section>
  <aside class="trip-panel">
    <p class="trip-kicker">Pickup</p>
    <h2>Go to the pickup</h2>
    <p class="page-lead">The trip is not running yet. Follow the line to the pickup, then start the trip when the customer is collected.</p>
    <div class="detail-row"><span>Customer</span><strong><?= e($pickupTrip['customer_name']) ?></strong></div>
    <div class="detail-row"><span>Phone</span><strong><?php $pickupPhone = maps_phone_href((string) ($pickupTrip['customer_phone'] ?? '')); if ($pickupPhone !== ''): ?><a href="<?= e($pickupPhone) ?>"><?= e($pickupTrip['customer_phone']) ?></a><?php else: ?>—<?php endif; ?></strong></div>
    <div class="detail-row"><span>Pickup</span><strong><?= e($pickupTrip['pickup_location']) ?></strong></div>
    <a class="btn btn-primary btn-full" style="margin-top:1rem;" target="_blank" rel="noopener" href="<?= e(maps_pickup_url((string) $pickupTrip['pickup_location'])) ?>">Navigate to pickup</a>
    <form method="post" action="<?= e(BASE_URL) ?>/driver/location.php" style="margin-top:1rem;">
      <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
      <input type="hidden" name="action" value="start" />
      <input type="hidden" name="trip_id" value="<?= (int) $pickupTrip['trip_id'] ?>" />
      <div class="form-group">
        <label class="form-label" for="start_odometer">Starting odometer (km)</label>
        <input class="form-control" id="start_odometer" name="start_odometer" inputmode="decimal" required placeholder="e.g. <?= e(rtrim(rtrim(number_format((float) $pickupTrip['current_odometer'], 1, '.', ''), '0'), '.')) ?>" />
        <p class="field-hint">Enter this when the customer is in the vehicle. It cannot be lower than <?= e(rtrim(rtrim(number_format((float) $pickupTrip['current_odometer'], 1, '.', ''), '0'), '.')) ?> km.</p>
      </div>
      <button class="btn btn-primary btn-full" type="submit">Start trip</button>
    </form>
  </aside>
</div>
<?php maps_scripts(); ui_close(); return; endif;

if ($trip === null): ?>
  <section class="trip-panel">
    <p class="trip-kicker">Location</p>
    <h2>No trip is in progress</h2>
    <p class="page-lead">When a trip is assigned, navigate to the pickup first. Location sharing starts after you start the trip.</p>
    <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/driver/trips.php">My trips</a>
  </section>
<?php ui_close(); return; endif;

$reference = Booking::reference((int) $trip['booking_id']);
$vehicle = maps_vehicle($trip);
$phone = trim((string) ($trip['customer_phone'] ?? ''));
$phoneHref = maps_phone_href($phone);
$when = date('d M Y', strtotime((string) $trip['booking_date'])) . ', ' . date('h:i A', strtotime((string) $trip['booking_time']));
$notes = trim((string) ($trip['special_requests'] ?? ''));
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
      data-leg="destination"
      data-status="IN_PROGRESS"
      data-pickup="<?= e($trip['pickup_location']) ?>"
      data-destination="<?= e($trip['destination']) ?>"
      data-trip-id="<?= (int) $trip['trip_id'] ?>"
      data-csrf="<?= e(generateCsrfToken()) ?>"
      data-update-url="<?= e(BASE_URL) ?>/driver/location-update.php"
      <?php if ($point): ?>
        data-lat="<?= e((string) $point['latitude']) ?>"
        data-lng="<?= e((string) $point['longitude']) ?>"
      <?php endif; ?>
    ></div>
    <p class="field-hint" id="location-note">The line runs from your current location to the destination.</p>
    <button class="btn btn-outline" id="share-location" type="button" hidden>Try again</button>
  </section>
  <aside class="trip-panel">
    <p class="trip-kicker">Current trip</p>
    <h2><?= e($trip['customer_name']) ?></h2>
    <div class="detail-row"><span>Phone</span><strong><?php if ($phoneHref !== ''): ?><a href="<?= e($phoneHref) ?>"><?= e($phone) ?></a><?php else: ?>—<?php endif; ?></strong></div>
    <div class="detail-row"><span>Booking</span><strong><?= e($reference) ?></strong></div>
    <div class="detail-row"><span>Trip</span><strong><?= e((string) $trip['trip_type']) ?></strong></div>
    <div class="detail-row"><span>When</span><strong><?= e($when) ?></strong></div>
    <div class="detail-row"><span>Passengers</span><strong><?= (int) $trip['passenger_count'] ?></strong></div>
    <div class="detail-row"><span>Vehicle</span><strong><?= e($vehicle) ?></strong></div>
    <div class="detail-row"><span>Pickup</span><strong><?= e($trip['pickup_location']) ?></strong></div>
    <div class="detail-row"><span>Destination</span><strong><?= e($trip['destination']) ?></strong></div>
    <?php if ($notes !== ''): ?>
      <div class="detail-row"><span>Notes</span><strong><?= e($notes) ?></strong></div>
    <?php endif; ?>
    <div class="detail-row"><span>Status</span><strong><?= ui_status('In Progress') ?></strong></div>
    <div class="detail-row"><span>Last location</span><strong id="location-time"><?= e($point ? maps_time((string) $point['recorded_time']) : 'Not shared yet') ?></strong></div>
    <a class="btn btn-primary btn-full" style="margin-top:1rem;" target="_blank" rel="noopener" href="<?= e(maps_from_here_url((string) $trip['destination'])) ?>">Navigate to destination</a>
    <a class="btn btn-outline btn-full" style="margin-top:0.6rem;" href="<?= e(BASE_URL) ?>/driver/trips.php?tab=in-progress">Back to trips</a>
  </aside>
</div>
<?php
maps_scripts();
ui_close();
