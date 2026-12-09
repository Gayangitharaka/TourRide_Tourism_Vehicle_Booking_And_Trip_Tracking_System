<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Booking.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$bookings = new Booking();
$id = (int) ($_GET['id'] ?? 0);
$booking = $bookings->find($id);
if ($booking === null) {
    setFlash('That booking could not be found.', 'error');
    header('Location: ' . BASE_URL . '/admin/bookings.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('Invalid request. Please try again.', 'error');
    } elseif (($_POST['action'] ?? '') === 'reject') {
        $reason = $bookings->reject($id);
        setFlash($reason ?? 'Booking rejected.', $reason ? 'error' : 'success');
    } elseif (($_POST['action'] ?? '') === 'assign') {
        try {
            $reason = $bookings->assign($id, (int) ($_POST['vehicle_id'] ?? 0), (int) ($_POST['driver_id'] ?? 0));
            setFlash($reason ?? 'Vehicle and driver assigned.', $reason ? 'error' : 'success');
        } catch (Throwable $e) {
            error_log('Assignment failed: ' . $e->getMessage());
            setFlash('The assignment could not be saved. Please try again.', 'error');
        }
    }
    header('Location: ' . BASE_URL . '/admin/booking.php?id=' . $id);
    exit();
}

$reference = Booking::reference((int) $booking['booking_id']);
$waiting = in_array($booking['status'], ['PENDING', 'APPROVED'], true) && empty($booking['trip_id']);
$paid = ($booking['payment_status'] ?? '') === 'SUCCESS';
$canAssign = $waiting && $paid;
$vehicles = $canAssign ? $bookings->availableVehicles((string) $booking['booking_date'], (int) $booking['passenger_count']) : [];
$drivers = $canAssign ? $bookings->availableDrivers((string) $booking['booking_date']) : [];
$assignedVehicle = !empty($booking['vehicle_make'])
    ? $booking['vehicle_make'] . ' ' . $booking['vehicle_model'] . ' · ' . $booking['registration_number']
    : 'Not assigned yet';

ui_open([
    'title' => $reference,
    'heading' => 'Booking ' . $reference,
    'active' => 'bookings',
    'breadcrumb' => 'Transport Officer › Booking',
]);
?>
<div class="split">
  <section class="summary-card">
    <div class="pay-brand"><h2 style="margin:0;"><?= e($booking['customer_name']) ?></h2><?= ui_status(Booking::label($booking['status'])) ?></div>
    <div class="detail-row"><span>Phone</span><strong><?= e($booking['customer_phone'] ?: '—') ?></strong></div>
    <div class="detail-row"><span>Trip type</span><strong><?= e($booking['trip_type']) ?></strong></div>
    <div class="detail-row"><span>Date</span><strong><?= e(date('d M Y', strtotime((string) $booking['booking_date']))) ?>, <?= e(date('h:i A', strtotime((string) $booking['booking_time']))) ?></strong></div>
    <div class="detail-row"><span>Route</span><strong><?= e($booking['pickup_location'] . ' → ' . $booking['destination']) ?></strong></div>
    <div class="detail-row"><span>Passengers</span><strong><?= (int) $booking['passenger_count'] ?></strong></div>
    <div class="detail-row"><span>Vehicle</span><strong><?= e($assignedVehicle) ?></strong></div>
    <div class="detail-row"><span>Driver</span><strong><?= e($booking['driver_name'] ?: 'Not assigned yet') ?></strong></div>
    <?php if ($booking['distance_km'] !== null && $booking['rate_per_km'] !== null): ?>
      <div class="detail-row"><span>Distance</span><strong><?= e(ui_km($booking['distance_km'])) ?></strong></div>
      <div class="detail-row"><span>Rate</span><strong><?= e(ui_lkr($booking['rate_per_km'])) ?> / km<?= !empty($booking['fare_type']) ? ' · ' . e($booking['fare_type']) : '' ?></strong></div>
    <?php endif; ?>
    <div class="detail-row"><span>Amount</span><strong><?= e(ui_lkr($booking['total_amount'])) ?></strong></div>
    <div class="detail-row"><span>Payment</span><strong><?= e($booking['payment_status'] ?: '—') ?><?= $booking['payment_reference'] ? ' · ' . e($booking['payment_reference']) : '' ?></strong></div>
    <?php if (!empty($booking['special_requests'])): ?>
      <div class="detail-row"><span>Notes</span><strong><?= e($booking['special_requests']) ?></strong></div>
    <?php endif; ?>
    <div class="form-actions">
      <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/admin/bookings.php">Back</a>
      <?php if (($booking['trip_status'] ?? '') === 'IN_PROGRESS'): ?>
        <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/tracking.php?id=<?= (int) $booking['booking_id'] ?>">Live tracking</a>
      <?php elseif (!empty($booking['trip_id'])): ?>
        <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/trips.php">Open trips</a>
      <?php endif; ?>
    </div>
  </section>
  <aside class="summary-card">
    <?php if ($canAssign): ?>
      <h2>Assign vehicle and driver</h2>
      <p class="page-lead">Only vehicles with enough seats and drivers with a valid licence who are free on <?= e(date('d M Y', strtotime((string) $booking['booking_date']))) ?> are listed.</p>
      <?php if (!$vehicles || !$drivers): ?>
        <div class="alert alert-warning" role="status">
          <?= !$vehicles ? 'No suitable vehicle is free on this date.' : '' ?>
          <?= !$drivers ? ' No suitable driver is free on this date.' : '' ?>
          The assignment cannot be completed until both are available.
        </div>
      <?php endif; ?>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
        <input type="hidden" name="action" value="assign" />
        <div class="form-group">
          <label class="form-label" for="vehicle_id">Vehicle</label>
          <select class="form-control" id="vehicle_id" name="vehicle_id" required <?= $vehicles ? '' : 'disabled' ?>>
            <option value="">Choose a vehicle</option>
            <?php foreach ($vehicles as $vehicle): ?>
              <option value="<?= (int) $vehicle['vehicle_id'] ?>">
                <?= e($vehicle['registration_number'] . ' · ' . $vehicle['make'] . ' ' . $vehicle['model'] . ' · ' . $vehicle['capacity'] . ' seats') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="driver_id">Driver</label>
          <select class="form-control" id="driver_id" name="driver_id" required <?= $drivers ? '' : 'disabled' ?>>
            <option value="">Choose a driver</option>
            <?php foreach ($drivers as $driver): ?>
              <option value="<?= (int) $driver['driver_id'] ?>">
                <?= e($driver['full_name'] . ' · ' . $driver['license_number']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-actions">
          <button class="btn btn-primary" type="submit" <?= ($vehicles && $drivers) ? '' : 'disabled' ?>>Assign</button>
        </div>
      </form>
      <form method="post" onsubmit="return confirm('Reject this booking?')">
        <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
        <input type="hidden" name="action" value="reject" />
        <button class="btn btn-danger" type="submit">Reject booking</button>
      </form>
    <?php else: ?>
      <h2>Assignment</h2>
      <p class="page-lead"><?= $waiting && !$paid ? 'This booking is waiting for a successful PayHere sandbox payment.' : ($booking['status'] === 'REJECTED' ? 'This request was rejected.' : 'This booking already has its assignment.') ?></p>
      <?php if (!empty($booking['trip_status'])): ?>
        <div class="detail-row"><span>Trip</span><strong><?= e(Booking::tripLabel($booking['trip_status'])) ?></strong></div>
      <?php endif; ?>
    <?php endif; ?>
  </aside>
</div>
<?php ui_close(); ?>
