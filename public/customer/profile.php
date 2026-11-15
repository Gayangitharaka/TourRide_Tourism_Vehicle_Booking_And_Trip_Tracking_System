<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_CUSTOMER);

ui_open([
    'title' => 'Profile',
    'heading' => 'Profile',
    'active' => 'profile',
    'breadcrumb' => 'Customer',
]);
?>
<form class="form-card" method="get">
  <input type="hidden" name="saved" value="1" />
  <h2>Your account</h2>
  <div class="form-grid">
    <div class="form-group">
      <label class="form-label" for="name">Full Name</label>
      <input class="form-control" id="name" name="name" value="<?= e(getUserName()) ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="email">Email Address</label>
      <input class="form-control" id="email" name="email" value="<?= e($_SESSION['email'] ?? '') ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="phone">Phone Number</label>
      <input class="form-control" id="phone" name="phone" value="0771234567" />
    </div>
    <div class="form-group">
      <label class="form-label" for="city">City</label>
      <input class="form-control" id="city" name="city" value="Colombo" />
    </div>
  </div>
  <div class="form-actions">
    <button class="btn btn-primary" type="submit">Save profile</button>
  </div>
</form>
<?php ui_close(); ?>
