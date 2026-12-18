<?php
require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/helpers/ui.php';
require_once __DIR__ . '/../src/models/User.php';

startSession();
if (isLoggedIn()) {
    header('Location: ' . getDashboardUrl((string) getUserRole()));
    exit();
}

$users = new User();
$token = (string) ($_POST['token'] ?? $_GET['token'] ?? '');
$valid = $users->resetTokenValid($token);
$errors = [];

if ($valid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        $errors['general'] = 'Invalid request. Please try again.';
    } else {
        $next = (string) ($_POST['next'] ?? '');
        $confirm = (string) ($_POST['confirm'] ?? '');
        if ($next !== $confirm) {
            $errors['confirm'] = 'The new password and confirmation do not match.';
        } else {
            try {
                $passwordError = $users->resetPassword($token, $next);
            } catch (Throwable $e) {
                error_log('Password reset failed: ' . $e->getMessage());
                $passwordError = 'The password could not be saved. Please try again.';
            }
            if ($passwordError === null) {
                setFlash('Your password has been updated. Sign in with the new password.', 'success');
                header('Location: ' . BASE_URL . '/login.php');
                exit();
            }
            $errors['next'] = $passwordError;
            $valid = $users->resetTokenValid($token);
        }
    }
}

ui_auth_open('Reset password', BASE_URL . '/login.php', 'Login');
?>
<section class="fig-card">
  <h1>Set a new password</h1>
  <?php if (!$valid): ?>
    <div class="alert alert-error" role="alert">This reset link is no longer valid.</div>
    <p class="fig-switch"><a href="<?= e(BASE_URL) ?>/forgot-password.php">Request a new reset</a></p>
  <?php else: ?>
    <p class="fig-sub">Use at least 8 characters, with an uppercase letter, a lowercase letter, a number, and a symbol.</p>
    <?php if (!empty($errors['general'])): ?>
      <div class="alert alert-error" role="alert"><?= e($errors['general']) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e(BASE_URL) ?>/reset-password.php">
      <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
      <input type="hidden" name="token" value="<?= e($token) ?>" />
      <div class="form-group">
        <label class="form-label" for="next">New password</label>
        <input class="form-control<?= isset($errors['next']) ? ' is-invalid' : '' ?>" id="next" name="next" type="password" autocomplete="new-password" required />
        <?php if (isset($errors['next'])): ?><div class="form-error"><?= e($errors['next']) ?></div><?php endif; ?>
      </div>
      <div class="form-group">
        <label class="form-label" for="confirm">Confirm new password</label>
        <input class="form-control<?= isset($errors['confirm']) ? ' is-invalid' : '' ?>" id="confirm" name="confirm" type="password" autocomplete="new-password" required />
        <?php if (isset($errors['confirm'])): ?><div class="form-error"><?= e($errors['confirm']) ?></div><?php endif; ?>
      </div>
      <button class="btn btn-primary btn-full" type="submit">Save password</button>
    </form>
  <?php endif; ?>
</section>
<?php ui_auth_close(); ?>
