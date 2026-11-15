<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_MAINTENANCE_OFFICER);

$recordUrl = BASE_URL . '/maintenance/record-form.php';
ui_open([
    'title' => 'Maintenance Records',
    'heading' => 'Maintenance Management',
    'active' => 'records',
    'breadcrumb' => 'Maintenance Officer',
]);
require __DIR__ . '/../../src/views/maintenance_list.php';
ui_close();
