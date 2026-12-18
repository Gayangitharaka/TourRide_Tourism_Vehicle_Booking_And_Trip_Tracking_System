<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Notification.php';
ui_guard(ROLE_DRIVER);

ui_open([
    'title' => 'Notifications',
    'heading' => 'Notifications',
    'active' => 'notifications',
    'breadcrumb' => 'Driver',
]);
ui_notices((new Notification())->forDriver((int) getUserId()));
ui_close();
