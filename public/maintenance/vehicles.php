<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/MaintenanceRecord.php';
require_once __DIR__ . '/../../src/models/ServiceSchedule.php';
require_once __DIR__ . '/../../src/models/Vehicle.php';
require_once __DIR__ . '/../../src/helpers/uploads.php';
ui_guard(ROLE_MAINTENANCE_OFFICER);

$status = (string) ($_GET['status'] ?? 'All');
$vehicles = (new Vehicle())->all($status);
$recordsModel = new MaintenanceRecord();
$latest = $recordsModel->latestByVehicle();
$nextByVehicle = [];
foreach ((new ServiceSchedule())->upcoming((new Vehicle())->all(), $recordsModel->latestByType()) as $item) {
    $nextByVehicle[(int) $item['vehicle']['vehicle_id']] ??= $item;
}

ui_open([
    'title' => 'Vehicles',
    'heading' => 'Vehicles',
    'active' => 'vehicles',
    'breadcrumb' => 'Maintenance Officer › Vehicles',
]);
?>
<nav class="tabs">
  <?php foreach (['All', 'Available', 'In Service', 'Maintenance'] as $filter): ?>
    <a class="<?= $status === $filter ? 'is-active' : '' ?>" href="?status=<?= e($filter) ?>"><?= e($filter) ?></a>
  <?php endforeach; ?>
</nav>
<div class="table-card">
  <table class="data-table">
    <thead><tr><th></th><th>Reg. No.</th><th>Vehicle</th><th>Type</th><th>Mileage</th><th>Last Service</th><th>Next Service</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php if ($vehicles === []): ?>
        <tr><td colspan="9" class="empty-state">No vehicles in this list.</td></tr>
      <?php endif; ?>
      <?php foreach ($vehicles as $vehicle): ?>
        <?php
        $record = $latest[(int) $vehicle['vehicle_id']] ?? null;
        $attention = $record ? MaintenanceRecord::attention($vehicle, $record) : null;
        ?>
        <tr>
          <td>
            <?php if (!empty($vehicle['vehicle_image_path'])): ?>
              <img class="record-thumb" src="<?= e(upload_url($vehicle['vehicle_image_path'])) ?>" alt="" />
            <?php else: ?>
              <span class="thumb-fallback"></span>
            <?php endif; ?>
          </td>
          <td><?= e($vehicle['registration_number']) ?></td>
          <td><?= e(MaintenanceRecord::modelLabel($vehicle)) ?></td>
          <td><?= e($vehicle['vehicle_type']) ?></td>
          <td><?= e(ui_km($vehicle['current_odometer'])) ?></td>
          <td><?= $record ? e(date('d M Y', strtotime((string) $record['service_date']))) : '—' ?></td>
          <td><?php if (isset($nextByVehicle[(int) $vehicle['vehicle_id']])): ?><?= e($nextByVehicle[(int) $vehicle['vehicle_id']]['schedule']['service_name']) ?> · <?= e(ui_km($nextByVehicle[(int) $vehicle['vehicle_id']]['due_km'])) ?><?php else: ?>—<?php endif; ?></td>
          <td><?= ui_status(Vehicle::label($vehicle['status'])) ?><?php if ($attention && in_array($attention['code'], ['DUE_SOON', 'OVERDUE'], true)): ?> <?= ui_status($attention['label']) ?><?php endif; ?></td>
          <td class="row-actions">
            <a href="<?= e(BASE_URL) ?>/maintenance/records.php?vehicle=<?= (int) $vehicle['vehicle_id'] ?>">History</a>
            <a href="<?= e(BASE_URL) ?>/maintenance/record-form.php?vehicle=<?= (int) $vehicle['vehicle_id'] ?>">Record service</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php ui_close(); ?>
