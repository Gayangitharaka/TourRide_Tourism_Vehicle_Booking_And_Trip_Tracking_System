<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/MaintenanceRecord.php';
require_once __DIR__ . '/../../src/models/ServiceSchedule.php';
require_once __DIR__ . '/../../src/models/Vehicle.php';
ui_guard(ROLE_MAINTENANCE_OFFICER);

$fleet = new Vehicle();
$records = new MaintenanceRecord();
$vehicles = $fleet->all();
$allRows = (new ServiceSchedule())->upcoming($vehicles, $records->latestByType());
$actionRows = array_values(array_filter($allRows, [ServiceSchedule::class, 'needsAction']));
$needsService = count($actionRows);

ui_open([
    'title' => 'Dashboard',
    'heading' => 'Maintenance Dashboard',
    'active' => 'dashboard',
    'breadcrumb' => 'Maintenance Officer',
]);
?>
<div class="stat-grid">
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/maintenance/vehicles.php">
    <div class="stat-icon stat-icon-blue"><?= ui_icon('car') ?></div>
    <div><div class="stat-value"><?= count($vehicles) ?></div><div class="stat-label">Fleet Vehicles</div></div>
  </a>
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/maintenance/vehicles.php?status=Maintenance">
    <div class="stat-icon stat-icon-orange"><?= ui_icon('wrench') ?></div>
    <div><div class="stat-value"><?= (int) $fleet->countStatus('MAINTENANCE') ?></div><div class="stat-label">In Maintenance</div></div>
  </a>
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/maintenance/due.php">
    <div class="stat-icon stat-icon-red"><?= ui_icon('calendar') ?></div>
    <div><div class="stat-value"><?= (int) $needsService ?></div><div class="stat-label">Services Due</div></div>
  </a>
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/maintenance/records.php">
    <div class="stat-icon stat-icon-green"><?= ui_icon('list') ?></div>
    <div><div class="stat-value"><?= (int) $records->countAll() ?></div><div class="stat-label">Service Records</div></div>
  </a>
</div>
<?php
$rows = array_slice($actionRows, 0, 8);
$showFilters = false;
$allLabel = 'View all upcoming';
$allUrl = BASE_URL . '/maintenance/due.php';
$recordUrl = BASE_URL . '/maintenance/record-form.php';
require __DIR__ . '/../../src/views/maintenance_due.php';
ui_close();
