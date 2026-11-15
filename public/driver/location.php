<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_DRIVER);

$tripId = (string) ($_GET['trip'] ?? 'BK001');
$trip = null;
foreach (sample_driver_trips() as $row) {
    if ($row['id'] === $tripId) {
        $trip = $row;
        break;
    }
}
$trip = $trip ?? sample_driver_trips()[0];
$updated = ($_GET['location'] ?? '') !== '';

ui_open([
    'title' => 'Location',
    'heading' => 'Update Location',
    'active' => 'location',
    'breadcrumb' => 'Driver › Location',
]);
?>
<div class="split">
  <section>
    <div class="map-panel"><i class="map-pin"></i><span><?= e($updated ? $_GET['location'] : $trip['location']) ?></span></div>
    <form class="form-card" method="get" style="margin-top:1rem;">
      <input type="hidden" name="trip" value="<?= e($trip['id']) ?>" />
      <h2><?= e($trip['id']) ?> · <?= e($trip['route']) ?></h2>
      <div class="form-group">
        <label class="form-label" for="location">Current Location</label>
        <input class="form-control" id="location" name="location" value="<?= e($_GET['location'] ?? 'Colombo — Galle Road') ?>" />
      </div>
      <div class="form-group">
        <label class="form-label" for="note">Note for the customer</label>
        <input class="form-control" id="note" name="note" placeholder="On the way" value="<?= e($_GET['note'] ?? 'On the way') ?>" />
      </div>
      <div class="form-actions">
        <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/driver/trips.php">Back to trips</a>
        <button class="btn btn-primary" type="submit">Update Location</button>
      </div>
    </form>
  </section>
  <aside class="trip-panel">
    <p class="trip-kicker">Assigned trip</p>
    <h2><?= e($trip['customer']) ?></h2>
    <div class="detail-row"><span>Vehicle</span><strong><?= e($trip['vehicle']) ?></strong></div>
    <div class="detail-row"><span>Book Time</span><strong><?= e($trip['date']) ?>, <?= e($trip['time']) ?></strong></div>
    <div class="detail-row"><span>Start Time</span><strong><?= e($trip['start']) ?></strong></div>
    <div class="detail-row"><span>Route</span><strong><?= e($trip['route_line']) ?></strong></div>
    <div class="detail-row"><span>Status</span><strong><?= ui_status($trip['status']) ?></strong></div>
    <?php if ($updated): ?>
      <div class="alert alert-success" style="margin-top:1rem;">Location updated on this preview.</div>
    <?php endif; ?>
  </aside>
</div>
<?php ui_close(); ?>
