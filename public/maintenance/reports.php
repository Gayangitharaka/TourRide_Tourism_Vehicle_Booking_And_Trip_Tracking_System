<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/MaintenanceRecord.php';
require_once __DIR__ . '/../../src/models/ServiceSchedule.php';
require_once __DIR__ . '/../../src/models/Vehicle.php';
ui_guard(ROLE_MAINTENANCE_OFFICER);

$from = (string) ($_GET['from'] ?? date('Y-m-01'));
$to = (string) ($_GET['to'] ?? date('Y-m-d'));
$validFrom = DateTime::createFromFormat('Y-m-d', $from);
$validTo = DateTime::createFromFormat('Y-m-d', $to);
if ($validFrom === false || $validFrom->format('Y-m-d') !== $from) {
    $from = date('Y-m-01');
}
if ($validTo === false || $validTo->format('Y-m-d') !== $to) {
    $to = date('Y-m-d');
}
if ($from > $to) {
    [$from, $to] = [$to, $from];
}

$records = new MaintenanceRecord();
$fleet = new Vehicle();
$rows = $records->all(null, $from, $to);
$overdue = 0;
$dueSoon = 0;
foreach ((new ServiceSchedule())->upcoming($fleet->all(), $records->latestByType()) as $row) {
    if ($row['attention']['code'] === 'OVERDUE') {
        $overdue++;
    } elseif ($row['attention']['code'] === 'DUE_SOON') {
        $dueSoon++;
    }
}
$byType = [];
foreach ($rows as $row) {
    $type = (string) $row['maintenance_type'];
    $byType[$type] = ($byType[$type] ?? 0) + 1;
}
arsort($byType);
$max = $byType === [] ? 1 : max($byType);

ui_open([
    'title' => 'Reports',
    'heading' => 'Maintenance Reports',
    'active' => 'reports',
    'breadcrumb' => 'Maintenance Officer',
]);
?>
<form class="filter-bar" method="get" style="grid-template-columns: 1fr 1fr auto;">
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
<div class="stat-grid">
  <div class="stat-card"><div class="stat-icon stat-icon-blue"><?= ui_icon('list') ?></div><div><div class="stat-value"><?= count($rows) ?></div><div class="stat-label">Records in Range</div></div></div>
  <div class="stat-card"><div class="stat-icon stat-icon-orange"><?= ui_icon('calendar') ?></div><div><div class="stat-value"><?= (int) $dueSoon ?></div><div class="stat-label">Due Soon</div></div></div>
  <div class="stat-card"><div class="stat-icon stat-icon-red"><?= ui_icon('wrench') ?></div><div><div class="stat-value"><?= (int) $overdue ?></div><div class="stat-label">Overdue</div></div></div>
  <div class="stat-card"><div class="stat-icon stat-icon-green"><?= ui_icon('car') ?></div><div><div class="stat-value"><?= (int) $fleet->countStatus('MAINTENANCE') ?></div><div class="stat-label">In Maintenance</div></div></div>
</div>
<div class="report-grid">
  <section class="panel" style="padding:1.25rem;">
    <h2>Services in this range</h2>
    <?php if ($byType === []): ?>
      <p class="page-lead">No services were recorded in this range.</p>
    <?php else: ?>
      <div class="bars">
        <?php foreach ($byType as $label => $count): ?>
          <div class="bar-row">
            <span><?= e($label) ?></span>
            <div class="bar-track"><span class="bar-fill" style="width:<?= (int) round(($count / $max) * 100) ?>%"></span></div>
            <strong><?= (int) $count ?></strong>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
  <section class="table-card">
    <table class="data-table">
      <thead><tr><th>Date</th><th>Vehicle</th><th>Service</th><th>Mileage</th></tr></thead>
      <tbody>
        <?php if ($rows === []): ?>
          <tr><td colspan="4" class="empty-state">No records in this range.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $row): ?>
          <tr>
            <td><?= e(date('d M Y', strtotime((string) $row['service_date']))) ?></td>
            <td><?= e($row['registration_number']) ?></td>
            <td><?= e($row['maintenance_type']) ?></td>
            <td><?= e(ui_km($row['mileage'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</div>
<?php ui_close(); ?>
