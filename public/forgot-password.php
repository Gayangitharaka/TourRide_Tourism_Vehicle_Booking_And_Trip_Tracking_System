<?php
require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/helpers/ui.php';
require_once __DIR__ . '/../src/models/User.php';

startSession();
if (isLoggedIn()) {
    header('Location: ' . getDashboardUrl((string) getUserRole()));
    exit();
}

$notice = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        $errors['general'] = 'Invalid request. Please try again.';
    } else {
        $identity = trim((string) ($_POST['identity'] ?? ''));
        if ($identity === '') {
            $errors['identity'] = 'Enter the email or phone on your account.';
        } else {
            try {
                $token = (new User())->issuePasswordReset($identity);
            } catch (Throwable $e) {
                error_log('Password reset request failed: ' . $e->getMessage());
                $token = null;
                $errors['general'] = 'The reset could not be started. Please try again.';
            }
            if ($errors === [] && $token !== null) {
                header('Location: ' . BASE_URL . '/reset-password.php?token=' . urlencode($token));
                exit();
            }
            if ($errors === []) {
                $notice = 'If an account matches that email or phone, the reset page opens next.';
            }
        }
    }
}

ui_auth_open('Forgot password', BASE_URL . '/login.php', 'Login');
?>
<section class="fig-card">
  <h1>Forgot password?</h1>
  <p class="fig-sub">Enter the email or phone on your account.</p>

  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['general']) ?></div>
  <?php endif; ?>
  <?php if ($notice !== ''): ?>
    <div class="alert alert-success" role="status"><?= e($notice) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(BASE_URL) ?>/forgot-password.php">
    <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
    <div class="form-group">
      <label class="form-label" for="identity">Email or Phone</label>
      <input class="form-control<?= isset($errors['identity']) ? ' is-invalid' : '' ?>" id="identity" name="identity" placeholder="Enter your email or phone number" value="<?= e((string) ($_POST['identity'] ?? '')) ?>" required />
      <?php if (isset($errors['identity'])): ?><div class="form-error"><?= e($errors['identity']) ?></div><?php endif; ?>
    </div>
    <button class="btn btn-primary btn-full" type="submit">Continue</button>
  </form>

  <p class="fig-switch">Remembered it? <a href="<?= e(BASE_URL) ?>/login.php">Login</a></p>
</section>
<?php ui_auth_close(); ?>
