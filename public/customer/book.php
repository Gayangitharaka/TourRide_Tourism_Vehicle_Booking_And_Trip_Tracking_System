<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_CUSTOMER);

$step = (int) ($_GET['step'] ?? 1);
if ($step < 1 || $step > 3) {
    $step = 1;
}
$vehicle = sample_catalog_item((string) ($_GET['vehicle'] ?? 'corolla'));
$tripType = $_GET['trip_type'] ?? 'Airport Transfer';
$pickup = $_GET['pickup'] ?? 'Bandaranaike International Airport';
$destination = $_GET['destination'] ?? 'Kandy';
$date = $_GET['date'] ?? '2026-10-12';
$time = $_GET['time'] ?? '10:00';
$passengers = $_GET['passengers'] ?? '1';
$notes = $_GET['notes'] ?? '';
$displayDate = $date !== '' ? date('d M Y', strtotime($date) ?: time()) : '12 Oct 2026';
$displayTime = $time !== '' ? date('h:i A', strtotime($time) ?: time()) : '10:00 AM';

ui_open([
    'title' => 'Create Booking',
    'heading' => 'Create Booking',
    'active' => 'book',
    'breadcrumb' => 'Customer › Book a Ride',
]);

$steps = [1 => 'Trip Details', 2 => 'Payment', 3 => 'Confirmation'];
echo '<ol class="steps">';
foreach ($steps as $number => $label) {
    $class = $number === $step ? 'is-current' : ($number < $step ? 'is-done' : '');
    echo '<li class="' . $class . '"><span>' . $number . '</span>' . e($label) . '</li>';
}
echo '</ol>';

if ($step === 1):
?>
<form class="form-card" method="get">
  <input type="hidden" name="step" value="2" />
  <input type="hidden" name="vehicle" value="<?= e($vehicle['id']) ?>" />
  <h2>Trip Details</h2>
  <div class="form-grid">
    <div class="form-group">
      <label class="form-label" for="trip_type">Trip Type</label>
      <select class="form-control" id="trip_type" name="trip_type">
        <?php foreach (['Airport Transfer', 'Day Tour', 'Multi-day Tour', 'City Tour'] as $option): ?>
          <option <?= $tripType === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="pickup">Pickup Location</label>
      <input class="form-control" id="pickup" name="pickup" value="<?= e($pickup) ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="destination">Destination</label>
      <input class="form-control" id="destination" name="destination" value="<?= e($destination) ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="time">Time</label>
      <input class="form-control" id="time" type="time" name="time" value="<?= e($time) ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="date">Date</label>
      <input class="form-control" id="date" type="date" name="date" value="<?= e($date) ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="passengers">Passengers</label>
      <input class="form-control" id="passengers" type="number" min="1" max="14" name="passengers" value="<?= e($passengers) ?>" />
    </div>
    <div class="form-group span-2">
      <label class="form-label" for="notes">Special Requirements (Optional)</label>
      <textarea class="form-control" id="notes" name="notes" placeholder="Let us know your needs..."><?= e($notes) ?></textarea>
    </div>
  </div>
  <div class="form-actions">
    <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/customer/vehicles.php">Cancel</a>
    <button class="btn btn-primary" type="submit">Next</button>
  </div>
</form>
<?php elseif ($step === 2): ?>
<div class="split">
  <section class="summary-card">
    <h2>Payment Details</h2>
    <div class="pay-brand">
      <strong>Credit / Debit Card</strong>
      <span class="visa-pill">VISA</span>
    </div>
    <form method="get">
      <input type="hidden" name="step" value="3" />
      <input type="hidden" name="vehicle" value="<?= e($vehicle['id']) ?>" />
      <input type="hidden" name="trip_type" value="<?= e($tripType) ?>" />
      <input type="hidden" name="pickup" value="<?= e($pickup) ?>" />
      <input type="hidden" name="destination" value="<?= e($destination) ?>" />
      <input type="hidden" name="date" value="<?= e($date) ?>" />
      <input type="hidden" name="time" value="<?= e($time) ?>" />
      <input type="hidden" name="passengers" value="<?= e((string) $passengers) ?>" />
      <input type="hidden" name="notes" value="<?= e($notes) ?>" />
      <div class="form-group">
        <label class="form-label" for="card">Card Number</label>
        <input class="form-control" id="card" inputmode="numeric" placeholder="1234 5678 9012 3456" autocomplete="off" />
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label" for="expiry">Expiry Date</label>
          <input class="form-control" id="expiry" placeholder="MM / YY" autocomplete="off" />
        </div>
        <div class="form-group">
          <label class="form-label" for="cvv">CVV</label>
          <input class="form-control" id="cvv" placeholder="123" autocomplete="off" />
        </div>
      </div>
      <p class="sandbox-note">This is a sandbox. No real money will be charged.</p>
      <div class="form-actions">
        <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/customer/book.php">Cancel</a>
        <button class="btn btn-primary" type="submit">Pay Now</button>
      </div>
    </form>
  </section>
  <aside class="summary-card">
    <p class="trip-kicker">Booking Summary</p>
    <h2><?= e($vehicle['name']) ?></h2>
    <p class="page-lead"><?= e($vehicle['type']) ?> · <?= (int) $vehicle['seats'] ?> Seats</p>
    <div class="detail-row"><span>Trip</span><strong><?= e($tripType) ?></strong></div>
    <div class="detail-row"><span>When</span><strong><?= e($displayDate) ?>, <?= e($displayTime) ?></strong></div>
    <div class="detail-row"><span>Route</span><strong><?= e($pickup) ?> → <?= e($destination) ?></strong></div>
    <div class="detail-row"><span>Passengers</span><strong><?= e($passengers) ?></strong></div>
    <div class="summary-total"><span>Total Amount</span><span><?= e(ui_money($vehicle['price'])) ?></span></div>
  </aside>
</div>
<?php else: ?>
<section class="form-card">
  <div class="success-hero">
    <div class="success-mark">✓</div>
    <h2>Booking confirmed</h2>
    <p class="page-lead">Reference <strong>BK005</strong> is ready. Payment stayed in the sandbox.</p>
  </div>
  <div class="detail-row"><span>Vehicle</span><strong><?= e($vehicle['name']) ?></strong></div>
  <div class="detail-row"><span>Trip</span><strong><?= e($tripType) ?></strong></div>
  <div class="detail-row"><span>When</span><strong><?= e($displayDate) ?>, <?= e($displayTime) ?></strong></div>
  <div class="detail-row"><span>Route</span><strong><?= e($pickup) ?> → <?= e($destination) ?></strong></div>
  <div class="summary-total"><span>Total</span><span><?= e(ui_money($vehicle['price'])) ?></span></div>
  <div class="form-actions">
    <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/customer/bookings.php">My Bookings</a>
    <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/customer/tracking.php">Live Tracking</a>
  </div>
</section>
<?php
endif;
ui_close();
