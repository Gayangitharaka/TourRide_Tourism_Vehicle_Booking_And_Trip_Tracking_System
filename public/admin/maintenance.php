<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/MaintenanceRecord.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$rows = (new MaintenanceRecord())->all();
$recordUrl = BASE_URL . '/admin/maintenance-form.php';
ui_open([
    'title' => 'Maintenance',
    'heading' => 'Maintenance Management',
    'active' => 'maintenance',
    'breadcrumb' => 'Transport Officer › Maintenance',
]);
require __DIR__ . '/../../src/views/maintenance_list.php';
ui_close();
