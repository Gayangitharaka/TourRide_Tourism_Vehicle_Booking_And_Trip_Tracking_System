<?php
/** @var array $trip */
/** @var array|null $point */
/** @var string $pointUrl */
/** @var string $backUrl */
/** @var string $backLabel */
/** @var string $audience */

$reference = Booking::reference((int) $trip['booking_id']);
$vehicleLine = maps_vehicle($trip);
$route = $trip['pickup_location'] . ' → ' . $trip['destination'];
$showPoint = $point !== null && in_array($trip['trip_status'], ['IN_PROGRESS', 'COMPLETED'], true);
$note = match ($trip['trip_status']) {
    'IN_PROGRESS' => $showPoint
        ? 'The marker follows the latest point from the driver.'
        : 'Waiting for the driver to share a location.',
    'COMPLETED' => 'This trip has ended. The marker shows the last shared location.',
    default => 'Location is shared only while the trip is in progress.',
};
?>
<div class="split">
  <section>
    <?php if (maps_key() === ''): ?>
      <div class="alert alert-warning" role="status">Add GOOGLE_MAPS_API_KEY to the .env file to show the map.</div>
    <?php endif; ?>
    <div
      id="live-map"
      class="live-map"
      data-mode="viewer"
      data-status="<?= e($trip['trip_status']) ?>"
      data-point-url="<?= e($pointUrl) ?>"
      <?php if ($showPoint): ?>
        data-lat="<?= e((string) $point['latitude']) ?>"
        data-lng="<?= e((string) $point['longitude']) ?>"
      <?php endif; ?>
      <?php if ($audience === 'customer'): ?>
        data-pickup="<?= e($trip['pickup_location']) ?>"
        data-destination="<?= e($trip['destination']) ?>"
      <?php endif; ?>
    ></div>
    <p class="field-hint" id="location-note" style="margin-top:0.75rem;"><?= e($note) ?></p>
  </section>
  <aside class="summary-card">
    <p class="trip-kicker"><?= $audience === 'officer' ? 'Customer' : 'Booking reference' ?></p>
    <h2><?= e($audience === 'officer' ? $trip['customer_name'] : $reference) ?></h2>
    <?php if ($audience === 'officer'): ?>
      <div class="detail-row"><span>Booking</span><strong><?= e($reference) ?></strong></div>
    <?php endif; ?>
    <div class="detail-row"><span>Vehicle</span><strong><?= e($vehicleLine !== '' ? $vehicleLine : 'Not assigned') ?></strong></div>
    <div class="detail-row"><span>Driver</span><strong><?= e($trip['driver_name'] ?: 'Not assigned') ?></strong></div>
    <?php if ($audience === 'customer' && !empty($trip['driver_phone'])): ?>
      <div class="detail-row"><span>Driver phone</span><strong><a href="tel:<?= e(preg_replace('/\s+/', '', (string) $trip['driver_phone'])) ?>"><?= e($trip['driver_phone']) ?></a></strong></div>
    <?php endif; ?>
    <div class="detail-row"><span>Route</span><strong><?= e($route) ?></strong></div>
    <?php if ($audience === 'customer'): ?>
      <div class="detail-row"><span>Distance</span><strong id="trip-distance"><?= $trip['trip_status'] === 'IN_PROGRESS' || $showPoint ? 'Calculating' : '—' ?></strong></div>
      <div class="detail-row"><span>Remaining</span><strong id="trip-remaining"><?= $showPoint ? 'Calculating' : 'Waiting for the driver' ?></strong></div>
    <?php endif; ?>
    <div class="detail-row"><span>Status</span><strong><?= ui_status(Booking::tripLabel($trip['trip_status'])) ?></strong></div>
    <div class="detail-row"><span>Last location</span><strong id="location-time"><?= e($showPoint ? maps_time((string) $point['recorded_time']) : 'Waiting for the driver') ?></strong></div>
    <a class="btn btn-outline btn-full" style="margin-top:1rem;" href="<?= e($backUrl) ?>"><?= e($backLabel) ?></a>
  </aside>
</div>
<?php maps_scripts(); ?>
