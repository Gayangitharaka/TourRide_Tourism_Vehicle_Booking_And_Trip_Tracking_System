<?php
require_once __DIR__ . '/../../src/helpers/maps.php';
require_once __DIR__ . '/../../src/models/Booking.php';

maps_require_role(ROLE_DRIVER);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    maps_json(['ok' => false, 'message' => 'Send the location with the location form.'], 405);
}
if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
    maps_json(['ok' => false, 'message' => 'Invalid request. Please try again.'], 403);
}

$latitude = $_POST['latitude'] ?? null;
$longitude = $_POST['longitude'] ?? null;
if (!is_numeric($latitude) || !is_numeric($longitude)) {
    maps_json(['ok' => false, 'message' => 'That location is not valid.'], 422);
}

$bookings = new Booking();
$driver = $bookings->driverForUser((int) getUserId());
if ($driver === null) {
    maps_json(['ok' => false, 'message' => 'Your driver profile could not be found.'], 404);
}

try {
    $reason = $bookings->recordLocation(
        (int) $driver['driver_id'],
        (int) ($_POST['trip_id'] ?? 0),
        (float) $latitude,
        (float) $longitude
    );
} catch (Throwable $e) {
    error_log('Location update failed: ' . $e->getMessage());
    maps_json(['ok' => false, 'message' => 'The location could not be saved. Please try again.'], 500);
}

if ($reason !== null) {
    $status = str_contains($reason, 'not be found') ? 404 : 422;
    maps_json(['ok' => false, 'message' => $reason], $status);
}

$tripId = (int) ($_POST['trip_id'] ?? 0);
maps_json(maps_point_payload($bookings->latestLocation($tripId), 'IN_PROGRESS'));
