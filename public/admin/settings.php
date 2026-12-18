<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/helpers/validation.php';
require_once __DIR__ . '/../../src/models/Preference.php';
require_once __DIR__ . '/../../src/models/User.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$users = new User();
$preferences = new Preference();
$userId = (int) getUserId();
$account = $users->findById($userId);
if ($account === null) {
    setFlash('Your account could not be found.', 'error');
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit();
}

$stored = $preferences->forUser($userId);
$errors = [];
$old = [
    'full_name' => $account['full_name'],
    'phone' => $account['phone'] ?? '',
];
$flags = [
    'pending' => (int) $stored['pending_alerts'] === 1,
    'service' => (int) $stored['service_alerts'] === 1,
    'summary' => (int) $stored['daily_summary'] === 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('Invalid request. Please try again.', 'error');
        header('Location: ' . BASE_URL . '/admin/settings.php');
        exit();
    }
    $old = $_POST;
    $flags = [
        'pending' => isset($_POST['pending']),
        'service' => isset($_POST['service']),
        'summary' => isset($_POST['summary']),
    ];
    $name = trim((string) ($old['full_name'] ?? ''));
    $phone = preg_replace('/[\s\-]/', '', trim((string) ($old['phone'] ?? ''))) ?? '';
    if (!validateName($name)) {
        $errors['full_name'] = 'Name must be at least 3 letters.';
    }
    if (!validatePhone($phone)) {
        $errors['phone'] = 'Enter a valid Sri Lanka phone number (+94XXXXXXXXX or 0XXXXXXXXX).';
    } elseif ($users->phoneTaken($phone, $userId)) {
        $errors['phone'] = 'This phone number is already registered.';
    }
    if ($errors === []) {
        try {
            $users->updateProfile($userId, $name, (string) $account['email'], $phone);
            $preferences->saveOfficer($userId, $flags['pending'], $flags['service'], $flags['summary']);
            $_SESSION['full_name'] = $name;
            setFlash('Settings saved.', 'success');
            header('Location: ' . BASE_URL . '/admin/settings.php');
            exit();
        } catch (Throwable $e) {
            error_log('Officer settings save failed: ' . $e->getMessage());
            $errors['general'] = 'The settings could not be saved. Please try again.';
        }
    }
}

$field = static function (string $key) use ($old): string {
    return (string) ($old[$key] ?? '');
};

ui_open([
    'title' => 'Settings',
    'heading' => 'Settings',
    'active' => 'settings',
    'breadcrumb' => 'Transport Officer',
]);
?>
<form class="form-card" method="post">
  <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['general']) ?></div>
  <?php endif; ?>
  <h2>Officer preferences</h2>
  <ul class="check-list">
    <li><span>Alert me when a booking stays pending</span><input type="checkbox" name="pending" <?= $flags['pending'] ? 'checked' : '' ?> /></li>
    <li><span>Alert me when a service is due soon</span><input type="checkbox" name="service" <?= $flags['service'] ? 'checked' : '' ?> /></li>
    <li><span>Daily trip summary</span><input type="checkbox" name="summary" <?= $flags['summary'] ? 'checked' : '' ?> /></li>
  </ul>
  <div class="form-grid" style="margin-top:1rem;">
    <div class="form-group">
      <label class="form-label" for="full_name">Display name</label>
      <input class="form-control<?= isset($errors['full_name']) ? ' is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= e($field('full_name')) ?>" required />
      <?php if (isset($errors['full_name'])): ?><div class="form-error"><?= e($errors['full_name']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="phone">Desk phone</label>
      <input class="form-control<?= isset($errors['phone']) ? ' is-invalid' : '' ?>" id="phone" name="phone" value="<?= e($field('phone')) ?>" required />
      <?php if (isset($errors['phone'])): ?><div class="form-error"><?= e($errors['phone']) ?></div><?php endif; ?>
    </div>
  </div>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Save settings</button></div>
</form>
<?php ui_close(); ?>
