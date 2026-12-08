<?php
require_once __DIR__ . '/../models/Booking.php';
require_once __DIR__ . '/../helpers/maps.php';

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
$km = static function (mixed $value): string {
    $number = (float) $value;
    $text = number_format($number, 1, '.', '');

    return str_contains($text, '.0') ? (string) (int) $number : rtrim($text, '0');
};
$closeUrl = BASE_URL . '/driver/trips.php?tab=' . urlencode($tab);
$runningTrip = $driver ? $bookings->activeTripForDriver((int) $driver['driver_id']) : null;
$pickupTrip = $runningTrip ? null : ($driver ? $bookings->assignedTripForDriver((int) $driver['driver_id']) : null);
$notice = $tripNotice ?? null;
$tabs = [
    'all' => 'All',
    'upcoming' => 'Upcoming',
    'in-progress' => 'In Progress',
    'completed' => 'Completed',
];
?>
<?php if (!$current && !empty($notice)): ?>
  <div class="alert alert-<?= e($notice['type']) ?>" role="status"><?= e($notice['message']) ?></div>
<?php endif; ?>
<p class="page-lead">Trips assigned to you by the transport officer.</p>
<?php if ($pickupTrip): ?>
  <section class="trip-panel" style="margin-bottom:1rem;">
    <p class="trip-kicker">Pickup</p>
    <h2>Go to the pickup</h2>
    <p class="page-lead">The trip is not running yet. Navigate to the pickup, then start the trip when the customer is collected.</p>
    <div class="detail-row"><span>Customer</span><strong><?= e($pickupTrip['customer_name']) ?></strong></div>
    <div class="detail-row"><span>Pickup</span><strong><?= e($pickupTrip['pickup_location']) ?></strong></div>
    <div class="detail-row"><span>Booking</span><strong><?= e(Booking::reference((int) $pickupTrip['booking_id'])) ?></strong></div>
    <a class="btn btn-primary btn-full" style="margin-top:1rem;" target="_blank" rel="noopener" href="<?= e(maps_pickup_url((string) $pickupTrip['pickup_location'])) ?>">Navigate to pickup</a>
    <form method="post" action="<?= e(BASE_URL) ?>/driver/trips.php" style="margin-top:1rem;">
      <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
      <input type="hidden" name="action" value="start" />
      <input type="hidden" name="trip_id" value="<?= (int) $pickupTrip['trip_id'] ?>" />
      <input type="hidden" name="tab" value="upcoming" />
      <div class="form-group">
        <label class="form-label" for="pickup_start_odometer">Starting odometer (km)</label>
        <input class="form-control" id="pickup_start_odometer" name="start_odometer" inputmode="decimal" required placeholder="e.g. <?= e($km($pickupTrip['current_odometer'])) ?>" />
        <p class="field-hint">Enter this when the customer is in the vehicle. It cannot be lower than <?= e($km($pickupTrip['current_odometer'])) ?> km.</p>
      </div>
      <button class="btn btn-primary btn-full" type="submit">Start trip</button>
    </form>
  </section>
<?php endif; ?>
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
          <tr class="<?= $current && (int) $trip['trip_id'] === (int) $current['trip_id'] ? 'is-selected' : '' ?>">
            <td><?= e(Booking::reference((int) $trip['booking_id'])) ?></td>
            <td><?= e(date('d M Y', strtotime((string) $trip['booking_date']))) ?><br><?= e(date('h:i A', strtotime((string) $trip['booking_time']))) ?></td>
            <td><?= e($trip['pickup_location'] . ' → ' . $trip['destination']) ?></td>
            <td><?= ui_status(Booking::tripLabel($trip['trip_status'])) ?></td>
            <td><a href="<?= e(BASE_URL) ?>/driver/trips.php?tab=<?= e($tab) ?>&amp;trip=<?= (int) $trip['trip_id'] ?>">View</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($current): ?>
    <dialog class="trip-dialog" id="trip-detail" aria-labelledby="trip-dialog-title">
      <div class="trip-dialog-head">
        <div>
          <p class="trip-kicker"><?= $current['trip_status'] === 'IN_PROGRESS' ? 'Current Trip' : ($current['trip_status'] === 'COMPLETED' ? 'Completed Trip' : 'Assigned Trip') ?></p>
          <h2 id="trip-dialog-title"><?= e(Booking::reference((int) $current['booking_id'])) ?> <?= ui_status(Booking::tripLabel($current['trip_status'])) ?></h2>
        </div>
        <a class="trip-dialog-close" href="<?= e($closeUrl) ?>" aria-label="Close">×</a>
      </div>
      <?php if (!empty($notice)): ?>
        <div class="alert alert-<?= e($notice['type']) ?>" role="status"><?= e($notice['message']) ?></div>
      <?php endif; ?>
      <div class="detail-row"><span>Customer</span><strong><?= e($current['customer_name']) ?></strong></div>
      <div class="detail-row"><span>Phone</span><strong><?php $driverPhoneHref = maps_phone_href((string) ($current['customer_phone'] ?? '')); if ($driverPhoneHref !== ''): ?><a href="<?= e($driverPhoneHref) ?>"><?= e($current['customer_phone']) ?></a><?php else: ?>—<?php endif; ?></strong></div>
      <div class="detail-row"><span>Trip</span><strong><?= e((string) $current['trip_type']) ?></strong></div>
      <div class="detail-row"><span>Vehicle</span><strong><?= e(maps_vehicle($current)) ?></strong></div>
      <div class="detail-row"><span>Booked</span><strong><?= e(date('d M Y', strtotime((string) $current['booking_date']))) ?>, <?= e(date('h:i A', strtotime((string) $current['booking_time']))) ?></strong></div>
      <div class="detail-row"><span>Passengers</span><strong><?= (int) $current['passenger_count'] ?></strong></div>
      <div class="detail-row"><span>Pickup</span><strong><?= e($current['pickup_location']) ?></strong></div>
      <div class="detail-row"><span>Destination</span><strong><?= e($current['destination']) ?></strong></div>
      <?php if (trim((string) ($current['special_requests'] ?? '')) !== ''): ?>
        <div class="detail-row"><span>Notes</span><strong><?= e($current['special_requests']) ?></strong></div>
      <?php endif; ?>
      <?php if ($current['start_odometer'] !== null): ?>
        <div class="detail-row"><span>Start odometer</span><strong><?= e($km($current['start_odometer'])) ?> km</strong></div>
      <?php endif; ?>
      <?php if ($current['end_odometer'] !== null): ?>
        <div class="detail-row"><span>End odometer</span><strong><?= e($km($current['end_odometer'])) ?> km</strong></div>
        <div class="detail-row"><span>Distance</span><strong><?= e($km($current['distance'])) ?> km</strong></div>
      <?php endif; ?>
      <?php if (!empty($current['remarks'])): ?>
        <div class="detail-row"><span>Remarks</span><strong><?= e($current['remarks']) ?></strong></div>
      <?php endif; ?>
      <?php if ($current['trip_status'] === 'ASSIGNED'): ?>
        <p class="field-hint" style="margin-top:1rem;">Go to the pickup first. Start the trip when the customer is collected.</p>
        <a class="btn btn-primary btn-full" style="margin-top:0.6rem;" target="_blank" rel="noopener" href="<?= e(maps_pickup_url((string) $current['pickup_location'])) ?>">Navigate to pickup</a>
        <form method="post" action="<?= e(BASE_URL) ?>/driver/trips.php" style="margin-top:1rem;">
          <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
          <input type="hidden" name="action" value="start" />
          <input type="hidden" name="trip_id" value="<?= (int) $current['trip_id'] ?>" />
          <input type="hidden" name="tab" value="<?= e($tab) ?>" />
          <div class="form-group">
            <label class="form-label" for="start_odometer">Starting odometer (km)</label>
            <input class="form-control" id="start_odometer" name="start_odometer" inputmode="decimal" required autofocus placeholder="e.g. <?= e($km($current['current_odometer'])) ?>" />
            <p class="field-hint">Cannot be lower than the vehicle mileage of <?= e($km($current['current_odometer'])) ?> km.</p>
          </div>
          <button class="btn btn-primary btn-full" type="submit">Start trip</button>
        </form>
      <?php elseif ($current['trip_status'] === 'IN_PROGRESS'): ?>
        <a class="btn btn-primary btn-full" style="margin-top:1rem;" target="_blank" rel="noopener" href="<?= e(maps_from_here_url((string) $current['destination'])) ?>">Navigate to destination</a>
        <a class="btn btn-outline btn-full" style="margin-top:0.6rem;" href="<?= e(BASE_URL) ?>/driver/location.php">Open map</a>
        <form method="post" action="<?= e(BASE_URL) ?>/driver/trips.php" style="margin-top:1rem;">
          <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
          <input type="hidden" name="action" value="complete" />
          <input type="hidden" name="trip_id" value="<?= (int) $current['trip_id'] ?>" />
          <input type="hidden" name="tab" value="<?= e($tab) ?>" />
          <div class="form-group">
            <label class="form-label" for="end_odometer">Ending odometer (km)</label>
            <input class="form-control" id="end_odometer" name="end_odometer" inputmode="decimal" required autofocus placeholder="e.g. <?= e($km($current['start_odometer'])) ?>" />
            <p class="field-hint">Cannot be lower than the starting reading.</p>
          </div>
          <div class="form-group">
            <label class="form-label" for="remarks">Remarks</label>
            <textarea class="form-control" id="remarks" name="remarks" rows="3" placeholder="Optional note about the trip"></textarea>
          </div>
          <button class="btn btn-primary btn-full" type="submit">Complete trip</button>
        </form>
      <?php endif; ?>
    </dialog>
    <script>
      const tripDialog = document.getElementById('trip-detail');
      const closeTripDialog = () => { window.location.href = <?= json_encode($closeUrl) ?>; };
      if (tripDialog && typeof tripDialog.showModal === 'function') {
        tripDialog.showModal();
        tripDialog.addEventListener('cancel', (event) => {
          event.preventDefault();
          closeTripDialog();
        });
        tripDialog.addEventListener('click', (event) => {
          if (event.target === tripDialog) closeTripDialog();
        });
      }
    </script>
  <?php endif; ?>
</div>
<?php
$sharingTrip = $driver ? $bookings->activeTripForDriver((int) $driver['driver_id']) : null;
if ($sharingTrip):
    require_once __DIR__ . '/../helpers/maps.php';
    ?>
<div id="location-alert" class="alert alert-error" hidden></div>
<p class="field-hint" id="location-note">Your location is shared automatically while this trip is in progress.</p>
<div
  id="live-map"
  hidden
  data-mode="driver"
  data-auto="1"
  data-status="IN_PROGRESS"
  data-trip-id="<?= (int) $sharingTrip['trip_id'] ?>"
  data-csrf="<?= e(generateCsrfToken()) ?>"
  data-update-url="<?= e(BASE_URL) ?>/driver/location-update.php"
></div>
<button class="btn btn-outline" id="share-location" type="button" hidden>Try again</button>
<?php
    maps_scripts(false);
endif;
?>
