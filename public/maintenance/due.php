<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/MaintenanceRecord.php';
require_once __DIR__ . '/../../src/models/ServiceSchedule.php';
require_once __DIR__ . '/../../src/models/Vehicle.php';
ui_guard(ROLE_MAINTENANCE_OFFICER);

$records = new MaintenanceRecord();
$schedule = new ServiceSchedule();
$rows = $schedule->upcoming((new Vehicle())->all(), $records->latestByType());
$showFilters = true;
$allUrl = BASE_URL . '/maintenance/records.php';
$recordUrl = BASE_URL . '/maintenance/record-form.php';

ui_open([
    'title' => 'Upcoming Services',
    'heading' => 'Upcoming Services',
    'active' => 'due',
    'breadcrumb' => 'Maintenance Officer',
]);
require __DIR__ . '/../../src/views/maintenance_due.php';
ui_close();
