<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_CUSTOMER);

$tab = $_GET['tab'] ?? 'upcoming';
$allowed = [
    'upcoming' => ['Pending', 'Confirmed'],
    'in-progress' => ['In Progress'],
    'completed' => ['Completed', 'Cancelled'],
];
if (!isset($allowed[$tab])) {
    $tab = 'upcoming';
}
$rows = array_values(array_filter(
    sample_customer_bookings(),
    fn(array $row): bool => in_array($row['status'], $allowed[$tab], true)
));

ui_open([
    'title' => 'My Trips',
    'heading' => 'My Trips',
    'active' => 'trips',
    'breadcrumb' => 'Customer › Trips',
]);
?>
<p class="page-lead">Trip overview · Current and upcoming trips</p>
<nav class="tabs">
  <?php foreach (['upcoming' => 'Upcoming', 'in-progress' => 'In Progress', 'completed' => 'Completed'] as $key => $label): ?>
    <a class="<?= $tab === $key ? 'is-active' : '' ?>" href="?tab=<?= e($key) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
<div class="table-card">
  <table class="data-table">
    <thead><tr><th>#</th><th>Date &amp; Time</th><th>Pickup → Destination</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr><td colspan="5">No trips in this tab.</td></tr><?php endif; ?>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><?= e($row['id']) ?></td>
          <td><?= e($row['date']) ?><br><?= e($row['time']) ?></td>
          <td><?= e($row['route']) ?></td>
          <td><?= ui_status($row['status']) ?></td>
          <td><a href="<?= e(BASE_URL) ?>/customer/booking.php?id=<?= e($row['id']) ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php ui_close(); ?>
