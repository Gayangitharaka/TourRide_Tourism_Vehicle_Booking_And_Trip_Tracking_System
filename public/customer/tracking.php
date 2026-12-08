<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/helpers/maps.php';
require_once __DIR__ . '/../../src/models/Booking.php';
ui_guard(ROLE_CUSTOMER);

$bookings = new Booking();
$userId = (int) getUserId();
$requested = maps_booking_id();
$trip = null;
if ($requested > 0) {
    $found = $bookings->tripByBooking($requested);
    if ($found !== null && (int) $found['customer_user_id'] === $userId) {
        $trip = $found;
    } else {
        setFlash('That trip could not be found.', 'error');
        header('Location: ' . BASE_URL . '/customer/tracking.php');
        exit();
    }
} else {
    $trip = $bookings->inProgressForCustomer($userId);
}

ui_open([
    'title' => 'Live Tracking',
    'heading' => 'Live Trip Tracking',
    'active' => 'tracking',
    'breadcrumb' => 'Customer › Tracking',
]);

if ($trip === null): ?>
  <section class="trip-panel">
    <p class="trip-kicker">Live tracking</p>
    <h2>No live trip</h2>
    <p class="page-lead">Live tracking opens when a driver has started your trip.</p>
    <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/customer/bookings.php">My bookings</a>
  </section>
<?php
    ui_close();
    return;
endif;

$point = $bookings->latestLocation((int) $trip['trip_id']);
$pointUrl = BASE_URL . '/customer/tracking-point.php?id=' . (int) $trip['booking_id'];
$backUrl = BASE_URL . '/customer/booking.php?id=' . (int) $trip['booking_id'];
$backLabel = 'View booking';
$audience = 'customer';
require __DIR__ . '/../../src/views/live_tracking.php';
ui_close();
