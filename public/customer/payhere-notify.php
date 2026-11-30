<?php
require_once __DIR__ . '/../../src/helpers/payhere.php';
require_once __DIR__ . '/../../src/models/Booking.php';

http_response_code(200);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !payhere_notification_ok($_POST)) {
    exit;
}

$status = payhere_status((string) ($_POST['status_code'] ?? ''));
$bookingId = payhere_booking_id((string) ($_POST['order_id'] ?? ''));
$currency = strtoupper((string) ($_POST['payhere_currency'] ?? ''));
if ($status === null || $bookingId === null || ($status === 'SUCCESS' && $currency !== 'LKR')) {
    exit;
}

$method = 'PayHere';
$gatewayMethod = trim((string) ($_POST['method'] ?? ''));
if ($gatewayMethod !== '') {
    $method .= ' ' . preg_replace('/[^A-Za-z0-9 ]/', '', $gatewayMethod);
}

try {
    (new Booking())->applyGatewayPayment(
        $bookingId,
        $status,
        (string) ($_POST['payment_id'] ?? ''),
        $method,
        (string) ($_POST['payhere_amount'] ?? '')
    );
} catch (Throwable $e) {
    error_log('PayHere notification failed: ' . $e->getMessage());
}
