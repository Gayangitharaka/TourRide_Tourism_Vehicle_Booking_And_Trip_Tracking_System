<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_DRIVER);

ui_open([
    'title' => 'Dashboard',
    'heading' => 'Dashboard',
    'active' => 'dashboard',
    'breadcrumb' => 'Driver',
]);
require __DIR__ . '/../../src/views/driver_trips.php';
ui_close();
