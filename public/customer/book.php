<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Booking.php';
require_once __DIR__ . '/../../src/models/Rate.php';
require_once __DIR__ . '/../../src/helpers/payhere.php';
require_once __DIR__ . '/../../src/helpers/maps.php';
ui_guard(ROLE_CUSTOMER);

$bookings = new Booking();
$step = (int) ($_GET['step'] ?? $_POST['step'] ?? 1);
if ($step < 1 || $step > 3) {
    $step = 1;
}

$catalogId = (string) ($_POST['vehicle'] ?? $_GET['vehicle'] ?? 'car');
$rates = new Rate();
$fareRates = [];
$fareSeats = [];
foreach ($rates->all() as $row) {
    $fareRates[$row['vehicle_type']] = (float) $row['rate_per_km'];
    $fareSeats[$row['vehicle_type']] = (int) $row['seats'];
}
$requestedType = (string) ($_POST['fare_type'] ?? $_GET['fare_type'] ?? '');
$fareType = in_array($requestedType, Vehicle::TYPES, true) ? $requestedType : Rate::typeForCatalog($catalogId);
$errors = [];
$savedId = (int) ($_GET['id'] ?? 0);

$fields = [
    'trip_type' => (string) ($_POST['trip_type'] ?? $_GET['trip_type'] ?? 'Airport Transfer'),
    'pickup' => (string) ($_POST['pickup'] ?? $_GET['pickup'] ?? 'Bandaranaike International Airport'),
    'destination' => (string) ($_POST['destination'] ?? $_GET['destination'] ?? 'Kandy'),
    'date' => (string) ($_POST['date'] ?? $_GET['date'] ?? date('Y-m-d', strtotime(date('H:i') < '10:00' ? 'today' : 'tomorrow'))),
    'end_date' => (string) ($_POST['end_date'] ?? $_GET['end_date'] ?? ''),
    'time' => (string) ($_POST['time'] ?? $_GET['time'] ?? '10:00'),
    'passengers' => (string) ($_POST['passengers'] ?? $_GET['passengers'] ?? '1'),
    'notes' => (string) ($_POST['notes'] ?? $_GET['notes'] ?? ''),
    'distance_km' => (string) ($_POST['distance_km'] ?? $_GET['distance_km'] ?? ''),
];
if (strlen($fields['time']) > 5) {
    $fields['time'] = substr($fields['time'], 0, 5);
}
$passengerCount = (int) $fields['passengers'];
$fareFits = $passengerCount >= 1 && ($fareSeats[$fareType] ?? 0) >= $passengerCount;
if ($step === 1 && $_SERVER['REQUEST_METHOD'] !== 'POST' && !$fareFits) {
    $fareType = '';
    $bestSeats = null;
    foreach (Vehicle::TYPES as $type) {
        $capacity = $fareSeats[$type] ?? 0;
        if ($capacity >= $passengerCount && ($bestSeats === null || $capacity < $bestSeats)) {
            $fareType = $type;
            $bestSeats = $capacity;
        }
    }
    $fareFits = $fareType !== '' && ($fareSeats[$fareType] ?? 0) >= $passengerCount;
}
$fareRate = $fareType !== '' ? (float) ($fareRates[$fareType] ?? 0) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('Invalid request. Please try again.', 'error');
        header('Location: ' . BASE_URL . '/customer/book.php');
        exit();
    }
    $errors = $bookings->validate($fields);
    if (!$fareFits) {
        $errors['fare_type'] = 'Choose a vehicle with enough seats for the passenger count.';
    }
    $payer = payhere_payer((int) getUserId());
    if (!payhere_ready()) {
        $errors['general'] = 'PayHere sandbox keys are not set up yet. Add them in the .env file.';
    } elseif ($payer === null || !filter_var($payer['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['general'] = 'A valid email is required before payment.';
    } elseif (!preg_match('/^\+?\d{9,15}$/', $payer['phone'])) {
        $errors['general'] = 'Your account needs a valid phone number before payment.';
    }
    $shownKm = is_numeric($fields['distance_km']) ? (float) $fields['distance_km'] : null;
    $quote = $errors === [] ? $rates->quote($catalogId, $fields['pickup'], $fields['destination'], $shownKm, $fareType) : null;
    if ($errors === [] && $quote === null) {
        $errors['general'] = 'The driving distance could not be calculated. Check the pickup and destination.';
    }
    if ($errors === []) {
        try {
            $savedId = $bookings->create((int) getUserId(), $fields, $quote);
            header('Location: ' . BASE_URL . '/customer/payhere-start.php?id=' . $savedId);
            exit();
        } catch (RuntimeException $e) {
            $errors['general'] = $e->getMessage();
        } catch (Throwable $e) {
            error_log('Booking create failed: ' . $e->getMessage());
            $errors['general'] = 'The booking could not be saved. Please try again.';
        }
    }
    $step = 2;
}

$saved = $step === 3 ? $bookings->find($savedId) : null;
if ($step === 3 && ($saved === null || (int) $saved['customer_id'] !== (int) $bookings->customerIdForUser((int) getUserId()))) {
    setFlash('That booking could not be found.', 'error');
    header('Location: ' . BASE_URL . '/customer/bookings.php');
    exit();
}

$shownKm = is_numeric($fields['distance_km']) ? (float) $fields['distance_km'] : null;
if ($step === 2 && !$fareFits) {
    $errors['fare_type'] = $errors['fare_type'] ?? 'Choose a vehicle with enough seats for the passenger count.';
    $quote = null;
} else {
    $quote = $step === 2 ? $rates->quote($catalogId, $fields['pickup'], $fields['destination'], $shownKm, $fareType) : null;
}
if ($step === 2 && $quote === null && $fareFits && empty($errors['general'])) {
    $errors['general'] = 'The driving distance could not be calculated. Check the pickup and destination.';
}
if ($step === 2 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $errors += $bookings->validate($fields);
}
// These can only be corrected on the first step, so payment stays off until then.
$needsBack = array_diff(array_keys($errors), ['general']) !== [];
$displayDate = isset($errors['date']) ? '—' : Booking::dates([
    'booking_date' => $fields['date'],
    'end_date' => $fields['trip_type'] === Booking::MULTI_DAY && !isset($errors['end_date']) ? $fields['end_date'] : null,
]);
$displayTime = $fields['time'] !== '' ? date('h:i A', strtotime($fields['time']) ?: time()) : '';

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
  <input type="hidden" name="vehicle" value="<?= e($catalogId) ?>" />
  <h2>Trip Details</h2>
  <div class="form-grid">
    <div class="form-group">
      <label class="form-label" for="fare_type">Vehicle</label>
      <select class="form-control" id="fare_type" name="fare_type" data-rates="<?= e(json_encode($fareRates)) ?>" data-seats="<?= e(json_encode($fareSeats)) ?>">
        <?php foreach (Vehicle::TYPES as $option): ?>
          <option value="<?= e($option) ?>" <?= $fareType === $option ? 'selected' : '' ?>><?= e($option) ?> · <?= (int) ($fareSeats[$option] ?? 0) ?> seats · <?= e(ui_lkr($fareRates[$option] ?? 0)) ?> / km</option>
        <?php endforeach; ?>
      </select>
      <p class="field-hint" id="vehicle-fit" hidden>No vehicle type has enough seats for this passenger count.</p>
      <?php if (isset($errors['fare_type'])): ?><div class="form-error"><?= e($errors['fare_type']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="trip_type">Trip Type</label>
      <select class="form-control" id="trip_type" name="trip_type">
        <?php foreach (Booking::TRIP_TYPES as $option): ?>
          <option <?= $fields['trip_type'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="pickup">Pickup Location</label>
      <input class="form-control" id="pickup" name="pickup" required value="<?= e($fields['pickup']) ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="destination">Destination</label>
      <input class="form-control" id="destination" name="destination" required value="<?= e($fields['destination']) ?>" />
    </div>
    <div class="form-group span-2">
      <p class="field-hint">Click the pickup or destination field, then click the map. The place name is written into that field.</p>
      <?php if (maps_key() === ''): ?>
        <div class="alert alert-warning" role="status">Add GOOGLE_MAPS_API_KEY to the .env file to choose the pickup and destination on the map.</div>
      <?php else: ?>
        <div id="book-map" class="live-map book-map"></div>
      <?php endif; ?>
    </div>
    <div class="form-group span-2" id="trip-quote" data-rate="<?= e((string) $fareRate) ?>">
      <div class="detail-row"><span>Rate</span><strong id="trip-rate"><?= e(ui_lkr($fareRate)) ?> / km</strong></div>
      <div class="detail-row"><span>Distance</span><strong id="trip-km">Calculating the route</strong></div>
      <div class="summary-total"><span>Estimated total</span><span id="trip-total">—</span></div>
      <input type="hidden" name="distance_km" id="distance_km" value="" />
      <p class="field-hint">The total is the driving distance multiplied by the rate for the vehicle you choose. The payable amount is confirmed on the next step.</p>
    </div>
    <div class="form-group">
      <label class="form-label" for="time">Time</label>
      <input class="form-control" id="time" type="time" name="time" required value="<?= e($fields['time']) ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="date">Date</label>
      <input class="form-control" id="date" type="date" name="date" required min="<?= e(date('Y-m-d')) ?>" value="<?= e($fields['date']) ?>" />
    </div>
    <div class="form-group" id="end-date-group" <?= $fields['trip_type'] === Booking::MULTI_DAY ? '' : 'hidden' ?>>
      <label class="form-label" for="end_date">Last Day of Tour</label>
      <input class="form-control" id="end_date" type="date" name="end_date" value="<?= e($fields['end_date']) ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="passengers">Passengers</label>
      <input class="form-control" id="passengers" type="number" min="1" max="60" name="passengers" required value="<?= e($fields['passengers']) ?>" />
    </div>
    <div class="form-group span-2">
      <label class="form-label" for="notes">Special Requirements (Optional)</label>
      <textarea class="form-control" id="notes" name="notes" placeholder="Let us know your needs..."><?= e($fields['notes']) ?></textarea>
    </div>
  </div>
  <div class="form-actions">
    <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/customer/vehicles.php">Cancel</a>
    <button class="btn btn-primary" id="book-next" type="submit">Next</button>
  </div>
</form>
<?php elseif ($step === 2): ?>
<div class="split">
  <section class="summary-card">
    <h2>Payment Details</h2>
    <?php if (!empty($errors['general'])): ?>
      <div class="alert alert-error" role="alert"><?= e($errors['general']) ?></div>
    <?php endif; ?>
    <?php foreach ($errors as $key => $message): ?>
      <?php if ($key === 'general') { continue; } ?>
      <div class="form-error"><?= e($message) ?></div>
    <?php endforeach; ?>
    <div class="pay-brand">
      <strong>PayHere sandbox</strong>
      <span class="visa-pill">TEST</span>
    </div>
    <form method="post" action="<?= e(BASE_URL) ?>/customer/book.php">
      <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
      <input type="hidden" name="step" value="2" />
      <input type="hidden" name="vehicle" value="<?= e($catalogId) ?>" />
      <input type="hidden" name="fare_type" value="<?= e($fareType) ?>" />
      <input type="hidden" name="trip_type" value="<?= e($fields['trip_type']) ?>" />
      <input type="hidden" name="pickup" value="<?= e($fields['pickup']) ?>" />
      <input type="hidden" name="destination" value="<?= e($fields['destination']) ?>" />
      <input type="hidden" name="date" value="<?= e($fields['date']) ?>" />
      <input type="hidden" name="end_date" value="<?= e($fields['end_date']) ?>" />
      <input type="hidden" name="time" value="<?= e($fields['time']) ?>" />
      <input type="hidden" name="passengers" value="<?= e($fields['passengers']) ?>" />
      <input type="hidden" name="notes" value="<?= e($fields['notes']) ?>" />
      <input type="hidden" name="distance_km" value="<?= e($fields['distance_km']) ?>" />
      <p class="sandbox-note">Pay Now opens the free PayHere sandbox. The card is entered there, not saved here, and no real money is charged. Use Visa 4916217501611292, Mastercard 5307732125531191, or Amex 346781005510225, with any future expiry and any CVV. Any other card is declined.</p>
      <?php if (!payhere_ready()): ?>
        <div class="alert alert-warning" role="status">The sandbox keys are not in the .env file yet. Copy .env.example to .env and add the Merchant ID, Merchant Secret, App ID, and App Secret from sandbox.payhere.lk.</div>
      <?php endif; ?>
      <div class="form-actions">
        <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/customer/book.php?step=1&vehicle=<?= e($catalogId) ?>&fare_type=<?= e($fareType) ?>&trip_type=<?= e($fields['trip_type']) ?>&pickup=<?= e($fields['pickup']) ?>&destination=<?= e($fields['destination']) ?>&date=<?= e($fields['date']) ?>&end_date=<?= e($fields['end_date']) ?>&time=<?= e($fields['time']) ?>&passengers=<?= e($fields['passengers']) ?>&notes=<?= e($fields['notes']) ?>">Back</a>
        <button class="btn btn-primary" type="submit" <?= payhere_ready() && $quote !== null && !$needsBack ? '' : 'disabled' ?>>Pay with PayHere</button>
      </div>
    </form>
  </section>
  <aside class="summary-card">
    <p class="trip-kicker">Booking Summary</p>
    <h2><?= e($quote['vehicle_type'] ?? $fareType) ?></h2>
    <div class="detail-row"><span>Trip</span><strong><?= e($fields['trip_type']) ?></strong></div>
    <div class="detail-row"><span>When</span><strong><?= e($displayDate) ?>, <?= e($displayTime) ?></strong></div>
    <div class="detail-row"><span>Route</span><strong><?= e($fields['pickup']) ?> → <?= e($fields['destination']) ?></strong></div>
    <div class="detail-row"><span>Passengers</span><strong><?= e($fields['passengers']) ?></strong></div>
    <div class="detail-row"><span>Fare type</span><strong><?= e($quote['vehicle_type'] ?? $fareType) ?></strong></div>
    <div class="detail-row"><span>Distance</span><strong><?= $quote ? e(ui_km($quote['distance_km'])) : '—' ?></strong></div>
    <div class="detail-row"><span>Rate</span><strong><?= $quote ? e(ui_lkr($quote['rate_per_km'])) . ' / km' : '—' ?></strong></div>
    <div class="summary-total"><span>Total Amount</span><span><?= $quote ? e(ui_lkr($quote['total_amount'])) : '—' ?></span></div>
  </aside>
</div>
<?php else: ?>
<section class="form-card">
  <div class="success-hero">
    <div class="success-mark">✓</div>
    <h2>Booking request sent</h2>
    <p class="page-lead">Reference <strong><?= e(Booking::reference((int) $saved['booking_id'])) ?></strong> is pending. <?= ($saved['payment_status'] ?? '') === 'SUCCESS' ? 'PayHere confirmed the sandbox payment. A transport officer will assign a vehicle and driver.' : 'The PayHere payment is not confirmed yet.' ?></p>
  </div>
  <div class="detail-row"><span>Status</span><strong><?= e(Booking::label($saved['status'])) ?></strong></div>
  <div class="detail-row"><span>Trip</span><strong><?= e($saved['trip_type']) ?></strong></div>
  <div class="detail-row"><span>When</span><strong><?= e(Booking::dates($saved)) ?>, <?= e(date('h:i A', strtotime((string) $saved['booking_time']))) ?></strong></div>
  <div class="detail-row"><span>Route</span><strong><?= e($saved['pickup_location']) ?> → <?= e($saved['destination']) ?></strong></div>
  <div class="detail-row"><span>Payment</span><strong><?= e($saved['payment_status'] ?: 'PENDING') ?></strong></div>
  <?php if ($saved['distance_km'] !== null && $saved['rate_per_km'] !== null): ?>
    <div class="detail-row"><span>Distance</span><strong><?= e(ui_km($saved['distance_km'])) ?></strong></div>
    <div class="detail-row"><span>Rate</span><strong><?= e(ui_lkr($saved['rate_per_km'])) ?> / km<?= $saved['fare_type'] ? ' · ' . e($saved['fare_type']) : '' ?></strong></div>
  <?php endif; ?>
  <div class="summary-total"><span>Total</span><span><?= e(ui_lkr($saved['total_amount'])) ?></span></div>
  <div class="form-actions">
    <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/customer/bookings.php">My Bookings</a>
    <?php if (($saved['payment_status'] ?? '') === 'PENDING'): ?>
      <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/customer/payhere-start.php?id=<?= (int) $saved['booking_id'] ?>">Continue to PayHere</a>
    <?php else: ?>
      <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/customer/booking.php?id=<?= (int) $saved['booking_id'] ?>">View booking</a>
    <?php endif; ?>
  </div>
</section>
<?php
endif;
if ($step === 1) {
    ?>
<script>
window.tourrideMeters = null;
function tourrideRupees(value) {
  var rounded = Math.round(value * 100) / 100;
  var whole = Math.abs(rounded - Math.round(rounded)) < 0.001;
  return 'Rs. ' + (whole ? Math.round(rounded).toLocaleString('en-US') : rounded.toFixed(2));
}
window.tourrideSetDistance = function (meters) {
  window.tourrideMeters = typeof meters === 'number' ? meters : null;
  var kmEl = document.getElementById('trip-km');
  var totalEl = document.getElementById('trip-total');
  var box = document.getElementById('trip-quote');
  var hidden = document.getElementById('distance_km');
  if (!kmEl || !totalEl || !box) return;
  if (typeof meters !== 'number' || !(meters > 0)) {
    kmEl.textContent = 'Calculating the route';
    totalEl.textContent = '\u2014';
    if (hidden) hidden.value = '';
    return;
  }
  var km = Math.round(meters / 100) / 10;
  var total = Math.round(km * Number(box.dataset.rate) * 100) / 100;
  kmEl.textContent = km.toLocaleString('en-US', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + ' km';
  totalEl.textContent = tourrideRupees(total);
  if (hidden) hidden.value = String(km);
};
function tourrideApplyRate() {
  var fareSelect = document.getElementById('fare_type');
  if (!fareSelect) return;
  var list = JSON.parse(fareSelect.dataset.rates || '{}');
  var rate = Number(list[fareSelect.value] || 0);
  var box = document.getElementById('trip-quote');
  var rateEl = document.getElementById('trip-rate');
  if (box) box.dataset.rate = String(rate);
  if (rateEl) rateEl.textContent = tourrideRupees(rate) + ' / km';
  if (typeof window.tourrideMeters === 'number') window.tourrideSetDistance(window.tourrideMeters);
}
function tourrideFitVehicles() {
  var select = document.getElementById('fare_type');
  var passengersEl = document.getElementById('passengers');
  var note = document.getElementById('vehicle-fit');
  var next = document.getElementById('book-next');
  if (!select || !passengersEl) return;
  var passengers = Number(passengersEl.value || 0);
  var seats = JSON.parse(select.dataset.seats || '{}');
  var best = '';
  var bestSeats = Infinity;
  Array.prototype.forEach.call(select.options, function (option) {
    var capacity = Number(seats[option.value] || 0);
    var ok = passengers >= 1 && capacity >= passengers;
    option.disabled = !ok;
    option.hidden = !ok;
    if (ok && capacity < bestSeats) {
      best = option.value;
      bestSeats = capacity;
    }
  });
  var selected = select.options[select.selectedIndex];
  if ((!selected || selected.disabled) && best) {
    select.value = best;
    tourrideApplyRate();
  }
  if (note) note.hidden = best !== '';
  if (next) next.disabled = best === '';
}
var fareSelect = document.getElementById('fare_type');
if (fareSelect) fareSelect.addEventListener('change', tourrideApplyRate);
var passengersEl = document.getElementById('passengers');
if (passengersEl) {
  passengersEl.addEventListener('input', tourrideFitVehicles);
  passengersEl.addEventListener('change', tourrideFitVehicles);
}
tourrideFitVehicles();
function tourrideTourDates() {
  var isTour = document.getElementById('trip_type').value === <?= json_encode(Booking::MULTI_DAY) ?>;
  var first = document.getElementById('date').value;
  var last = document.getElementById('end_date');
  document.getElementById('end-date-group').hidden = !isTour;
  last.required = isTour;
  last.disabled = !isTour;
  if (first) {
    var next = new Date(first + 'T00:00:00Z');
    next.setUTCDate(next.getUTCDate() + 1);
    last.min = next.toISOString().slice(0, 10);
  }
}
document.getElementById('trip_type').addEventListener('change', tourrideTourDates);
document.getElementById('date').addEventListener('change', tourrideTourDates);
tourrideTourDates();
</script>
    <?php
    maps_book_scripts();
}
ui_close();
