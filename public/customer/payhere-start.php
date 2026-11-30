<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Booking.php';
require_once __DIR__ . '/../../src/helpers/payhere.php';
ui_guard(ROLE_CUSTOMER);

$bookings = new Booking();
$booking = $bookings->find((int) ($_GET['id'] ?? 0));
$owner = $bookings->customerIdForUser((int) getUserId());
if ($booking === null || (int) $booking['customer_id'] !== (int) $owner) {
    setFlash('That booking could not be found.', 'error');
    header('Location: ' . BASE_URL . '/customer/bookings.php');
    exit();
}
if (($booking['payment_status'] ?? '') === 'SUCCESS') {
    header('Location: ' . BASE_URL . '/customer/book.php?step=3&id=' . (int) $booking['booking_id']);
    exit();
}
if (!payhere_ready() || ($booking['payment_status'] ?? '') !== 'PENDING') {
    setFlash('This booking is not waiting for a PayHere payment.', 'error');
    header('Location: ' . BASE_URL . '/customer/booking.php?id=' . (int) $booking['booking_id']);
    exit();
}
$payer = payhere_payer((int) getUserId());
if ($payer === null || !preg_match('/^\+?\d{9,15}$/', $payer['phone'])) {
    setFlash('Your account needs a valid phone number before PayHere can open.', 'error');
    header('Location: ' . BASE_URL . '/customer/booking.php?id=' . (int) $booking['booking_id']);
    exit();
}

$checkout = payhere_checkout($booking, $payer);
$reference = Booking::reference((int) $booking['booking_id']);

ui_open([
    'title' => 'PayHere',
    'heading' => 'PayHere sandbox',
    'active' => 'book',
    'breadcrumb' => 'Customer › Payment',
]);
?>
<section class="form-card">
  <h2><?= e($reference) ?></h2>
  <p class="page-lead">You are continuing to the PayHere sandbox to pay <?= e(ui_money($booking['total_amount'])) ?>. The card is entered on PayHere.</p>
  <form id="payhere-checkout" method="post" action="<?= e($checkout['action']) ?>">
    <?php foreach ($checkout['fields'] as $name => $value): ?>
      <input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>" />
    <?php endforeach; ?>
    <button class="btn btn-primary" type="submit">Continue to PayHere</button>
  </form>
</section>
<script>
  document.getElementById('payhere-checkout').submit();
</script>
<?php
ui_close();
