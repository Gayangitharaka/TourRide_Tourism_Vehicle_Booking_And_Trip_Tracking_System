<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Booking.php';
require_once __DIR__ . '/../../src/helpers/payhere.php';
require_once __DIR__ . '/../../src/helpers/maps.php';
ui_guard(ROLE_CUSTOMER);

$bookings = new Booking();
$step = (int) ($_GET['step'] ?? $_POST['step'] ?? 1);
if ($step < 1 || $step > 3) {
    $step = 1;
}

$catalogId = (string) ($_POST['vehicle'] ?? $_GET['vehicle'] ?? 'corolla');
$quote = Booking::quote($catalogId);
$vehicle = sample_catalog_item($catalogId);
$errors = [];
$savedId = (int) ($_GET['id'] ?? 0);

$fields = [
    'trip_type' => (string) ($_POST['trip_type'] ?? $_GET['trip_type'] ?? 'Airport Transfer'),
    'pickup' => (string) ($_POST['pickup'] ?? $_GET['pickup'] ?? 'Bandaranaike International Airport'),
    'destination' => (string) ($_POST['destination'] ?? $_GET['destination'] ?? 'Kandy'),
    'date' => (string) ($_POST['date'] ?? $_GET['date'] ?? date('Y-m-d')),
    'time' => (string) ($_POST['time'] ?? $_GET['time'] ?? '10:00'),
    'passengers' => (string) ($_POST['passengers'] ?? $_GET['passengers'] ?? '1'),
    'notes' => (string) ($_POST['notes'] ?? $_GET['notes'] ?? ''),
];
if (strlen($fields['time']) > 5) {
    $fields['time'] = substr($fields['time'], 0, 5);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('Invalid request. Please try again.', 'error');
        header('Location: ' . BASE_URL . '/customer/book.php');
        exit();
    }
    $errors = $bookings->validate($fields);
    $payer = payhere_payer((int) getUserId());
    if (!payhere_ready()) {
        $errors['general'] = 'PayHere sandbox keys are not set up yet. Add them in the .env file.';
    } elseif ($payer === null || !filter_var($payer['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['general'] = 'A valid email is required before payment.';
    } elseif (!preg_match('/^\+?\d{9,15}$/', $payer['phone'])) {
        $errors['general'] = 'Your account needs a valid phone number before payment.';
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

$displayDate = $fields['date'] !== '' ? date('d M Y', strtotime($fields['date']) ?: time()) : '';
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
    <div class="form-group">
      <label class="form-label" for="time">Time</label>
      <input class="form-control" id="time" type="time" name="time" required value="<?= e($fields['time']) ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="date">Date</label>
      <input class="form-control" id="date" type="date" name="date" required min="<?= e(date('Y-m-d')) ?>" value="<?= e($fields['date']) ?>" />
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
    <button class="btn btn-primary" type="submit">Next</button>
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
      <input type="hidden" name="trip_type" value="<?= e($fields['trip_type']) ?>" />
      <input type="hidden" name="pickup" value="<?= e($fields['pickup']) ?>" />
      <input type="hidden" name="destination" value="<?= e($fields['destination']) ?>" />
      <input type="hidden" name="date" value="<?= e($fields['date']) ?>" />
      <input type="hidden" name="time" value="<?= e($fields['time']) ?>" />
      <input type="hidden" name="passengers" value="<?= e($fields['passengers']) ?>" />
      <input type="hidden" name="notes" value="<?= e($fields['notes']) ?>" />
      <p class="sandbox-note">Pay Now opens the free PayHere sandbox. The card is entered there, not saved here, and no real money is charged. Use Visa 4916217501611292, Mastercard 5307732125531191, or Amex 346781005510225, with any future expiry and any CVV. Any other card is declined.</p>
      <?php if (!payhere_ready()): ?>
        <div class="alert alert-warning" role="status">The sandbox keys are not in the .env file yet. Copy .env.example to .env and add the Merchant ID, Merchant Secret, App ID, and App Secret from sandbox.payhere.lk.</div>
      <?php endif; ?>
      <div class="form-actions">
        <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/customer/book.php?step=1&vehicle=<?= e($catalogId) ?>&trip_type=<?= e($fields['trip_type']) ?>&pickup=<?= e($fields['pickup']) ?>&destination=<?= e($fields['destination']) ?>&date=<?= e($fields['date']) ?>&time=<?= e($fields['time']) ?>&passengers=<?= e($fields['passengers']) ?>&notes=<?= e($fields['notes']) ?>">Back</a>
        <button class="btn btn-primary" type="submit" <?= payhere_ready() ? '' : 'disabled' ?>>Pay with PayHere</button>
      </div>
    </form>
  </section>
  <aside class="summary-card">
    <p class="trip-kicker">Booking Summary</p>
    <h2><?= e($vehicle['name']) ?></h2>
    <p class="page-lead">Quoted vehicle · the officer assigns the actual vehicle</p>
    <div class="detail-row"><span>Trip</span><strong><?= e($fields['trip_type']) ?></strong></div>
    <div class="detail-row"><span>When</span><strong><?= e($displayDate) ?>, <?= e($displayTime) ?></strong></div>
    <div class="detail-row"><span>Route</span><strong><?= e($fields['pickup']) ?> → <?= e($fields['destination']) ?></strong></div>
    <div class="detail-row"><span>Passengers</span><strong><?= e($fields['passengers']) ?></strong></div>
    <div class="summary-total"><span>Total Amount</span><span><?= e(ui_money($quote)) ?></span></div>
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
  <div class="detail-row"><span>When</span><strong><?= e(date('d M Y', strtotime((string) $saved['booking_date']))) ?>, <?= e(date('h:i A', strtotime((string) $saved['booking_time']))) ?></strong></div>
  <div class="detail-row"><span>Route</span><strong><?= e($saved['pickup_location']) ?> → <?= e($saved['destination']) ?></strong></div>
  <div class="detail-row"><span>Payment</span><strong><?= e($saved['payment_status'] ?: 'PENDING') ?></strong></div>
  <div class="summary-total"><span>Total</span><span><?= e(ui_money($saved['total_amount'])) ?></span></div>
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
    maps_book_scripts();
}
ui_close();
