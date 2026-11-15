<?php
/** Driver My Trips screen from the Figma frame. */
$tab = $_GET['tab'] ?? 'all';
$trips = sample_driver_trips();
if ($tab !== 'all') {
    $trips = array_values(array_filter($trips, fn(array $trip): bool => $trip['tab'] === $tab));
}
$current = null;
foreach (sample_driver_trips() as $trip) {
    if ($trip['status'] === 'In Progress') {
        $current = $trip;
        break;
    }
}
$tabs = [
    'all' => 'All',
    'upcoming' => 'Upcoming',
    'in-progress' => 'In Progress',
    'completed' => 'Completed',
];
?>
<p class="page-lead">Trip overview · Current and upcoming trips</p>
<nav class="tabs" aria-label="Trip status">
  <?php foreach ($tabs as $key => $label): ?>
    <a class="<?= $tab === $key ? 'is-active' : '' ?>" href="?tab=<?= e($key) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
<div class="trip-layout">
  <div class="table-card">
    <table class="data-table">
      <thead>
        <tr><th>#</th><th>Date &amp; Time</th><th>Pickup → Destination</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (!$trips): ?>
          <tr><td colspan="5">No trips in this tab.</td></tr>
        <?php endif; ?>
        <?php foreach ($trips as $trip): ?>
          <tr>
            <td><?= e($trip['id']) ?></td>
            <td><?= e($trip['date']) ?><br><?= e($trip['time']) ?></td>
            <td><?= e($trip['route']) ?></td>
            <td><?= ui_status($trip['status']) ?></td>
            <td><a href="<?= e(BASE_URL) ?>/driver/location.php?trip=<?= e($trip['id']) ?>">View</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($current): ?>
    <aside class="trip-panel">
      <p class="trip-kicker">Current Trip</p>
      <h2><?= e($current['id']) ?> <?= ui_status($current['status']) ?></h2>
      <div class="detail-row"><span>Vehicle</span><strong><?= e($current['vehicle']) ?></strong></div>
      <div class="detail-row"><span>Customer</span><strong><?= e($current['customer']) ?></strong></div>
      <div class="detail-row"><span>Book Time</span><strong><?= e($current['date']) ?>, <?= e($current['time']) ?></strong></div>
      <div class="detail-row"><span>Start Time</span><strong><?= e($current['start']) ?></strong></div>
      <div class="detail-row"><span>Route</span><strong><?= e($current['route_line']) ?></strong></div>
      <div class="detail-row"><span>Current Location</span><strong><?= e($current['location']) ?></strong></div>
      <a class="btn btn-primary btn-full" style="margin-top:1rem;" href="<?= e(BASE_URL) ?>/driver/location.php?trip=<?= e($current['id']) ?>">Update Location</a>
    </aside>
  <?php endif; ?>
</div>
