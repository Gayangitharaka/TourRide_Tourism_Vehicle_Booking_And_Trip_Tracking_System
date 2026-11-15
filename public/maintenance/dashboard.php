<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_MAINTENANCE_OFFICER);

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
    <div><div class="stat-value">18</div><div class="stat-label">Fleet Vehicles</div></div>
  </a>
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/maintenance/vehicles.php?status=Maintenance">
    <div class="stat-icon stat-icon-orange"><?= ui_icon('wrench') ?></div>
    <div><div class="stat-value">1</div><div class="stat-label">In Maintenance</div></div>
  </a>
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/maintenance/due.php">
    <div class="stat-icon stat-icon-red"><?= ui_icon('calendar') ?></div>
    <div><div class="stat-value">3</div><div class="stat-label">Due Soon</div></div>
  </a>
  <a class="stat-card stat-link" href="<?= e(BASE_URL) ?>/maintenance/records.php">
    <div class="stat-icon stat-icon-green"><?= ui_icon('list') ?></div>
    <div><div class="stat-value">5</div><div class="stat-label">Recent Records</div></div>
  </a>
</div>
<?php
$allUrl = BASE_URL . '/maintenance/records.php';
require __DIR__ . '/../../src/views/maintenance_due.php';
ui_close();
