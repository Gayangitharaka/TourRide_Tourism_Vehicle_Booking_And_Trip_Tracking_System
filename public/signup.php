<?php
/**
 * TourRide - Customer registration
 */

require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/helpers/ui.php';

startSession();

if (isLoggedIn()) {
    header('Location: ' . getDashboardUrl(getUserRole()));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../src/controllers/AuthController.php';
    $controller = new AuthController();
    $controller->handleSignup();
    exit();
}

$signupErrors = $_SESSION['signup_errors'] ?? [];
$oldData      = $_SESSION['signup_old'] ?? [];
unset($_SESSION['signup_errors'], $_SESSION['signup_old']);

$csrfToken = generateCsrfToken();

ui_auth_open('Create Account', BASE_URL . '/login.php', 'Login');
?>
<section class="fig-card">
  <h1>Create Your Account</h1>
  <p class="fig-sub">Join us and start your journey</p>

  <?php if (!empty($signupErrors['general'])): ?>
    <div class="alert alert-error" role="alert"><?= e($signupErrors['general']) ?></div>
  <?php endif; ?>

  <form id="signupForm" method="POST" action="<?= e(BASE_URL) ?>/signup.php" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
    <input type="hidden" name="country" value="Sri Lanka" />
    <input type="hidden" name="terms" value="1" />

    <div class="form-group">
      <label class="form-label" for="full_name">Full Name <span class="required-star">*</span></label>
      <input
        type="text"
        id="full_name"
        name="full_name"
        class="form-control<?= !empty($signupErrors['full_name']) ? ' is-invalid' : '' ?>"
        placeholder="Enter your full name"
        value="<?= e($oldData['fullName'] ?? '') ?>"
        autocomplete="name"
        required
      />
      <?php if (!empty($signupErrors['full_name'])): ?>
        <div class="form-error"><?= e($signupErrors['full_name']) ?></div>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label class="form-label" for="email">Email Address <span class="required-star">*</span></label>
      <input
        type="email"
        id="email"
        name="email"
        class="form-control<?= !empty($signupErrors['email']) ? ' is-invalid' : '' ?>"
        placeholder="Enter your email"
        value="<?= e($oldData['email'] ?? '') ?>"
        autocomplete="email"
        data-check-url="<?= e(BASE_URL) ?>/api/check_email.php"
        required
      />
      <?php if (!empty($signupErrors['email'])): ?>
        <div class="form-error"><?= e($signupErrors['email']) ?></div>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label class="form-label" for="phone">Phone Number</label>
      <input
        type="tel"
        id="phone"
        name="phone"
        class="form-control<?= !empty($signupErrors['phone']) ? ' is-invalid' : '' ?>"
        placeholder="Enter your phone number"
        value="<?= e($oldData['phone'] ?? '') ?>"
        autocomplete="tel"
        required
      />
      <?php if (!empty($signupErrors['phone'])): ?>
        <div class="form-error"><?= e($signupErrors['phone']) ?></div>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label class="form-label" for="password">Password <span class="required-star">*</span></label>
      <div class="input-wrapper">
        <input
          type="password"
          id="password"
          name="password"
          class="form-control<?= !empty($signupErrors['password']) ? ' is-invalid' : '' ?>"
          placeholder="Create a password"
          autocomplete="new-password"
          required
        />
        <button type="button" class="pw-toggle" title="Show or hide password" aria-label="Toggle password visibility">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
      </div>
      <?php if (!empty($signupErrors['password'])): ?>
        <div class="form-error"><?= e($signupErrors['password']) ?></div>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label class="form-label" for="confirm_password">Confirm Password <span class="required-star">*</span></label>
      <div class="input-wrapper">
        <input
          type="password"
          id="confirm_password"
          name="confirm_password"
          class="form-control<?= !empty($signupErrors['confirm_password']) ? ' is-invalid' : '' ?>"
          placeholder="Confirm your password"
          autocomplete="new-password"
          required
        />
        <button type="button" class="pw-toggle" title="Show or hide password" aria-label="Toggle password visibility">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
      </div>
      <?php if (!empty($signupErrors['confirm_password'])): ?>
        <div class="form-error"><?= e($signupErrors['confirm_password']) ?></div>
      <?php endif; ?>
    </div>

    <button type="submit" class="btn btn-primary btn-full">Register</button>
  </form>

  <p class="fig-legal">By registering you agree to the <a href="<?= e(BASE_URL) ?>/terms.php">Terms</a> &amp; <a href="<?= e(BASE_URL) ?>/privacy.php">Privacy</a>.</p>
  <p class="fig-switch">Already have an account? <a href="<?= e(BASE_URL) ?>/login.php">Login</a></p>
</section>
<?php ui_auth_close(); ?>
