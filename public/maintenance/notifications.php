<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Notification.php';
ui_guard(ROLE_MAINTENANCE_OFFICER);

ui_open([
    'title' => 'Notifications',
    'heading' => 'Notifications',
    'active' => 'notifications',
    'breadcrumb' => 'Maintenance Officer',
]);
ui_notices((new Notification())->forMaintenance());
ui_close();
