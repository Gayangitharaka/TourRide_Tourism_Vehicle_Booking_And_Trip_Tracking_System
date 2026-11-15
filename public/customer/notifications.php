<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_CUSTOMER);

ui_open([
    'title' => 'Notifications',
    'heading' => 'Notifications',
    'active' => 'notifications',
    'breadcrumb' => 'Customer',
]);
?>
<ul class="notice-list">
  <li><a href="<?= e(BASE_URL) ?>/customer/tracking.php?ref=BK003"><strong>BK003 is on the way</strong><span>Kamal Perera is heading to Galle. ETA 10:45 AM.</span><br><small>Today · 10:12 AM</small></a></li>
  <li><a href="<?= e(BASE_URL) ?>/customer/booking.php?id=BK002"><strong>BK002 is waiting for confirmation</strong><span>Day tour from Kandy to Ella is pending.</span><br><small>15 Oct 2026</small></a></li>
  <li><a href="<?= e(BASE_URL) ?>/customer/booking.php?id=BK001"><strong>BK001 completed</strong><span>Airport transfer to Kandy is finished.</span><br><small>12 Oct 2026</small></a></li>
  <li><a href="<?= e(BASE_URL) ?>/customer/vehicles.php"><strong>Vehicles are open for 20 Oct</strong><span>Sedan, SUV, and van seats are available.</span><br><small>Yesterday</small></a></li>
</ul>
<?php ui_close(); ?>
