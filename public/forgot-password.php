<?php
require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/helpers/ui.php';

startSession();
if (isLoggedIn()) {
    header('Location: ' . getDashboardUrl((string) getUserRole()));
    exit();
}

$sent = isset($_GET['sent']);

ui_auth_open('Forgot password', BASE_URL . '/login.php', 'Login');
?>
<section class="fig-card">
  <h1>Forgot password?</h1>
  <p class="fig-sub">Enter the email or phone on your account.</p>

  <?php if ($sent): ?>
    <div class="alert alert-success" role="status">If an account matches that email or phone, a reset link will be sent.</div>
  <?php endif; ?>

  <form method="get" action="<?= e(BASE_URL) ?>/forgot-password.php">
    <div class="form-group">
      <label class="form-label" for="identity">Email or Phone</label>
      <input class="form-control" id="identity" name="identity" placeholder="Enter your email or phone number" required />
    </div>
    <input type="hidden" name="sent" value="1" />
    <button class="btn btn-primary btn-full" type="submit">Send reset link</button>
  </form>

  <p class="fig-switch">Remembered it? <a href="<?= e(BASE_URL) ?>/login.php">Login</a></p>
</section>
<?php ui_auth_close(); ?>
