<?php
/**
 * TourRide - Login Page
 */

require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/helpers/ui.php';

startSession();

// Already logged in → redirect to dashboard
if (isLoggedIn()) {
    header('Location: ' . getDashboardUrl(getUserRole()));
    exit();
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../src/controllers/AuthController.php';
    $controller = new AuthController();
    $controller->handleLogin();
    exit();
}

// Retrieve flash / errors
$flash       = getFlash();
$loginErrors = $_SESSION['login_errors'] ?? [];
$oldData     = $_SESSION['signup_old'] ?? [];
$loginOld    = $_SESSION['login_old'] ?? [];

unset($_SESSION['login_errors'], $_SESSION['login_old']);

$csrfToken = generateCsrfToken();

// Asset paths
$assetsPath = BASE_URL . '/../assets';

$pageTitle = 'Sign In — ' . APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <meta name="description" content="Sign in to TourRide - Tourism Vehicle Booking and Trip Tracking System" />

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />

  <!-- Styles -->
  <link rel="stylesheet" href="<?= e(ui_css('style.css')) ?>" />
  <link rel="stylesheet" href="<?= e(ui_css('auth.css')) ?>" />

  <style>
    /* Inline critical tweaks */
    .login-brand-heading { font-size: 2.2rem; }
  </style>
</head>
<body>

<div class="auth-page">

  <!-- ========== LEFT BRAND PANEL ========== -->
  <div class="auth-brand-panel">
    <div class="brand-circle-1"></div>
    <div class="brand-circle-2"></div>
    <div class="brand-journey-line"></div>

    <div class="brand-content">
      <!-- Logo -->
      <div class="brand-logo">
        <div class="brand-logo-icon">
          <!-- Vehicle / Journey SVG Icon -->
          <svg width="30" height="30" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="4" y="18" width="40" height="18" rx="4" fill="white" fill-opacity="0.9"/>
            <rect x="8" y="12" width="28" height="10" rx="3" fill="white" fill-opacity="0.7"/>
            <circle cx="13" cy="38" r="4" fill="#0080F8"/>
            <circle cx="35" cy="38" r="4" fill="#0080F8"/>
            <rect x="2" y="22" width="4" height="8" rx="2" fill="white" fill-opacity="0.6"/>
            <rect x="42" y="22" width="4" height="8" rx="2" fill="white" fill-opacity="0.6"/>
            <path d="M20 18V12" stroke="white" stroke-width="1.5" stroke-opacity="0.5"/>
          </svg>
        </div>
        <div>
          <div class="brand-logo-text">Tour<span>Ride</span></div>
          <div class="brand-tagline"><?= APP_TAGLINE ?></div>
        </div>
      </div>

      <!-- Heading -->
      <h1 class="brand-heading login-brand-heading">
        Explore Sri Lanka<br />with <em>Confidence</em>
      </h1>
      <p class="brand-description">
        Book trusted vehicles, track your journey in real-time, and experience seamless tourism travel across Sri Lanka.
      </p>

      <!-- Feature List -->
      <ul class="brand-features">
        <li class="brand-feature-item">
          <div class="feature-icon">🗺️</div>
          <span>Real-time GPS trip tracking</span>
        </li>
        <li class="brand-feature-item">
          <div class="feature-icon">🚐</div>
          <span>Wide range of tour vehicles</span>
        </li>
        <li class="brand-feature-item">
          <div class="feature-icon">✅</div>
          <span>Verified professional drivers</span>
        </li>
        <li class="brand-feature-item">
          <div class="feature-icon">💳</div>
          <span>Secure online payments</span>
        </li>
      </ul>
    </div>
  </div><!-- /auth-brand-panel -->

  <!-- ========== RIGHT FORM PANEL ========== -->
  <div class="auth-form-panel">
    <div class="scroll-inner">

      <!-- Mobile logo (shown only on small screens) -->
      <div class="brand-logo hide-desktop mb-4" style="justify-content:center;">
        <div class="brand-logo-icon" style="background:rgba(10,61,98,0.1);">
          <svg width="26" height="26" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="4" y="18" width="40" height="18" rx="4" fill="#182840"/>
            <rect x="8" y="12" width="28" height="10" rx="3" fill="#1a6a9a"/>
            <circle cx="13" cy="38" r="4" fill="#0080F8"/>
            <circle cx="35" cy="38" r="4" fill="#0080F8"/>
          </svg>
        </div>
        <div>
          <div class="brand-logo-text" style="color:#182840;">Tour<span>Ride</span></div>
        </div>
      </div>

      <!-- Form Header -->
      <div class="auth-form-header">
        <h2 class="auth-form-title">Welcome Back</h2>
        <p class="auth-form-subtitle">Sign in to your TourRide account</p>
      </div>

      <!-- Flash message -->
      <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>" data-auto-dismiss="5000" role="alert">
          <span>
            <?= $flash['type'] === 'success' ? '✅' : ($flash['type'] === 'error' ? '❌' : 'ℹ️') ?>
          </span>
          <?= htmlspecialchars($flash['message']) ?>
        </div>
      <?php endif; ?>

      <!-- General error -->
      <?php if (!empty($loginErrors['general'])): ?>
        <div class="alert alert-error" role="alert">
          <span>❌</span>
          <?= htmlspecialchars($loginErrors['general']) ?>
        </div>
      <?php endif; ?>

      <!-- LOGIN FORM -->
      <form id="loginForm" method="POST" action="<?= BASE_URL ?>/login.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />

        <!-- Email -->
        <div class="form-group">
          <label class="form-label" for="email">
            Email Address <span class="required-star">*</span>
          </label>
          <div class="input-wrapper">
            <span class="input-icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                <polyline points="22,6 12,13 2,6"/>
              </svg>
            </span>
            <input
              type="email"
              id="email"
              name="email"
              class="form-control<?= !empty($loginErrors['email']) ? ' is-invalid' : '' ?>"
              placeholder="you@example.com"
              value="<?= htmlspecialchars($loginOld['email'] ?? '') ?>"
              autocomplete="email"
              required
            />
          </div>
          <?php if (!empty($loginErrors['email'])): ?>
            <div class="form-error"><?= htmlspecialchars($loginErrors['email']) ?></div>
          <?php endif; ?>
        </div>

        <!-- Password -->
        <div class="form-group">
          <label class="form-label" for="password">
            Password <span class="required-star">*</span>
          </label>
          <div class="input-wrapper">
            <span class="input-icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
              </svg>
            </span>
            <input
              type="password"
              id="password"
              name="password"
              class="form-control<?= !empty($loginErrors['password']) ? ' is-invalid' : '' ?>"
              placeholder="Enter your password"
              autocomplete="current-password"
              required
            />
            <button type="button" class="pw-toggle" title="Show/hide password" aria-label="Toggle password visibility">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>
            </button>
          </div>
          <?php if (!empty($loginErrors['password'])): ?>
            <div class="form-error"><?= htmlspecialchars($loginErrors['password']) ?></div>
          <?php endif; ?>
        </div>

        <!-- Remember Me + Forgot Password -->
        <div class="login-extras">
          <label class="form-check">
            <input type="checkbox" name="remember_me" id="remember_me" value="1" />
            <span>Remember me</span>
          </label>
          <a href="<?= BASE_URL ?>/forgot-password.php" class="forgot-link">Forgot password?</a>
        </div>

        <!-- Submit -->
        <button type="submit" class="btn btn-primary btn-full btn-lg">
          Sign In
        </button>
      </form>

      <!-- Divider -->
      <div class="divider">or</div>

      <!-- Switch to Signup -->
      <p class="auth-switch-text">
        Don't have an account?
        <a href="<?= BASE_URL ?>/signup.php">Create one for free</a>
      </p>
      <p class="auth-switch-text mt-3">
        <a href="<?= BASE_URL ?>/index.php">Back to home</a>
      </p>

    </div><!-- /scroll-inner -->
  </div><!-- /auth-form-panel -->

</div><!-- /auth-page -->

<script src="<?= BASE_URL ?>/../assets/js/auth.js"></script>
</body>
</html>
