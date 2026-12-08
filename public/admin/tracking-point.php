<?php
require_once __DIR__ . '/../../src/helpers/maps.php';
require_once __DIR__ . '/../../src/models/Booking.php';

maps_require_role(ROLE_TRANSPORT_OFFICER);

$bookings = new Booking();
$trip = $bookings->tripByBooking(maps_booking_id());
if ($trip === null) {
    maps_json(['ok' => false, 'message' => 'That trip could not be found.'], 404);
}

$point = $bookings->latestLocation((int) $trip['trip_id']);
maps_json(maps_point_payload($point, (string) $trip['trip_status']));
