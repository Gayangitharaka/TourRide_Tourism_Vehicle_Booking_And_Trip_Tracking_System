<?php
area('Fare and payment');

// Put a distance where the application caches Google's answer, so no request leaves this machine.
$quote = function (float $googleKm, ?float $browserKm, string $type): array {
    $_SESSION['fare_km']["colombo\nkandy"] = ['at' => time(), 'km' => $googleKm];

    return (new Rate())->quote('car', 'Colombo', 'Kandy', $browserKm, $type);
};
test('Fare is distance times rate: 120 km by van at 160.00 is 19200.00', fn () => same(19200.0, $quote(120, 120, 'Van')['total_amount']));
test('A browser distance far below Google\'s is ignored', fn () => same(120.0, $quote(120, 1, 'Van')['distance_km']));
test('A booking keeps its fare when the rate changes later', function () use ($quote) {
    $input = ['pickup' => 'Colombo', 'destination' => 'Kandy', 'date' => day(5), 'time' => '10:00', 'passengers' => '2', 'trip_type' => 'Day Tour'];
    $id = (new Booking())->create(make_customer()['user_id'], $input, $quote(100, 100, 'Car'));
    same([], (new Rate())->save(['Car' => '99', 'SUV' => '120', 'Van' => '160', 'Minibus' => '200', 'Bus' => '250'], Rate::SEATS));
    $booking = (new Booking())->find($id);
    same([85.0, 8500.0], [(float) $booking['rate_per_km'], (float) $booking['total_amount']]);
    same(9900.0, $quote(100, 100, 'Car')['total_amount'], 'new fare');
});
test('An invalid rate saves nothing', function () {
    $errors = (new Rate())->save(['Car' => '-5', 'SUV' => '1', 'Van' => '1', 'Minibus' => '1', 'Bus' => '1'], Rate::SEATS);
    same(['Car'], array_keys($errors));
    same(120.0, (float) (new Rate())->forType('SUV')['rate_per_km']);
});
test('A payment of the wrong amount is not accepted', function () {
    $id = make_booking(payment: 'PENDING');
    same(false, (new Booking())->applyGatewayPayment($id, 'SUCCESS', 'P1', 'PayHere', '1.00'));
    same('PENDING', payment_status($id));
});
test('A paid booking stays paid if a later message says cancelled', function () {
    $id = make_booking(payment: 'PENDING');
    same(true, (new Booking())->applyGatewayPayment($id, 'SUCCESS', 'P2', 'PayHere', '10200.00'));
    same(false, (new Booking())->applyGatewayPayment($id, 'CANCELLED', '', 'PayHere', '0'));
    same('SUCCESS', payment_status($id));
});

$notify = function (int $id, bool $forged): void {
    $config = payhere_config();
    if ($config['merchant_secret'] === '') {
        throw new SkipTest('Needs the PayHere sandbox keys in .env.');
    }
    $post = [
        'merchant_id' => $config['merchant_id'], 'order_id' => Booking::reference($id), 'payment_id' => 'TEST',
        'payhere_amount' => '10200.00', 'payhere_currency' => 'LKR', 'status_code' => '2', 'method' => 'TEST',
    ];
    $secret = strtoupper(md5($forged ? 'wrong secret' : $config['merchant_secret']));
    $post['md5sig'] = strtoupper(md5($post['merchant_id'] . $post['order_id'] . $post['payhere_amount'] . 'LKR' . '2' . $secret));
    (new Browser())->open('/customer/payhere-notify.php', $post);
};
test('A payment message with a forged signature is ignored', function () use ($notify) {
    $id = make_booking(payment: 'PENDING');
    $notify($id, true);
    same('PENDING', payment_status($id));
});
test('A payment message with the correct signature marks the booking paid', function () use ($notify) {
    $id = make_booking(payment: 'PENDING');
    $notify($id, false);
    same('SUCCESS', payment_status($id));
});
