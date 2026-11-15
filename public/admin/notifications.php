<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

ui_open([
    'title' => 'Notifications',
    'heading' => 'Notifications',
    'active' => 'notifications',
    'breadcrumb' => 'Transport Officer',
]);
?>
<ul class="notice-list">
  <li><a href="<?= e(BASE_URL) ?>/admin/bookings.php?status=Pending"><strong>8 bookings are pending</strong><span>John Silva’s airport transfer still needs a driver.</span><br><small>Today</small></a></li>
  <li><a href="<?= e(BASE_URL) ?>/admin/trips.php"><strong>4 trips are active</strong><span>David Smith is in progress on the airport run.</span><br><small>Today</small></a></li>
  <li><a href="<?= e(BASE_URL) ?>/admin/maintenance-due.php"><strong>CAB-1234 oil service is due soon</strong><span>WP-5678 inspection and CAR-9012 brake check are also due.</span><br><small>This week</small></a></li>
  <li><a href="<?= e(BASE_URL) ?>/admin/drivers.php"><strong>Nimal Silva’s licence expires 15 Aug 2026</strong><span>Review the driver record before the next assignment.</span><br><small>Reminder</small></a></li>
</ul>
<?php ui_close(); ?>
