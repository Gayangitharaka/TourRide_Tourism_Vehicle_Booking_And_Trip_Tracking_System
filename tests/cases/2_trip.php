<?php
area('Trips and tracking');

test('Starting below the vehicle mileage is refused', function () {
    $trip = make_trip();
    contains('cannot be lower than the vehicle mileage', (new Booking())->startTrip($trip['driver_id'], $trip['trip_id'], '49999'));
    same('ASSIGNED', booking_status($trip['booking_id']));
});
test('A full trip records distance and frees the vehicle and driver', function () {
    $trip = make_trip();
    $bookings = new Booking();
    same(null, $bookings->startTrip($trip['driver_id'], $trip['trip_id'], '50000'));
    same('IN_PROGRESS', booking_status($trip['booking_id']));
    same('ASSIGNED', scalar('SELECT status FROM vehicles WHERE vehicle_id = ?', [$trip['vehicle_id']]));
    contains('cannot be lower than the starting reading', $bookings->completeTrip($trip['driver_id'], $trip['trip_id'], '49000', ''));
    same(null, $bookings->completeTrip($trip['driver_id'], $trip['trip_id'], '50120.5', 'Done'));
    same('COMPLETED', booking_status($trip['booking_id']));
    same(120.5, (float) scalar('SELECT distance FROM trips WHERE trip_id = ?', [$trip['trip_id']]));
    same(50120.5, (float) scalar('SELECT current_odometer FROM vehicles WHERE vehicle_id = ?', [$trip['vehicle_id']]));
    same('AVAILABLE', scalar('SELECT status FROM vehicles WHERE vehicle_id = ?', [$trip['vehicle_id']]));
    same('AVAILABLE', scalar('SELECT availability_status FROM drivers WHERE driver_id = ?', [$trip['driver_id']]));
});
test('A trip cannot be completed before it starts', function () {
    $trip = make_trip();
    contains('starting odometer', (new Booking())->completeTrip($trip['driver_id'], $trip['trip_id'], '50100', ''));
});
test('A driver cannot start another driver\'s trip', fn () =>
    contains('could not be found', (new Booking())->startTrip(make_driver()['driver_id'], make_trip()['trip_id'], '50000')));
test('A trip cannot start if its vehicle has gone into maintenance', function () {
    $trip = make_trip();
    getDB()->prepare("UPDATE vehicles SET status = 'MAINTENANCE' WHERE vehicle_id = ?")->execute([$trip['vehicle_id']]);
    contains('in maintenance', (new Booking())->startTrip($trip['driver_id'], $trip['trip_id'], '50000'));
});
test('Location is saved only during the trip, and only if it is valid', function () {
    $trip = make_trip();
    $bookings = new Booking();
    contains('only while the trip is in progress', $bookings->recordLocation($trip['driver_id'], $trip['trip_id'], 6.9, 79.8));
    $bookings->startTrip($trip['driver_id'], $trip['trip_id'], '50000');
    contains('not valid', $bookings->recordLocation($trip['driver_id'], $trip['trip_id'], 91, 79.8));
    same(null, $bookings->recordLocation($trip['driver_id'], $trip['trip_id'], 6.9271, 79.8612));
    same(6.9271, (float) $bookings->latestLocation($trip['trip_id'])['latitude']);
});
