<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Booking.php';
ui_guard(ROLE_CUSTOMER);

$bookings = new Booking();
$booking = $bookings->find((int) ($_GET['id'] ?? 0));
$owner = $bookings->customerIdForUser((int) getUserId());
if ($booking === null || (int) $booking['customer_id'] !== (int) $owner) {
    setFlash('That booking could not be found.', 'error');
    header('Location: ' . BASE_URL . '/customer/bookings.php');
    exit();
}

$reference = Booking::reference((int) $booking['booking_id']);
$vehicle = !empty($booking['vehicle_make'])
    ? $booking['vehicle_make'] . ' ' . $booking['vehicle_model'] . ' · ' . $booking['registration_number']
    : 'Not assigned yet';
$driver = $booking['driver_name'] ?: 'Not assigned yet';

ui_open([
    'title' => $reference,
    'heading' => 'Booking ' . $reference,
    'active' => 'bookings',
    'breadcrumb' => 'Customer › Booking',
]);
?>
<div class="split">
  <section class="summary-card">
    <div class="pay-brand">
      <h2 style="margin:0;">Trip details</h2>
      <?= ui_status(Booking::label($booking['status'])) ?>
    </div>
    <div class="detail-row"><span>Date</span><strong><?= e(date('d M Y', strtotime((string) $booking['booking_date']))) ?>, <?= e(date('h:i A', strtotime((string) $booking['booking_time']))) ?></strong></div>
    <div class="detail-row"><span>Trip type</span><strong><?= e($booking['trip_type']) ?></strong></div>
    <div class="detail-row"><span>Pickup</span><strong><?= e($booking['pickup_location']) ?></strong></div>
    <div class="detail-row"><span>Destination</span><strong><?= e($booking['destination']) ?></strong></div>
    <div class="detail-row"><span>Passengers</span><strong><?= (int) $booking['passenger_count'] ?></strong></div>
    <div class="detail-row"><span>Vehicle</span><strong><?= e($vehicle) ?></strong></div>
    <div class="detail-row"><span>Driver</span><strong><?= e($driver) ?></strong></div>
    <?php if (!empty($booking['driver_name']) && !empty($booking['driver_phone'])): ?>
      <div class="detail-row"><span>Driver phone</span><strong><a href="tel:<?= e(preg_replace('/\s+/', '', (string) $booking['driver_phone'])) ?>"><?= e($booking['driver_phone']) ?></a></strong></div>
    <?php endif; ?>
    <?php if (!empty($booking['special_requests'])): ?>
      <div class="detail-row"><span>Notes</span><strong><?= e($booking['special_requests']) ?></strong></div>
    <?php endif; ?>
    <div class="detail-row"><span>Payment</span><strong><?= e($booking['payment_status'] ?: '—') ?></strong></div>
    <div class="summary-total"><span>Total Amount</span><span><?= e(ui_money($booking['total_amount'])) ?></span></div>
    <div class="form-actions">
      <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/customer/bookings.php">Back</a>
      <?php if (($booking['payment_status'] ?? '') === 'PENDING'): ?>
        <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/customer/payhere-start.php?id=<?= (int) $booking['booking_id'] ?>">Pay with PayHere</a>
      <?php endif; ?>
      <?php if ($booking['status'] === 'IN_PROGRESS'): ?>
        <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/customer/tracking.php?ref=<?= e($reference) ?>">Live Tracking</a>
      <?php endif; ?>
    </div>
  </section>
  <aside class="map-panel" aria-hidden="true"><i class="map-pin"></i><span><?= e($booking['pickup_location'] . ' → ' . $booking['destination']) ?></span></aside>
</div>
<?php ui_close(); ?>
