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
$bookingsUrl = BASE_URL . '/customer/bookings.php';

if ($owns || $trusted) {
    if (($booking['payment_status'] ?? '') === 'PENDING') {
        $bookings->applyGatewayPayment($id, 'CANCELLED', '', 'PayHere', '0');
        setFlash('The PayHere payment was cancelled. No charge was made.', 'error');
    } elseif (($booking['payment_status'] ?? '') === 'SUCCESS') {
        setFlash('This booking is already paid.', 'success');
    } else {
        setFlash('The PayHere payment was cancelled.', 'error');
    }
}

if ($owns) {
    header('Location: ' . $bookingsUrl);
    exit();
}

$_SESSION['after_login'] = $bookingsUrl;
header('Location: ' . BASE_URL . '/login.php');
exit();
