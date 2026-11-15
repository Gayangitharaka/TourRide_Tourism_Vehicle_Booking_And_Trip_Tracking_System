<?php
/** Reports screen. $self is the current page URL. */
$tab = $_GET['tab'] ?? 'bookings';
$tabs = ['bookings' => 'Bookings', 'trips' => 'Trips', 'vehicles' => 'Vehicles', 'drivers' => 'Drivers', 'maintenance' => 'Maintenance'];
$from = $_GET['from'] ?? '2025-10-01';
$to = $_GET['to'] ?? '2025-10-31';
$cards = [
    'bookings' => [['Total Bookings', '45'], ['Completed', '32'], ['Cancelled', '5'], ['Pending', '8']],
    'trips' => [['Trips', '38'], ['In Progress', '4'], ['Completed', '32'], ['On time', '71%']],
    'vehicles' => [['Fleet', '18'], ['Available', '14'], ['In Service', '3'], ['Maintenance', '1']],
    'drivers' => [['Drivers', '16'], ['Available', '11'], ['On Trip', '4'], ['Licence due', '1']],
    'maintenance' => [['Records', '22'], ['OK', '14'], ['Due Soon', '5'], ['Overdue', '3']],
];
$bars = [
    ['Car', 18, 100],
    ['Van', 12, 67],
    ['SUV', 8, 44],
    ['Bus', 4, 22],
    ['Minibus', 3, 17],
];
?>
<form class="filter-bar" method="get" style="grid-template-columns: 1fr 1fr auto;">
  <input type="hidden" name="tab" value="<?= e($tab) ?>" />
  <div class="form-group">
    <label class="form-label" for="from">From</label>
    <input class="form-control" id="from" type="date" name="from" value="<?= e($from) ?>" />
  </div>
  <div class="form-group">
    <label class="form-label" for="to">To</label>
    <input class="form-control" id="to" type="date" name="to" value="<?= e($to) ?>" />
  </div>
  <button class="btn btn-primary" type="submit">Apply</button>
</form>
<nav class="tabs" aria-label="Report">
  <?php foreach ($tabs as $key => $label): ?>
    <a class="<?= $tab === $key ? 'is-active' : '' ?>" href="<?= e($self) ?>?tab=<?= e($key) ?>&from=<?= e($from) ?>&to=<?= e($to) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
<div class="stat-grid">
  <?php foreach ($cards[$tab] ?? $cards['bookings'] as $card): ?>
    <div class="stat-card">
      <div class="stat-icon stat-icon-orange"><?= ui_icon('chart') ?></div>
      <div><div class="stat-value"><?= e($card[1]) ?></div><div class="stat-label"><?= e($card[0]) ?></div></div>
    </div>
  <?php endforeach; ?>
</div>
<div class="report-grid">
  <section class="panel" style="padding:1.25rem;">
    <h2>Bookings by Vehicle Type</h2>
    <div class="bars">
      <?php foreach ($bars as [$label, $count, $width]): ?>
        <div class="bar-row">
          <span><?= e($label) ?></span>
          <div class="bar-track"><span class="bar-fill" style="width:<?= (int) $width ?>%"></span></div>
          <strong><?= (int) $count ?></strong>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="panel" style="padding:1.25rem;text-align:center;">
    <h2>Trip Status</h2>
    <div class="ring"><span>71%</span></div>
    <p class="page-lead" style="margin-top:0.8rem;">Completed trips in the selected range.</p>
  </section>
</div>
