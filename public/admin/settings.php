<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

ui_open([
    'title' => 'Settings',
    'heading' => 'Settings',
    'active' => 'settings',
    'breadcrumb' => 'Transport Officer',
]);
?>
<form class="form-card" method="get">
  <input type="hidden" name="saved" value="1" />
  <h2>Officer preferences</h2>
  <ul class="check-list">
    <li><span>Alert me when a booking stays pending</span><input type="checkbox" name="pending" checked /></li>
    <li><span>Alert me when a service is due soon</span><input type="checkbox" name="service" checked /></li>
    <li><span>Daily trip summary</span><input type="checkbox" name="summary" /></li>
  </ul>
  <div class="form-grid" style="margin-top:1rem;">
    <div class="form-group"><label class="form-label" for="name">Display name</label><input class="form-control" id="name" name="name" value="<?= e(getUserName()) ?>" /></div>
    <div class="form-group"><label class="form-label" for="desk">Desk phone</label><input class="form-control" id="desk" name="desk" value="0112345678" /></div>
  </div>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Save settings</button></div>
</form>
<?php ui_close(); ?>
