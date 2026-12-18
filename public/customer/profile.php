<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/helpers/validation.php';
require_once __DIR__ . '/../../src/models/User.php';
ui_guard(ROLE_CUSTOMER);

$users = new User();
$userId = (int) getUserId();
$account = $users->findById($userId);
if ($account === null) {
    setFlash('Your account could not be found.', 'error');
    header('Location: ' . BASE_URL . '/customer/dashboard.php');
    exit();
}

$errors = [];
$old = [
    'full_name' => $account['full_name'],
    'email' => $account['email'],
    'phone' => $account['phone'] ?? '',
    'city' => $users->customerCity($userId),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('Invalid request. Please try again.', 'error');
        header('Location: ' . BASE_URL . '/customer/profile.php');
        exit();
    }
    $old = $_POST;
    $name = trim((string) ($old['full_name'] ?? ''));
    $email = strtolower(trim((string) ($old['email'] ?? '')));
    $phone = preg_replace('/[\s\-]/', '', trim((string) ($old['phone'] ?? ''))) ?? '';
    $city = trim((string) ($old['city'] ?? ''));
    if (!validateName($name)) {
        $errors['full_name'] = 'Name must be at least 3 letters.';
    }
    if (!validateEmail($email)) {
        $errors['email'] = 'Enter a valid email address.';
    } elseif ($users->emailTaken($email, $userId)) {
        $errors['email'] = 'This email address is already registered.';
    }
    if (!validatePhone($phone)) {
        $errors['phone'] = 'Enter a valid Sri Lanka phone number (+94XXXXXXXXX or 0XXXXXXXXX).';
    } elseif ($users->phoneTaken($phone, $userId)) {
        $errors['phone'] = 'This phone number is already registered.';
    }
    if (strlen($city) < 2 || strlen($city) > 80 || !preg_match("/^[a-zA-Z\s.'\-]+$/u", $city)) {
        $errors['city'] = 'Enter the city.';
    }
    if ($errors === []) {
        try {
            $users->updateProfile($userId, $name, $email, $phone);
            $users->saveCustomerCity($userId, $city);
            $_SESSION['full_name'] = $name;
            $_SESSION['email'] = $email;
            setFlash('Profile saved.', 'success');
            header('Location: ' . BASE_URL . '/customer/profile.php');
            exit();
        } catch (Throwable $e) {
            error_log('Customer profile save failed: ' . $e->getMessage());
            $errors['general'] = 'The profile could not be saved. Please try again.';
        }
    }
}

$field = static function (string $key) use ($old): string {
    return (string) ($old[$key] ?? '');
};

ui_open([
    'title' => 'Profile',
    'heading' => 'Profile',
    'active' => 'profile',
    'breadcrumb' => 'Customer',
]);
?>
<form class="form-card" method="post">
  <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['general']) ?></div>
  <?php endif; ?>
  <h2>Your account</h2>
  <div class="form-grid">
    <div class="form-group">
      <label class="form-label" for="full_name">Full Name</label>
      <input class="form-control<?= isset($errors['full_name']) ? ' is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= e($field('full_name')) ?>" required />
      <?php if (isset($errors['full_name'])): ?><div class="form-error"><?= e($errors['full_name']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="email">Email Address</label>
      <input class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" id="email" name="email" type="email" value="<?= e($field('email')) ?>" required />
      <?php if (isset($errors['email'])): ?><div class="form-error"><?= e($errors['email']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="phone">Phone Number</label>
      <input class="form-control<?= isset($errors['phone']) ? ' is-invalid' : '' ?>" id="phone" name="phone" value="<?= e($field('phone')) ?>" required />
      <?php if (isset($errors['phone'])): ?><div class="form-error"><?= e($errors['phone']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="city">City</label>
      <input class="form-control<?= isset($errors['city']) ? ' is-invalid' : '' ?>" id="city" name="city" value="<?= e($field('city')) ?>" required />
      <?php if (isset($errors['city'])): ?><div class="form-error"><?= e($errors['city']) ?></div><?php endif; ?>
    </div>
  </div>
  <div class="form-actions">
    <button class="btn btn-primary" type="submit">Save profile</button>
  </div>
</form>
<?php ui_close(); ?>
