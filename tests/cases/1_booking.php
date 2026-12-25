<?php
area('Booking and assignment');

$valid = ['pickup' => 'Colombo', 'destination' => 'Kandy', 'date' => day(1), 'time' => '10:00', 'passengers' => '2', 'trip_type' => 'Day Tour'];

test('A complete booking form is accepted', fn () => same([], (new Booking())->validate($valid)));
test('An empty form reports every required field', fn () =>
    same(['trip_type', 'pickup', 'destination', 'date', 'time', 'passengers'], array_keys((new Booking())->validate([]))));
test('Bad values are refused: past date, 0 and 61 passengers, same place', function () use ($valid) {
    $check = fn (array $change) => array_keys((new Booking())->validate($change + $valid));
    same(['date'], $check(['date' => day(-1)]));
    same(['passengers'], $check(['passengers' => '0']));
    same(['passengers'], $check(['passengers' => '61']));
    same(['destination'], $check(['destination' => 'COLOMBO']));
});
test('Assigning creates one trip and updates the booking', function () {
    $trip = make_trip();
    same('ASSIGNED', booking_status($trip['booking_id']));
    same(1, (int) scalar('SELECT COUNT(*) FROM trips WHERE booking_id = ?', [$trip['booking_id']]));
});

$refused = function (string $message, array $booking = [], array $vehicle = [], array $driver = [], string $payment = 'SUCCESS'): void {
    $id = make_booking($booking, $payment);
    contains($message, (new Booking())->assign($id, make_vehicle($vehicle), make_driver($driver)['driver_id']));
    same('PENDING', booking_status($id));
    same(0, (int) scalar('SELECT COUNT(*) FROM trips WHERE booking_id = ?', [$id]));
};
test('An unpaid booking cannot be assigned', fn () => $refused('until the PayHere payment succeeds', payment: 'PENDING'));
test('A vehicle with too few seats is refused', fn () => $refused('enough seats', ['passenger_count' => 5]));
test('A vehicle with exactly enough seats is accepted', fn () =>
    same(null, (new Booking())->assign(make_booking(['passenger_count' => 4]), make_vehicle(), make_driver()['driver_id'])));
test('A vehicle in maintenance is refused', fn () => $refused('vehicle is not available', vehicle: ['status' => 'MAINTENANCE']));
test('An unavailable driver is refused', fn () => $refused('driver is not available', driver: ['availability_status' => 'UNAVAILABLE']));
test('A licence that expires before the trip is refused', fn () => $refused('licence expires', driver: ['license_expiry_date' => day(9)]));
test('A licence that expires on the trip date is accepted', fn () =>
    same(null, (new Booking())->assign(make_booking(), make_vehicle(), make_driver(['license_expiry_date' => day(10)])['driver_id'])));

test('A vehicle is refused twice on one date and allowed the next day', function () {
    $trip = make_trip();
    contains('vehicle is already assigned', (new Booking())->assign(make_booking(), $trip['vehicle_id'], make_driver()['driver_id']));
    same(null, (new Booking())->assign(make_booking(['booking_date' => day(11)]), $trip['vehicle_id'], make_driver()['driver_id']));
});
test('A driver is refused twice on one date', function () {
    $trip = make_trip();
    contains('driver is already assigned', (new Booking())->assign(make_booking(), make_vehicle(), $trip['driver_id']));
});
test('The officer is not offered busy or small vehicles, or busy drivers', function () {
    $trip = make_trip();
    $free = make_vehicle();
    $ids = array_map('intval', array_column((new Booking())->availableVehicles(day(10), day(10), 4), 'vehicle_id'));
    same([false, true], [in_array($trip['vehicle_id'], $ids, true), in_array($free, $ids, true)]);
    $ids = array_map('intval', array_column((new Booking())->availableVehicles(day(10), day(10), 5), 'vehicle_id'));
    same(false, in_array($free, $ids, true));
    $ids = array_map('intval', array_column((new Booking())->availableDrivers(day(10), day(10)), 'driver_id'));
    same(false, in_array($trip['driver_id'], $ids, true));
});
test('Two officers assign one vehicle at the same moment: only one succeeds', function () {
    // Separate bookings and drivers, so the vehicle is the only thing in conflict.
    $vehicle = make_vehicle();
    $jobs = [[make_booking(), make_driver()['driver_id']], [make_booking(), make_driver()['driver_id']]];

    // Hold the vehicle row until both officers are waiting for it, then let go.
    getDB()->beginTransaction();
    scalar('SELECT vehicle_id FROM vehicles WHERE vehicle_id = ? FOR UPDATE', [$vehicle]);
    $workers = [];
    foreach ($jobs as [$booking, $driver]) {
        $process = proc_open([PHP_BINARY, dirname(__DIR__) . '/assign_worker.php', (string) $booking, (string) $vehicle, (string) $driver], [1 => ['pipe', 'w']], $pipes);
        $workers[] = [$process, $pipes[1]];
    }
    $waiting = 0;
    for ($i = 0; $i < 50 && $waiting < 2; $i++) {
        usleep(200000);
        $waiting = (int) scalar("SELECT COUNT(*) FROM information_schema.innodb_trx WHERE trx_state = 'LOCK WAIT'");
    }
    getDB()->commit();

    $answers = [];
    foreach ($workers as [$process, $pipe]) {
        $answers[] = stream_get_contents($pipe);
        proc_close($process);
    }
    sort($answers);
    same(2, $waiting, 'officers waiting for the vehicle');
    same(['ASSIGNED', 'That vehicle is already assigned on this date.'], $answers, 'answers');
    same(1, (int) scalar('SELECT COUNT(*) FROM trips WHERE vehicle_id = ?', [$vehicle]), 'trips');
});

$tour = ['trip_type' => 'Multi-day Tour', 'booking_date' => day(10), 'end_date' => day(12)];
test('A tour blocks its vehicle and driver on every day, and no others', function () use ($tour) {
    $vehicle = make_vehicle();
    $driver = make_driver()['driver_id'];
    same(null, (new Booking())->assign(make_booking($tour), $vehicle, $driver));
    foreach ([10, 11, 12] as $n) {
        $other = ['booking_date' => day($n)];
        contains('vehicle is already assigned', (new Booking())->assign(make_booking($other), $vehicle, make_driver()['driver_id']));
        contains('driver is already assigned', (new Booking())->assign(make_booking($other), make_vehicle(), $driver));
        same(false, in_array($vehicle, array_map('intval', array_column((new Booking())->availableVehicles(day($n), day($n), 1), 'vehicle_id')), true));
        same(false, in_array($driver, array_map('intval', array_column((new Booking())->availableDrivers(day($n), day($n)), 'driver_id')), true));
    }
    foreach ([9, 13] as $n) {
        same(null, (new Booking())->assign(make_booking(['booking_date' => day($n)]), $vehicle, $driver), "day $n");
    }
});
test('A tour is refused if the vehicle is busy on a later day of it', function () use ($tour) {
    $vehicle = make_vehicle();
    same(null, (new Booking())->assign(make_booking(['booking_date' => day(11)]), $vehicle, make_driver()['driver_id']));
    contains('one of these dates', (new Booking())->assign(make_booking($tour), $vehicle, make_driver()['driver_id']));
});
test('A licence must last until the tour ends', fn () => $refused('licence expires', $tour, driver: ['license_expiry_date' => day(11)]));
test('A tour needs a last day, after the first and within 30 days', function () use ($valid) {
    $check = fn (?string $end) => array_keys((new Booking())->validate(['trip_type' => 'Multi-day Tour', 'end_date' => $end] + $valid));
    same([['end_date'], ['end_date'], [], [], ['end_date']], [$check(null), $check(day(1)), $check(day(2)), $check(day(30)), $check(day(31))]);
});
test('The last day is saved for a tour and ignored for other trips', function () use ($valid) {
    $quote = ['total_amount' => 100, 'distance_km' => 1, 'rate_per_km' => 100, 'vehicle_type' => 'Car'];
    $save = fn (string $type) => (new Booking())->find((new Booking())->create(make_customer()['user_id'], ['trip_type' => $type, 'end_date' => day(3)] + $valid, $quote))['end_date'];
    same([day(3), null], [$save('Multi-day Tour'), $save('Day Tour')]);
});
test('A pickup time that has already passed today is refused', function () use ($valid) {
    $check = fn (string $time, int $day) => array_keys((new Booking())->validate(['date' => day($day), 'time' => $time] + $valid));
    same([['time'], ['time'], []], [$check('00:00', 0), $check(date('H:i'), 0), $check('00:00', 1)]);
});
test('PHP and MySQL agree on the time', fn () =>
    same(true, abs(strtotime((string) scalar('SELECT NOW()')) - time()) < 5));
