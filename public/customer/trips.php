<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Booking.php';
ui_guard(ROLE_CUSTOMER);

$tab = (string) ($_GET['tab'] ?? 'upcoming');
$tabs = [
    'upcoming' => 'Upcoming',
    'in-progress' => 'In Progress',
    'completed' => 'Completed',
];
if (!isset($tabs[$tab])) {
    $tab = 'upcoming';
}
$rows = (new Booking())->tripsForCustomer((int) getUserId(), $tab);

ui_open([
    'title' => 'My Trips',
    'heading' => 'My Trips',
    'active' => 'trips',
    'breadcrumb' => 'Customer › Trips',
]);
?>
<nav class="tabs" aria-label="Trip status">
  <?php foreach ($tabs as $key => $label): ?>
    <a class="<?= $tab === $key ? 'is-active' : '' ?>" href="?tab=<?= e($key) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
<div class="table-card">
  <table class="data-table">
    <thead><tr><th>ID</th><th>Date &amp; Time</th><th>Pickup → Destination</th><th>Vehicle</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr><td colspan="6">No trips in this tab.</td></tr><?php endif; ?>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><?= e(Booking::reference((int) $row['booking_id'])) ?></td>
          <td><?= e(date('d M Y', strtotime((string) $row['booking_date']))) ?><br><?= e(date('h:i A', strtotime((string) $row['booking_time']))) ?></td>
          <td><?= e($row['pickup_location'] . ' → ' . $row['destination']) ?></td>
          <td><?= e($row['registration_number']) ?></td>
          <td><?= ui_status(Booking::tripLabel((string) $row['trip_status'])) ?></td>
          <td>
            <a href="<?= e(BASE_URL) ?>/customer/booking.php?id=<?= (int) $row['booking_id'] ?>">View</a>
            <?php if ($row['trip_status'] === 'IN_PROGRESS'): ?>
              · <a href="<?= e(BASE_URL) ?>/customer/tracking.php?id=<?= (int) $row['booking_id'] ?>">Track</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php ui_close(); ?>
