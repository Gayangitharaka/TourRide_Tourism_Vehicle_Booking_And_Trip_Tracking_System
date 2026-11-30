<?php
/**
 * TourRide - Login Page
 */

require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/helpers/ui.php';

startSession();

if (isLoggedIn()) {
    $next = (string) ($_SESSION['after_login'] ?? '');
    unset($_SESSION['after_login']);
    header('Location: ' . (str_starts_with($next, BASE_URL . '/') ? $next : getDashboardUrl(getUserRole())));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../src/controllers/AuthController.php';
    $controller = new AuthController();
    $controller->handleLogin();
    exit();
}

$flash       = getFlash();
$loginErrors = $_SESSION['login_errors'] ?? [];
$loginOld    = $_SESSION['login_old'] ?? [];

unset($_SESSION['login_errors'], $_SESSION['login_old']);

$csrfToken = generateCsrfToken();

ui_auth_open('Login', BASE_URL . '/signup.php', 'Register');
?>
<section class="fig-card">
  <h1>Welcome Back</h1>
  <p class="fig-sub">Login to your account</p>

  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
  <?php endif; ?>
  <?php if (!empty($loginErrors['general'])): ?>
    <div class="alert alert-error" role="alert"><?= e($loginErrors['general']) ?></div>
  <?php endif; ?>

  <form id="loginForm" method="POST" action="<?= e(BASE_URL) ?>/login.php" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />

    <div class="form-group">
      <label class="form-label" for="email">Email or Phone</label>
      <input
        type="text"
        id="email"
        name="email"
        class="form-control<?= !empty($loginErrors['email']) ? ' is-invalid' : '' ?>"
        placeholder="Enter your email or phone number"
        value="<?= e($loginOld['email'] ?? '') ?>"
        autocomplete="username"
        required
      />
      <?php if (!empty($loginErrors['email'])): ?>
        <div class="form-error"><?= e($loginErrors['email']) ?></div>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label class="form-label" for="password">Password</label>
      <div class="input-wrapper">
        <input
          type="password"
          id="password"
          name="password"
          class="form-control<?= !empty($loginErrors['password']) ? ' is-invalid' : '' ?>"
          placeholder="Enter your password"
          autocomplete="current-password"
          required
        />
        <button type="button" class="pw-toggle" title="Show or hide password" aria-label="Toggle password visibility">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
      </div>
      <?php if (!empty($loginErrors['password'])): ?>
        <div class="form-error"><?= e($loginErrors['password']) ?></div>
      <?php endif; ?>
    </div>

    <div class="login-extras">
      <label class="form-check">
        <input type="checkbox" name="remember_me" id="remember_me" value="1" checked />
        <span>Remember me</span>
      </label>
      <a href="<?= e(BASE_URL) ?>/forgot-password.php" class="forgot-link">Forgot password?</a>
    </div>

    <button type="submit" class="btn btn-primary btn-full">Login</button>
  </form>

  <p class="fig-switch">Don't have an account? <a href="<?= e(BASE_URL) ?>/signup.php">Register</a></p>
</section>
<?php ui_auth_close(); ?>
