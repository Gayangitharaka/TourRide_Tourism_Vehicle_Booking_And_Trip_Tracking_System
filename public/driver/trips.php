<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Booking.php';
ui_guard(ROLE_DRIVER);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookings = new Booking();
    $driver = $bookings->driverForUser((int) getUserId());
    $tripId = (int) ($_POST['trip_id'] ?? 0);
    $tab = (string) ($_POST['tab'] ?? 'all');
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('Invalid request. Please try again.', 'error');
    } elseif ($driver === null) {
        setFlash('Your driver profile could not be found.', 'error');
    } else {
        try {
            $action = (string) ($_POST['action'] ?? '');
            $reason = match ($action) {
                'start' => $bookings->startTrip((int) $driver['driver_id'], $tripId, (string) ($_POST['start_odometer'] ?? '')),
                'complete' => $bookings->completeTrip(
                    (int) $driver['driver_id'],
                    $tripId,
                    (string) ($_POST['end_odometer'] ?? ''),
                    (string) ($_POST['remarks'] ?? '')
                ),
                default => 'Choose start or complete.',
            };
            if ($reason === null && $action === 'complete') {
                $tab = 'completed';
            }
            setFlash($reason ?? ($action === 'start' ? 'Trip started. Your location is being shared.' : 'Trip completed.'), $reason ? 'error' : 'success');
            if ($reason === null && $action === 'start') {
                header('Location: ' . BASE_URL . '/driver/location.php');
                exit();
            }
        } catch (Throwable $e) {
            error_log('Trip update failed: ' . $e->getMessage());
            setFlash('The trip could not be updated. Please try again.', 'error');
        }
    }
    $back = BASE_URL . '/driver/trips.php?tab=' . urlencode($tab) . '&trip=' . $tripId;
    header('Location: ' . $back);
    exit();
}

$tripNotice = getFlash();

ui_open([
    'title' => 'My Trips',
    'heading' => 'My Trips',
    'active' => 'trips',
    'breadcrumb' => 'Driver › Trips',
]);
require __DIR__ . '/../../src/views/driver_trips.php';
ui_close();
