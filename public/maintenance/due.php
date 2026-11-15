<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_MAINTENANCE_OFFICER);

$allUrl = BASE_URL . '/maintenance/records.php';
ui_open([
    'title' => 'Due Services',
    'heading' => 'Maintenance Due Vehicles',
    'active' => 'due',
    'breadcrumb' => 'Maintenance Officer',
]);
require __DIR__ . '/../../src/views/maintenance_due.php';
ui_close();
