<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Driver.php';
ui_guard(ROLE_DRIVER);

$drivers = new Driver();
$userId = (int) getUserId();
$driver = $drivers->findByUserId($userId);
if ($driver === null) {
    setFlash('Your driver profile could not be found.', 'error');
    header('Location: ' . BASE_URL . '/driver/dashboard.php');
    exit();
}

$errors = [];
$old = [
    'full_name' => $driver['full_name'],
    'phone' => $driver['phone'] ?? '',
    'license_number' => $driver['license_number'],
    'license_expiry_date' => $driver['license_expiry_date'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('Invalid request. Please try again.', 'error');
        header('Location: ' . BASE_URL . '/driver/profile.php');
        exit();
    }
    $old = $_POST;
    try {
        $errors = $drivers->saveOwn($userId, $old);
    } catch (Throwable $e) {
        error_log('Driver profile save failed: ' . $e->getMessage());
        $errors['general'] = 'The profile could not be saved. Please try again.';
    }
    if ($errors === []) {
        $_SESSION['full_name'] = trim((string) ($old['full_name'] ?? ''));
        setFlash('Profile saved.', 'success');
        header('Location: ' . BASE_URL . '/driver/profile.php');
        exit();
    }
}

$field = static function (string $key) use ($old): string {
    return (string) ($old[$key] ?? '');
};

ui_open([
    'title' => 'Profile',
    'heading' => 'Profile',
    'active' => 'profile',
    'breadcrumb' => 'Driver',
]);
?>
<form class="form-card" method="post">
  <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['general']) ?></div>
  <?php endif; ?>
  <h2>Driver profile</h2>
  <div class="form-grid">
    <div class="form-group">
      <label class="form-label" for="full_name">Full Name</label>
      <input class="form-control<?= isset($errors['full_name']) ? ' is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= e($field('full_name')) ?>" required />
      <?php if (isset($errors['full_name'])): ?><div class="form-error"><?= e($errors['full_name']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="phone">Phone Number</label>
      <input class="form-control<?= isset($errors['phone']) ? ' is-invalid' : '' ?>" id="phone" name="phone" value="<?= e($field('phone')) ?>" required />
      <?php if (isset($errors['phone'])): ?><div class="form-error"><?= e($errors['phone']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="license_number">Driving Licence No.</label>
      <input class="form-control<?= isset($errors['license_number']) ? ' is-invalid' : '' ?>" id="license_number" name="license_number" value="<?= e($field('license_number')) ?>" required />
      <?php if (isset($errors['license_number'])): ?><div class="form-error"><?= e($errors['license_number']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="license_expiry_date">Licence Expiry Date</label>
      <input class="form-control<?= isset($errors['license_expiry_date']) ? ' is-invalid' : '' ?>" id="license_expiry_date" name="license_expiry_date" type="date" value="<?= e($field('license_expiry_date')) ?>" required />
      <?php if (isset($errors['license_expiry_date'])): ?><div class="form-error"><?= e($errors['license_expiry_date']) ?></div><?php endif; ?>
    </div>
  </div>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Save profile</button></div>
</form>
<?php ui_close(); ?>
