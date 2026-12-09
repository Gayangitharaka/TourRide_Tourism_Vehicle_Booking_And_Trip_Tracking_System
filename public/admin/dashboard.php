<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Vehicle.php';
require_once __DIR__ . '/../../src/models/Booking.php';
require_once __DIR__ . '/../../src/models/Rate.php';
require_once __DIR__ . '/../../src/models/MaintenanceRecord.php';
require_once __DIR__ . '/../../src/models/ServiceSchedule.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$availableVehicles = (new Vehicle())->countStatus('AVAILABLE');
$bookingModel = new Booking();
$pendingBookings = $bookingModel->countStatus('PENDING');
$todayTrips = $bookingModel->countTripsOn(date('Y-m-d'));
$activeTrips = $bookingModel->countActiveTrips();
$recentBookings = $bookingModel->all(null, 6);
$fareRates = (new Rate())->all();
$maintenanceRecords = new MaintenanceRecord();
$upcomingMaintenance = array_slice(array_values(array_filter(
    (new ServiceSchedule())->upcoming((new Vehicle())->all(), $maintenanceRecords->latestByType()),
    [ServiceSchedule::class, 'needsAction']
)), 0, 3);

ui_open([
    'title' => 'Dashboard',
    'heading' => 'Dashboard',
    'active' => 'dashboard',
    'breadcrumb' => 'Transport Officer',
]);
?>
<div class="stat-grid">
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/admin/bookings.php?status=Pending">
    <div class="stat-icon stat-icon-orange"><?= ui_icon('list') ?></div>
    <div><div class="stat-value"><?= (int) $pendingBookings ?></div><div class="stat-label">Pending Bookings</div></div>
  </a>
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/admin/trips.php">
    <div class="stat-icon stat-icon-blue"><?= ui_icon('calendar') ?></div>
    <div><div class="stat-value"><?= (int) $todayTrips ?></div><div class="stat-label">Today's Trips</div></div>
  </a>
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/admin/trips.php">
    <div class="stat-icon stat-icon-green"><?= ui_icon('route') ?></div>
    <div><div class="stat-value"><?= (int) $activeTrips ?></div><div class="stat-label">Active Trips</div></div>
  </a>
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/admin/vehicles.php?status=Available">
    <div class="stat-icon stat-icon-red"><?= ui_icon('car') ?></div>
    <div><div class="stat-value"><?= (int) $availableVehicles ?></div><div class="stat-label">Available Vehicles</div></div>
  </a>
</div>
<section class="table-card" style="margin-bottom:1rem;">
  <div class="toolbar" style="padding:1rem 1rem 0;">
    <h2 style="color:var(--primary);font-size:1.1rem;">Fare rates</h2>
    <a class="section-link" href="<?= e(BASE_URL) ?>/admin/rates.php">Edit rates →</a>
  </div>
  <table class="data-table">
      <thead><tr><th>Vehicle type</th><th>Seats</th><th>Rate</th></tr></thead>
    <tbody>
      <?php foreach ($fareRates as $rate): ?>
        <tr>
          <td><?= e($rate['vehicle_type']) ?></td>
          <td><?= (int) $rate['seats'] ?></td>
          <td><?= e(ui_lkr($rate['rate_per_km'])) ?> / km</td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
<div class="two-col">
  <section class="table-card">
    <div class="toolbar" style="padding:1rem 1rem 0;">
      <h2 style="color:var(--primary);font-size:1.1rem;">Recent Bookings</h2>
      <a class="section-link" href="<?= e(BASE_URL) ?>/admin/bookings.php">View all →</a>
    </div>
    <table class="data-table">
      <thead><tr><th>ID</th><th>Customer</th><th>Trip Type</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
        <?php if (!$recentBookings): ?>
          <tr><td colspan="5">No bookings yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($recentBookings as $row): ?>
          <tr>
            <td><a href="<?= e(BASE_URL) ?>/admin/booking.php?id=<?= (int) $row['booking_id'] ?>"><?= e(Booking::reference((int) $row['booking_id'])) ?></a></td>
            <td><?= e($row['customer_name']) ?></td>
            <td><?= e($row['trip_type']) ?></td>
            <td><?= ui_status(Booking::label($row['status'])) ?></td>
            <td><?= e(date('d M Y', strtotime((string) $row['booking_date']))) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <aside class="panel" style="padding:1.15rem 1.25rem;">
    <h2>Upcoming Maintenance</h2>
    <ul class="mini-list">
      <?php if ($upcomingMaintenance === []): ?>
        <li><span>No services are due from the current mileage.</span></li>
      <?php endif; ?>
      <?php foreach ($upcomingMaintenance as $item): ?>
        <li>
          <span><strong><?= e($item['vehicle']['registration_number']) ?></strong><br><?= e($item['schedule']['service_name']) ?></span>
          <?= ui_status($item['attention']['label']) ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <a class="section-link" href="<?= e(BASE_URL) ?>/admin/maintenance-due.php">View all →</a>
  </aside>
</div>
<?php ui_close(); ?>
