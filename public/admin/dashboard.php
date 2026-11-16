<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Vehicle.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$availableVehicles = (new Vehicle())->countStatus('AVAILABLE');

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
    <div><div class="stat-value">8</div><div class="stat-label">Pending Bookings</div></div>
  </a>
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/admin/trips.php">
    <div class="stat-icon stat-icon-blue"><?= ui_icon('calendar') ?></div>
    <div><div class="stat-value">12</div><div class="stat-label">Today's Trips</div></div>
  </a>
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/admin/trips.php">
    <div class="stat-icon stat-icon-green"><?= ui_icon('route') ?></div>
    <div><div class="stat-value">4</div><div class="stat-label">Active Trips</div></div>
  </a>
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/admin/vehicles.php?status=Available">
    <div class="stat-icon stat-icon-red"><?= ui_icon('car') ?></div>
    <div><div class="stat-value"><?= (int) $availableVehicles ?></div><div class="stat-label">Available Vehicles</div></div>
  </a>
</div>
<div class="two-col">
  <section class="table-card">
    <div class="toolbar" style="padding:1rem 1rem 0;">
      <h2 style="color:var(--primary);font-size:1.1rem;">Recent Bookings</h2>
      <a class="section-link" href="<?= e(BASE_URL) ?>/admin/bookings.php">View all →</a>
    </div>
    <table class="data-table">
      <thead><tr><th>ID</th><th>Customer</th><th>Trip Type</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
        <?php foreach (sample_admin_bookings() as $row): ?>
          <tr>
            <td><a href="<?= e(BASE_URL) ?>/admin/booking.php?id=<?= e($row['id']) ?>"><?= e($row['id']) ?></a></td>
            <td><?= e($row['customer']) ?></td>
            <td><?= e($row['type']) ?></td>
            <td><?= ui_status($row['status']) ?></td>
            <td><?= e($row['date']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <aside class="panel" style="padding:1.15rem 1.25rem;">
    <h2>Upcoming Maintenance</h2>
    <ul class="mini-list">
      <?php foreach (sample_upcoming_maintenance() as $item): ?>
        <li>
          <span><strong><?= e($item['reg']) ?></strong><br><?= e($item['service']) ?></span>
          <?= ui_status($item['status']) ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <a class="section-link" href="<?= e(BASE_URL) ?>/admin/maintenance-due.php">View all →</a>
  </aside>
</div>
<?php ui_close(); ?>
