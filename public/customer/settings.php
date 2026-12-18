<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Preference.php';
require_once __DIR__ . '/../../src/models/User.php';
ui_guard(ROLE_CUSTOMER);

$userId = (int) getUserId();
$preferences = new Preference();
$users = new User();
$stored = $preferences->forUser($userId);
$errors = [];
$flags = [
    'email_alerts' => (int) $stored['email_alerts'] === 1,
    'sms_alerts' => (int) $stored['sms_alerts'] === 1,
    'reminders' => (int) $stored['travel_reminders'] === 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('Invalid request. Please try again.', 'error');
        header('Location: ' . BASE_URL . '/customer/settings.php');
        exit();
    }
    $flags = [
        'email_alerts' => isset($_POST['email_alerts']),
        'sms_alerts' => isset($_POST['sms_alerts']),
        'reminders' => isset($_POST['reminders']),
    ];
    $current = (string) ($_POST['current'] ?? '');
    $next = (string) ($_POST['next'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');
    if ($current !== '' || $next !== '' || $confirm !== '') {
        if ($next !== $confirm) {
            $errors['confirm'] = 'The new password and confirmation do not match.';
        } else {
            $passwordError = $users->changePassword($userId, $current, $next);
            if ($passwordError !== null) {
                $errors['current'] = $passwordError;
            }
        }
    }
    if ($errors === []) {
        try {
            $preferences->saveCustomer($userId, $flags['email_alerts'], $flags['sms_alerts'], $flags['reminders']);
            setFlash('Settings saved.', 'success');
            header('Location: ' . BASE_URL . '/customer/settings.php');
            exit();
        } catch (Throwable $e) {
            error_log('Customer settings save failed: ' . $e->getMessage());
            $errors['general'] = 'The settings could not be saved. Please try again.';
        }
    }
}

ui_open([
    'title' => 'Settings',
    'heading' => 'Settings',
    'active' => 'settings',
    'breadcrumb' => 'Customer',
]);
?>
<form class="form-card" method="post">
  <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['general']) ?></div>
  <?php endif; ?>
  <h2>Preferences</h2>
  <ul class="check-list">
    <li><span>Email alerts for booking updates</span><input type="checkbox" name="email_alerts" <?= $flags['email_alerts'] ? 'checked' : '' ?> /></li>
    <li><span>SMS when the driver starts the trip</span><input type="checkbox" name="sms_alerts" <?= $flags['sms_alerts'] ? 'checked' : '' ?> /></li>
    <li><span>Reminders the day before travel</span><input type="checkbox" name="reminders" <?= $flags['reminders'] ? 'checked' : '' ?> /></li>
  </ul>
  <h2 style="margin-top:1.4rem;">Password</h2>
  <div class="form-grid">
    <div class="form-group">
      <label class="form-label" for="current">Current password</label>
      <input class="form-control<?= isset($errors['current']) ? ' is-invalid' : '' ?>" id="current" type="password" name="current" autocomplete="current-password" />
      <?php if (isset($errors['current'])): ?><div class="form-error"><?= e($errors['current']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="next">New password</label>
      <input class="form-control" id="next" type="password" name="next" autocomplete="new-password" />
    </div>
    <div class="form-group">
      <label class="form-label" for="confirm">Confirm new password</label>
      <input class="form-control<?= isset($errors['confirm']) ? ' is-invalid' : '' ?>" id="confirm" type="password" name="confirm" autocomplete="new-password" />
      <?php if (isset($errors['confirm'])): ?><div class="form-error"><?= e($errors['confirm']) ?></div><?php endif; ?>
    </div>
  </div>
  <div class="form-actions">
    <button class="btn btn-primary" type="submit">Save settings</button>
  </div>
</form>
<?php ui_close(); ?>
