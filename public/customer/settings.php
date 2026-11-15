<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_CUSTOMER);

ui_open([
    'title' => 'Settings',
    'heading' => 'Settings',
    'active' => 'settings',
    'breadcrumb' => 'Customer',
]);
?>
<form class="form-card" method="get">
  <input type="hidden" name="saved" value="1" />
  <h2>Preferences</h2>
  <ul class="check-list">
    <li><span>Email alerts for booking updates</span><input type="checkbox" name="email_alerts" checked /></li>
    <li><span>SMS when the driver starts the trip</span><input type="checkbox" name="sms_alerts" checked /></li>
    <li><span>Reminders the day before travel</span><input type="checkbox" name="reminders" /></li>
  </ul>
  <h2 style="margin-top:1.4rem;">Password</h2>
  <div class="form-grid">
    <div class="form-group">
      <label class="form-label" for="current">Current password</label>
      <input class="form-control" id="current" type="password" name="current" />
    </div>
    <div class="form-group">
      <label class="form-label" for="next">New password</label>
      <input class="form-control" id="next" type="password" name="next" />
    </div>
  </div>
  <div class="form-actions">
    <button class="btn btn-primary" type="submit">Save settings</button>
  </div>
</form>
<?php ui_close(); ?>
