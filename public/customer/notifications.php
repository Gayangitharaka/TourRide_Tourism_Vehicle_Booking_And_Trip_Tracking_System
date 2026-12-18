<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Notification.php';
ui_guard(ROLE_CUSTOMER);

ui_open([
    'title' => 'Notifications',
    'heading' => 'Notifications',
    'active' => 'notifications',
    'breadcrumb' => 'Customer',
]);
ui_notices((new Notification())->forCustomer((int) getUserId()));
ui_close();
