<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_CUSTOMER);

$ref = (string) ($_GET['ref'] ?? 'BK003');
$booking = sample_customer_booking($ref) ?? sample_customer_booking('BK003');

ui_open([
    'title' => 'Live Tracking',
    'heading' => 'Live Trip Tracking',
    'active' => 'tracking',
    'breadcrumb' => 'Customer › Tracking',
]);
?>
<div class="split">
  <section>
    <div class="map-panel"><i class="map-pin"></i><span>On the way · current location</span></div>
    <section class="trip-panel" style="margin-top:1rem;">
      <h2>Trip progress</h2>
      <ol class="timeline">
        <li class="is-done"><strong>Trip Started</strong><br>10:00 AM</li>
        <li class="is-current"><strong>On the Way</strong><br>Current location</li>
        <li><strong>Arriving</strong></li>
        <li><strong>Completed</strong></li>
      </ol>
    </section>
  </section>
  <aside class="summary-card">
    <p class="trip-kicker">Booking Reference</p>
    <h2><?= e($booking['id']) ?></h2>
    <div class="detail-row"><span>Vehicle</span><strong><?= e($booking['vehicle']) ?> · <?= e($booking['reg']) ?></strong></div>
    <div class="detail-row"><span>Driver</span><strong><?= e($booking['driver']) ?></strong></div>
    <div class="detail-row"><span>Trip Status</span><strong><?= ui_status('In Progress') ?></strong></div>
    <div class="detail-row"><span>Estimated Arrival</span><strong>10:45 AM</strong></div>
    <div class="detail-row"><span>Route</span><strong><?= e($booking['route']) ?></strong></div>
    <a class="btn btn-outline btn-full" style="margin-top:1rem;" href="<?= e(BASE_URL) ?>/customer/booking.php?id=<?= e($booking['id']) ?>">View booking</a>
  </aside>
</div>
<?php ui_close(); ?>
