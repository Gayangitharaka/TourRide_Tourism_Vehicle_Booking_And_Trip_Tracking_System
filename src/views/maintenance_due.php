<?php
/** Upcoming services from vehicle mileage. $rows come from ServiceSchedule::upcoming(). */
$showFilters = $showFilters ?? false;
$activeFilter = $activeFilter ?? 'all';
$filterCounts = $filterCounts ?? [];
$allLabel = $allLabel ?? 'View all records';
$activeVehicle = 0;
$activeType = '';
$vehicleOptions = [];
$typeOptions = [];
if ($showFilters) {
    $activeFilter = (string) ($_GET['show'] ?? 'all');
    if (!in_array($activeFilter, ['all', 'due', 'upcoming'], true)) {
        $activeFilter = 'all';
    }
    $presentTypes = [];
    foreach ($rows as $row) {
        $presentTypes[(string) $row['vehicle']['vehicle_type']] = true;
    }
    $typeOptions = array_values(array_filter(
        Vehicle::TYPES,
        static fn (string $type): bool => isset($presentTypes[$type])
    ));
    $requestedType = (string) ($_GET['type'] ?? '');
    if (in_array($requestedType, $typeOptions, true)) {
        $activeType = $requestedType;
        $rows = array_values(array_filter(
            $rows,
            static fn (array $row): bool => (string) $row['vehicle']['vehicle_type'] === $activeType
        ));
    }
    foreach ($rows as $row) {
        $vehicleOptions[(int) $row['vehicle']['vehicle_id']] = $row['vehicle'];
    }
    uasort($vehicleOptions, static function (array $a, array $b): int {
        return strcmp(MaintenanceRecord::vehicleName($a), MaintenanceRecord::vehicleName($b));
    });
    $requestedVehicle = (int) ($_GET['vehicle'] ?? 0);
    if (isset($vehicleOptions[$requestedVehicle])) {
        $activeVehicle = $requestedVehicle;
        $rows = array_values(array_filter(
            $rows,
            static fn (array $row): bool => (int) $row['vehicle']['vehicle_id'] === $activeVehicle
        ));
    }
    $filterCounts = ['all' => count($rows), 'due' => 0, 'upcoming' => 0];
    foreach ($rows as $row) {
        $filterCounts[ServiceSchedule::needsAction($row) ? 'due' : 'upcoming']++;
    }
    if ($activeFilter === 'due') {
        $rows = array_values(array_filter($rows, [ServiceSchedule::class, 'needsAction']));
    } elseif ($activeFilter === 'upcoming') {
        $rows = array_values(array_filter($rows, static fn (array $row): bool => !ServiceSchedule::needsAction($row)));
    }
}
?>
<div class="toolbar">
  <?php if (!empty($lead)): ?><p class="page-lead"><?= e($lead) ?></p><?php endif; ?>
  <a class="section-link" href="<?= e($allUrl) ?>"><?= e($allLabel) ?></a>
</div>
<?php if ($showFilters): ?>
  <div class="list-filters">
    <nav class="tabs">
      <?php foreach (['all' => 'All', 'due' => 'Due', 'upcoming' => 'Upcoming'] as $key => $label): ?>
        <?php
        $tabQuery = ['show' => $key];
        if ($activeType !== '') {
            $tabQuery['type'] = $activeType;
        }
        if ($activeVehicle > 0) {
            $tabQuery['vehicle'] = $activeVehicle;
        }
        ?>
        <a class="<?= $activeFilter === $key ? 'is-active' : '' ?>" href="?<?= e(http_build_query($tabQuery)) ?>"><?= e($label) ?> (<?= (int) ($filterCounts[$key] ?? 0) ?>)</a>
      <?php endforeach; ?>
    </nav>
    <form class="vehicle-filter" method="get">
      <input type="hidden" name="show" value="<?= e($activeFilter) ?>" />
      <label for="type-filter">Type</label>
      <select class="filter-type" id="type-filter" name="type" onchange="this.form.submit()">
        <option value="">All types</option>
        <?php foreach ($typeOptions as $type): ?>
          <option value="<?= e($type) ?>" <?= $activeType === $type ? 'selected' : '' ?>><?= e($type) ?></option>
        <?php endforeach; ?>
      </select>
      <label for="vehicle-filter">Vehicle</label>
      <select id="vehicle-filter" name="vehicle" onchange="this.form.submit()">
        <option value="0">All vehicles</option>
        <?php foreach ($vehicleOptions as $vehicle): ?>
          <option value="<?= (int) $vehicle['vehicle_id'] ?>" <?= $activeVehicle === (int) $vehicle['vehicle_id'] ? 'selected' : '' ?>><?= e(MaintenanceRecord::vehicleName($vehicle)) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
<?php endif; ?>
<div class="table-card">
  <table class="data-table">
    <thead>
      <tr><th>Vehicle</th><th>Service</th><th>Current Mileage</th><th>Due at</th><th>Remaining</th><th>Status</th><th></th></tr>
    </thead>
    <tbody>
      <?php if ($rows === []): ?>
        <tr><td colspan="7" class="empty-state">No services in this list.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $row): ?>
        <?php
        $vehicle = $row['vehicle'];
        $schedule = $row['schedule'];
        $record = is_array($row['record']) ? $row['record'] : null;
        $sameReading = $record !== null
            && round((float) $record['mileage'], 1) === round((float) $vehicle['current_odometer'], 1);
        $inShop = (string) $vehicle['status'] === 'MAINTENANCE' && $sameReading;
        if ($inShop) {
            $serviceHref = $recordUrl . '?' . http_build_query([
                'id' => (int) $record['maintenance_id'],
                'back' => 'due',
            ]);
            $serviceLabel = 'Edit';
        } else {
            $serviceHref = $recordUrl . '?' . http_build_query([
                'vehicle' => (int) $vehicle['vehicle_id'],
                'service' => (string) $schedule['service_name'],
                'back' => 'due',
            ]);
            $serviceLabel = 'Record service';
        }
        ?>
        <tr>
          <td>
            <?= e(MaintenanceRecord::vehicleName($vehicle)) ?>
            <?php if ((string) $vehicle['status'] === 'MAINTENANCE'): ?> <?= ui_status('In Maintenance') ?><?php endif; ?>
          </td>
          <td title="<?= e((string) $schedule['details']) ?>"><?= e($schedule['service_name']) ?></td>
          <td><?= e(ui_km($vehicle['current_odometer'])) ?></td>
          <td><?= e(ui_km($row['due_km'])) ?></td>
          <td><?= e(ui_km($row['remaining'])) ?></td>
          <td><?= ui_status($row['attention']['label']) ?></td>
          <td><a href="<?= e($serviceHref) ?>"><?= e($serviceLabel) ?></a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
