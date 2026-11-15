<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_MAINTENANCE_OFFICER);

ui_open([
    'title' => 'Profile',
    'heading' => 'Profile',
    'active' => 'profile',
    'breadcrumb' => 'Maintenance Officer',
]);
?>
<form class="form-card" method="get">
  <input type="hidden" name="saved" value="1" />
  <h2>Officer profile</h2>
  <div class="form-grid">
    <div class="form-group"><label class="form-label" for="name">Full Name</label><input class="form-control" id="name" name="name" value="<?= e(getUserName()) ?>" /></div>
    <div class="form-group"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" value="<?= e($_SESSION['email'] ?? '') ?>" /></div>
    <div class="form-group"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" value="0770001122" /></div>
    <div class="form-group"><label class="form-label" for="workshop">Workshop</label><input class="form-control" id="workshop" name="workshop" value="Colombo Fleet Workshop" /></div>
  </div>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Save profile</button></div>
</form>
<?php ui_close(); ?>
