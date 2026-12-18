<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Notification.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

ui_open([
    'title' => 'Notifications',
    'heading' => 'Notifications',
    'active' => 'notifications',
    'breadcrumb' => 'Transport Officer',
]);
ui_notices((new Notification())->forOfficer());
ui_close();
