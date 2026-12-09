<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/helpers/maps.php';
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
$vehicle = !empty($booking['vehicle_make']) ? maps_vehicle($booking) : 'Not assigned yet';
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
    <?php if ($booking['distance_km'] !== null && $booking['rate_per_km'] !== null): ?>
      <div class="detail-row"><span>Distance</span><strong><?= e(ui_km($booking['distance_km'])) ?></strong></div>
      <div class="detail-row"><span>Rate</span><strong><?= e(ui_lkr($booking['rate_per_km'])) ?> / km<?= !empty($booking['fare_type']) ? ' · ' . e($booking['fare_type']) : '' ?></strong></div>
    <?php endif; ?>
    <div class="summary-total"><span>Total Amount</span><span><?= e(ui_lkr($booking['total_amount'])) ?></span></div>
    <div class="form-actions">
      <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/customer/bookings.php">Back</a>
      <?php if (($booking['payment_status'] ?? '') === 'PENDING'): ?>
        <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/customer/payhere-start.php?id=<?= (int) $booking['booking_id'] ?>">Pay with PayHere</a>
      <?php endif; ?>
      <?php if ($booking['status'] === 'IN_PROGRESS'): ?>
        <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/customer/tracking.php?id=<?= (int) $booking['booking_id'] ?>">Live Tracking</a>
      <?php endif; ?>
    </div>
  </section>
  <aside>
    <?php if (maps_key() === ''): ?>
      <div class="alert alert-warning" role="status">Add GOOGLE_MAPS_API_KEY to the .env file to show the map.</div>
    <?php endif; ?>
    <div
      id="live-map"
      class="live-map"
      data-mode="preview"
      data-pickup="<?= e($booking['pickup_location']) ?>"
      data-destination="<?= e($booking['destination']) ?>"
    ></div>
    <p class="field-hint" id="location-note" style="margin-top:0.75rem;"><?= $booking['status'] === 'ASSIGNED' ? 'Your driver is coming to the pickup. This is the route for the trip. Live tracking starts when the driver starts the trip.' : 'Driving route from the pickup to the destination.' ?></p>
  </aside>
</div>
<?php
maps_scripts();
ui_close();
?>
