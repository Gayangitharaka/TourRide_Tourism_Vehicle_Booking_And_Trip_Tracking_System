<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$id = (string) ($_GET['id'] ?? 'BK001');
$booking = null;
foreach (sample_admin_bookings() as $row) {
    if ($row['id'] === $id) {
        $booking = $row;
    }
}
$booking = $booking ?? sample_admin_bookings()[0];

ui_open([
    'title' => $booking['id'],
    'heading' => 'Booking ' . $booking['id'],
    'active' => 'bookings',
    'breadcrumb' => 'Transport Officer › Booking',
]);
?>
<div class="split">
  <section class="summary-card">
    <div class="pay-brand"><h2 style="margin:0;"><?= e($booking['customer']) ?></h2><?= ui_status($booking['status']) ?></div>
    <div class="detail-row"><span>Trip type</span><strong><?= e($booking['type']) ?></strong></div>
    <div class="detail-row"><span>Date</span><strong><?= e($booking['date']) ?></strong></div>
    <div class="detail-row"><span>Route</span><strong><?= e($booking['route']) ?></strong></div>
    <div class="detail-row"><span>Vehicle</span><strong>Toyota Corolla · CBA 1234</strong></div>
    <div class="detail-row"><span>Driver</span><strong>Kasun Perera</strong></div>
    <div class="form-actions">
      <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/admin/bookings.php">Back</a>
      <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/trips.php">Open trip</a>
    </div>
  </section>
  <aside class="map-panel"><i class="map-pin"></i><span><?= e($booking['route']) ?></span></aside>
</div>
<?php ui_close(); ?>
