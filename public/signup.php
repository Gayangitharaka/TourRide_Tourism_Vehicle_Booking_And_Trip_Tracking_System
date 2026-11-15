<?php
/**
 * TourRide - Customer Sign Up Page
 */

require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/helpers/ui.php';

startSession();

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: ' . getDashboardUrl(getUserRole()));
    exit();
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../src/controllers/AuthController.php';
    $controller = new AuthController();
    $controller->handleSignup();
    exit();
}

// Retrieve errors / old data
$signupErrors = $_SESSION['signup_errors'] ?? [];
$oldData      = $_SESSION['signup_old'] ?? [];
unset($_SESSION['signup_errors'], $_SESSION['signup_old']);

$csrfToken = generateCsrfToken();
$pageTitle = 'Create Account — ' . APP_NAME;

// Country list (abbreviated — common ones first)
$countries = [
    'Sri Lanka', 'India', 'Maldives', 'Bangladesh', 'Nepal', 'Pakistan',
    'Afghanistan', 'Albania', 'Algeria', 'Andorra', 'Angola', 'Argentina',
    'Armenia', 'Australia', 'Austria', 'Azerbaijan', 'Bahrain', 'Belgium',
    'Bhutan', 'Brazil', 'Brunei', 'Bulgaria', 'Cambodia', 'Canada',
    'Chile', 'China', 'Colombia', 'Croatia', 'Cyprus', 'Czech Republic',
    'Denmark', 'Egypt', 'Estonia', 'Ethiopia', 'Fiji', 'Finland', 'France',
    'Germany', 'Ghana', 'Greece', 'Hungary', 'Indonesia', 'Iran', 'Iraq',
    'Ireland', 'Israel', 'Italy', 'Japan', 'Jordan', 'Kazakhstan', 'Kenya',
    'Kuwait', 'Latvia', 'Lebanon', 'Lithuania', 'Luxembourg', 'Malaysia',
    'Malta', 'Mexico', 'Morocco', 'Myanmar', 'Netherlands', 'New Zealand',
    'Nigeria', 'Norway', 'Oman', 'Philippines', 'Poland', 'Portugal',
    'Qatar', 'Romania', 'Russia', 'Saudi Arabia', 'Singapore', 'Slovakia',
    'Slovenia', 'South Africa', 'South Korea', 'Spain', 'Sweden',
    'Switzerland', 'Taiwan', 'Thailand', 'Turkey', 'UAE', 'Ukraine',
    'United Kingdom', 'United States', 'Vietnam', 'Other',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <meta name="description" content="Create your free TourRide customer account." />

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />

  <!-- Styles -->
  <link rel="stylesheet" href="<?= e(ui_css('style.css')) ?>" />
  <link rel="stylesheet" href="<?= e(ui_css('auth.css')) ?>" />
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
          <svg width="30" height="30" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="4" y="18" width="40" height="18" rx="4" fill="white" fill-opacity="0.9"/>
            <rect x="8" y="12" width="28" height="10" rx="3" fill="white" fill-opacity="0.7"/>
            <circle cx="13" cy="38" r="4" fill="#0080F8"/>
            <circle cx="35" cy="38" r="4" fill="#0080F8"/>
            <rect x="2" y="22" width="4" height="8" rx="2" fill="white" fill-opacity="0.6"/>
            <rect x="42" y="22" width="4" height="8" rx="2" fill="white" fill-opacity="0.6"/>
          </svg>
        </div>
        <div>
          <div class="brand-logo-text">Tour<span>Ride</span></div>
          <div class="brand-tagline"><?= APP_TAGLINE ?></div>
        </div>
      </div>

      <!-- Heading -->
      <h1 class="brand-heading">
        Start Your<br /><em>Sri Lanka</em> Journey
      </h1>
      <p class="brand-description">
        Join thousands of travellers who trust TourRide for safe, comfortable, and memorable trips across Sri Lanka.
      </p>

      <!-- Feature List -->
      <ul class="brand-features">
        <li class="brand-feature-item">
          <div class="feature-icon">🆓</div>
          <span>Free to register — no hidden fees</span>
        </li>
        <li class="brand-feature-item">
          <div class="feature-icon">📍</div>
          <span>Track your trip in real-time</span>
        </li>
        <li class="brand-feature-item">
          <div class="feature-icon">🛡️</div>
          <span>Safe &amp; insured vehicles</span>
        </li>
        <li class="brand-feature-item">
          <div class="feature-icon">📞</div>
          <span>24/7 customer support</span>
        </li>
      </ul>
    </div>
  </div><!-- /auth-brand-panel -->

  <!-- ========== RIGHT FORM PANEL ========== -->
  <div class="auth-form-panel">
    <div class="scroll-inner">

      <!-- Mobile logo -->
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
        <h2 class="auth-form-title">Create Account</h2>
        <p class="auth-form-subtitle">Join TourRide as a Customer</p>
      </div>

      <!-- General error -->
      <?php if (!empty($signupErrors['general'])): ?>
        <div class="alert alert-error" role="alert">
          <span>❌</span>
          <?= htmlspecialchars($signupErrors['general']) ?>
        </div>
      <?php endif; ?>

      <!-- Note about registration types -->
      <div class="info-note">
        ℹ️ <strong>Customer Registration:</strong> Only customers can self-register. Staff accounts are created by the Transport Officer.
      </div>

      <!-- SIGNUP FORM -->
      <form id="signupForm" method="POST" action="<?= BASE_URL ?>/signup.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />

        <!-- Full Name -->
        <div class="form-group">
          <label class="form-label" for="full_name">
            Full Name <span class="required-star">*</span>
          </label>
          <div class="input-wrapper">
            <span class="input-icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
              </svg>
            </span>
            <input
              type="text"
              id="full_name"
              name="full_name"
              class="form-control<?= !empty($signupErrors['full_name']) ? ' is-invalid' : '' ?>"
              placeholder="e.g. Kasun Perera"
              value="<?= htmlspecialchars($oldData['fullName'] ?? '') ?>"
              autocomplete="name"
              required
            />
          </div>
          <?php if (!empty($signupErrors['full_name'])): ?>
            <div class="form-error"><?= htmlspecialchars($signupErrors['full_name']) ?></div>
          <?php endif; ?>
        </div>

        <!-- Email Address -->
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
              class="form-control<?= !empty($signupErrors['email']) ? ' is-invalid' : '' ?>"
              placeholder="you@example.com"
              value="<?= htmlspecialchars($oldData['email'] ?? '') ?>"
              autocomplete="email"
              data-check-url="<?= BASE_URL ?>/api/check_email.php"
              required
            />
          </div>
          <?php if (!empty($signupErrors['email'])): ?>
            <div class="form-error"><?= htmlspecialchars($signupErrors['email']) ?></div>
          <?php endif; ?>
        </div>

        <!-- Phone Number -->
        <div class="form-group">
          <label class="form-label" for="phone">
            Phone Number <span class="required-star">*</span>
          </label>
          <div class="input-wrapper">
            <span class="input-icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12 19.79 19.79 0 0 1 1.61 3.42 2 2 0 0 1 3.59 1.25h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.81a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7a2 2 0 0 1 1.72 2.01z"/>
              </svg>
            </span>
            <input
              type="tel"
              id="phone"
              name="phone"
              class="form-control<?= !empty($signupErrors['phone']) ? ' is-invalid' : '' ?>"
              placeholder="+94771234567 or 0771234567"
              value="<?= htmlspecialchars($oldData['phone'] ?? '') ?>"
              autocomplete="tel"
              required
            />
          </div>
          <?php if (!empty($signupErrors['phone'])): ?>
            <div class="form-error"><?= htmlspecialchars($signupErrors['phone']) ?></div>
          <?php endif; ?>
        </div>

        <!-- Country -->
        <div class="form-group">
          <label class="form-label" for="country">Country</label>
          <div class="input-wrapper">
            <span class="input-icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/>
                <line x1="2" y1="12" x2="22" y2="12"/>
                <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
              </svg>
            </span>
            <select id="country" name="country" class="form-control">
              <?php foreach ($countries as $country): ?>
                <option value="<?= htmlspecialchars($country) ?>"
                  <?= (($oldData['country'] ?? 'Sri Lanka') === $country) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($country) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Address (optional) -->
        <div class="form-group">
          <label class="form-label" for="address">
            Address <span style="font-weight:400;color:var(--text-muted)">(optional)</span>
          </label>
          <textarea
            id="address"
            name="address"
            class="form-control"
            placeholder="Your home or hotel address…"
            rows="2"
          ><?= htmlspecialchars($oldData['address'] ?? '') ?></textarea>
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
              class="form-control<?= !empty($signupErrors['password']) ? ' is-invalid' : '' ?>"
              placeholder="Min. 8 chars, upper, number, symbol"
              autocomplete="new-password"
              required
            />
            <button type="button" class="pw-toggle" title="Show/hide password" aria-label="Toggle password visibility">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>
            </button>
          </div>
          <?php if (!empty($signupErrors['password'])): ?>
            <div class="form-error"><?= htmlspecialchars($signupErrors['password']) ?></div>
          <?php endif; ?>
          <!-- Strength meter -->
          <div class="pw-strength-wrap">
            <div class="pw-strength-bar-track">
              <div class="pw-strength-bar" id="pwStrengthBar"></div>
            </div>
            <span class="pw-strength-label" id="pwStrengthLabel"></span>
          </div>
        </div>

        <!-- Confirm Password -->
        <div class="form-group">
          <label class="form-label" for="confirm_password">
            Confirm Password <span class="required-star">*</span>
          </label>
          <div class="input-wrapper">
            <span class="input-icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <polyline points="9 11 12 14 22 4"/>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
              </svg>
            </span>
            <input
              type="password"
              id="confirm_password"
              name="confirm_password"
              class="form-control<?= !empty($signupErrors['confirm_password']) ? ' is-invalid' : '' ?>"
              placeholder="Re-enter your password"
              autocomplete="new-password"
              required
            />
            <button type="button" class="pw-toggle" title="Show/hide password" aria-label="Toggle password visibility">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>
            </button>
          </div>
          <?php if (!empty($signupErrors['confirm_password'])): ?>
            <div class="form-error"><?= htmlspecialchars($signupErrors['confirm_password']) ?></div>
          <?php endif; ?>
        </div>

        <!-- Terms & Conditions -->
        <div class="form-group terms-check">
          <label class="form-check">
            <input type="checkbox" id="terms" name="terms" value="1"
              <?= !empty($_POST['terms']) ? 'checked' : '' ?> />
            <span>
              I agree to the
              <a href="<?= BASE_URL ?>/terms.php" target="_blank">Terms &amp; Conditions</a>
              and
              <a href="<?= BASE_URL ?>/privacy.php" target="_blank">Privacy Policy</a>
            </span>
          </label>
          <?php if (!empty($signupErrors['terms'])): ?>
            <div class="form-error" id="termsError"><?= htmlspecialchars($signupErrors['terms']) ?></div>
          <?php else: ?>
            <div class="form-error" id="termsError" style="display:none;">You must accept the Terms &amp; Conditions.</div>
          <?php endif; ?>
        </div>

        <!-- Submit -->
        <button type="submit" class="btn btn-primary btn-full btn-lg">
          Create Account
        </button>
      </form>

      <!-- Switch to Login -->
      <p class="auth-switch-text mt-4">
        Already have an account?
        <a href="<?= BASE_URL ?>/login.php">Sign In</a>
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
