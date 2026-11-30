<?php
require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/config/session.php';
require_once __DIR__ . '/../../src/models/Booking.php';
require_once __DIR__ . '/../../src/helpers/payhere.php';

startSession();

$bookings = new Booking();
$id = (int) ($_GET['id'] ?? 0);
$booking = $bookings->find($id);
$owner = isLoggedIn() ? $bookings->customerIdForUser((int) getUserId()) : null;
$owns = $booking !== null && $owner !== null && (int) $booking['customer_id'] === (int) $owner;
$trusted = $booking !== null && payhere_link_ok($id, (string) ($_GET['t'] ?? ''));

if (!$owns && !$trusted) {
    $_SESSION['after_login'] = BASE_URL . '/customer/bookings.php';
    setFlash('Please sign in to see your bookings.', 'warning');
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}

if (($booking['payment_status'] ?? '') !== 'SUCCESS' && payhere_can_confirm()) {
    $orderId = Booking::reference($id);
    $received = null;
    for ($try = 0; $try < 3 && $received === null; $try++) {
        if ($try > 0) {
            sleep(1);
        }
        $received = payhere_find_received($orderId);
    }
    if ($received !== null && strtoupper((string) ($received['currency'] ?? '')) === 'LKR') {
        $method = 'PayHere';
        $gatewayMethod = trim((string) ($received['payment_method']['method'] ?? ''));
        if ($gatewayMethod !== '') {
            $method .= ' ' . $gatewayMethod;
        }
        $bookings->applyGatewayPayment(
            $id,
            'SUCCESS',
            (string) ($received['payment_id'] ?? ''),
            $method,
            (string) ($received['amount'] ?? '')
        );
        $booking = $bookings->find($id);
    }
}

$reference = Booking::reference($id);
if (($booking['payment_status'] ?? '') === 'SUCCESS') {
    setFlash('Payment received for ' . $reference . '.', 'success');
} else {
    setFlash('PayHere has not confirmed ' . $reference . ' yet. Refresh My Bookings in a moment.', 'warning');
}

$bookingsUrl = BASE_URL . '/customer/bookings.php';
if ($owns) {
    header('Location: ' . $bookingsUrl);
    exit();
}

$_SESSION['after_login'] = $bookingsUrl;
header('Location: ' . BASE_URL . '/login.php');
exit();
