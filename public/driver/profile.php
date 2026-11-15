<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_DRIVER);

ui_open([
    'title' => 'Profile',
    'heading' => 'Profile',
    'active' => 'profile',
    'breadcrumb' => 'Driver',
]);
?>
<form class="form-card" method="get">
  <input type="hidden" name="saved" value="1" />
  <h2>Driver profile</h2>
  <div class="form-grid">
    <div class="form-group"><label class="form-label" for="name">Full Name</label><input class="form-control" id="name" name="name" value="<?= e(getUserName()) ?>" /></div>
    <div class="form-group"><label class="form-label" for="phone">Phone Number</label><input class="form-control" id="phone" name="phone" value="0771234567" /></div>
    <div class="form-group"><label class="form-label" for="licence">Driving Licence No.</label><input class="form-control" id="licence" name="licence" value="B1234567" /></div>
    <div class="form-group"><label class="form-label" for="expiry">Licence Expiry Date</label><input class="form-control" id="expiry" name="expiry" value="2027-06-12" type="date" /></div>
  </div>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Save profile</button></div>
</form>
<?php ui_close(); ?>
