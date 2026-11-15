<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_CUSTOMER);

$booking = sample_customer_booking((string) ($_GET['id'] ?? 'BK001'));
if (!$booking) {
    $booking = sample_customer_booking('BK001');
}

ui_open([
    'title' => $booking['id'],
    'heading' => 'Booking ' . $booking['id'],
    'active' => 'bookings',
    'breadcrumb' => 'Customer › Booking',
]);
?>
<div class="split">
  <section class="summary-card">
    <div class="pay-brand">
      <h2 style="margin:0;">Trip details</h2>
      <?= ui_status($booking['status']) ?>
    </div>
    <?php
    $fields = [
        'Date' => $booking['date'] . ', ' . $booking['time'],
        'Trip type' => $booking['type'],
        'Pickup' => $booking['pickup'],
        'Destination' => $booking['destination'],
        'Passengers' => (string) $booking['passengers'],
        'Vehicle' => $booking['vehicle'] . ' · ' . $booking['reg'],
        'Driver' => $booking['driver'],
    ];
    foreach ($fields as $label => $value): ?>
      <div class="detail-row"><span><?= e($label) ?></span><strong><?= e($value) ?></strong></div>
    <?php endforeach; ?>
    <div class="summary-total"><span>Total Amount</span><span><?= e(ui_money($booking['amount'])) ?></span></div>
    <div class="form-actions">
      <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/customer/bookings.php">Back</a>
      <?php if ($booking['status'] === 'In Progress'): ?>
        <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/customer/tracking.php?ref=<?= e($booking['id']) ?>">Live Tracking</a>
      <?php endif; ?>
    </div>
  </section>
  <aside class="map-panel" aria-hidden="true"><i class="map-pin"></i><span><?= e($booking['route']) ?></span></aside>
</div>
<?php ui_close(); ?>
