<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$allUrl = BASE_URL . '/admin/maintenance.php';
ui_open([
    'title' => 'Maintenance Due',
    'heading' => 'Maintenance Due Vehicles',
    'active' => 'maintenance',
    'breadcrumb' => 'Transport Officer › Maintenance',
]);
require __DIR__ . '/../../src/views/maintenance_due.php';
ui_close();
