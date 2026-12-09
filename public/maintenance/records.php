<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/MaintenanceRecord.php';
require_once __DIR__ . '/../../src/models/Vehicle.php';
ui_guard(ROLE_MAINTENANCE_OFFICER);

$records = new MaintenanceRecord();
$vehicleId = (int) ($_GET['vehicle'] ?? 0);
$vehicle = $vehicleId > 0 ? (new Vehicle())->find($vehicleId) : null;
$rows = $records->all($vehicle ? $vehicleId : null);
$lead = $vehicle ? 'Service history for ' . MaintenanceRecord::vehicleName($vehicle) . '.' : '';
$recordUrl = BASE_URL . '/maintenance/record-form.php';

ui_open([
    'title' => 'Maintenance Records',
    'heading' => 'Maintenance Management',
    'active' => 'records',
    'breadcrumb' => 'Maintenance Officer',
]);
require __DIR__ . '/../../src/views/maintenance_list.php';
ui_close();
