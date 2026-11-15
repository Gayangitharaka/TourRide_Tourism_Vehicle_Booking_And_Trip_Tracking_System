<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$self = BASE_URL . '/admin/reports.php';
ui_open([
    'title' => 'Reports',
    'heading' => 'Reports',
    'active' => 'reports',
    'breadcrumb' => 'Transport Officer › Reports',
]);
require __DIR__ . '/../../src/views/reports.php';
ui_close();
