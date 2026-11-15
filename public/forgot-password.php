<?php
require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/helpers/ui.php';

startSession();
if (isLoggedIn()) {
    header('Location: ' . getDashboardUrl((string) getUserRole()));
    exit();
}

$sent = isset($_GET['sent']);
$assetsReady = true;
$pageTitle = 'Forgot password — ' . APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= e(ui_css('style.css')) ?>" />
  <link rel="stylesheet" href="<?= e(ui_css('auth.css')) ?>" />
</head>
<body>
<div class="auth-page">
  <div class="auth-brand-panel">
    <div class="brand-content">
      <div class="brand-logo">
        <div class="brand-logo-text">Tour<span>Ride</span></div>
      </div>
      <h1 class="brand-heading">Reset your password</h1>
      <p class="brand-description">Enter the email or phone on your account. This screen is ready for the reset email flow.</p>
    </div>
  </div>
  <div class="auth-form-panel">
    <div class="scroll-inner">
      <div class="auth-form-header">
        <h2 class="auth-form-title">Forgot password?</h2>
        <p class="auth-form-subtitle">We will use this address when mail delivery is connected.</p>
      </div>
      <?php if ($sent): ?>
        <div class="alert alert-success" role="status">If an account matches that email or phone, a reset link will be sent.</div>
      <?php endif; ?>
      <form method="get" action="<?= BASE_URL ?>/forgot-password.php">
        <div class="form-group">
          <label class="form-label" for="identity">Email or Phone</label>
          <input class="form-control" id="identity" name="identity" placeholder="Enter your email or phone number" required />
        </div>
        <input type="hidden" name="sent" value="1" />
        <button class="btn btn-primary btn-full btn-lg" type="submit">Send reset link</button>
      </form>
      <p class="auth-switch-text mt-4"><a href="<?= BASE_URL ?>/login.php">Back to login</a></p>
    </div>
  </div>
</div>
</body>
</html>
