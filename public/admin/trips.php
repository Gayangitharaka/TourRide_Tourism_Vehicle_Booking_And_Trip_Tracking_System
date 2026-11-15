<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

ui_open([
    'title' => 'Trips',
    'heading' => 'Trips',
    'active' => 'trips',
    'breadcrumb' => 'Transport Officer › Trips',
]);
?>
<p class="page-lead">Today's trips and the ones already on the road.</p>
<div class="table-card">
  <table class="data-table">
    <thead><tr><th>ID</th><th>Customer</th><th>Route</th><th>Driver</th><th>Vehicle</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php
      $trips = [
          ['BK004', 'David Smith', 'Kandy → Airport', 'Sampath Wijesinghe', 'Toyota Corolla', 'In Progress'],
          ['BK002', 'Nimal Perera', 'Kandy → Ella', 'Kasun Perera', 'Toyota Hiace', 'Confirmed'],
          ['BK003', 'Sarah Brown', 'Colombo → Galle', 'Nimal Silva', 'Hyundai Staria', 'Confirmed'],
          ['BK001', 'John Silva', 'Airport → Kandy', 'Unassigned', 'Toyota Corolla', 'Pending'],
      ];
      foreach ($trips as [$id, $customer, $route, $driver, $vehicle, $status]): ?>
        <tr>
          <td><?= e($id) ?></td>
          <td><?= e($customer) ?></td>
          <td><?= e($route) ?></td>
          <td><?= e($driver) ?></td>
          <td><?= e($vehicle) ?></td>
          <td><?= ui_status($status) ?></td>
          <td><a href="<?= e(BASE_URL) ?>/admin/booking.php?id=<?= e($id) ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php ui_close(); ?>
