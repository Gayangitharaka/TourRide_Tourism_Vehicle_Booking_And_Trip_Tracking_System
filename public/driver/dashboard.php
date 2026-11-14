<?php
/**
 * TourRide - Driver Dashboard
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/middleware/auth.php';

if (getUserRole() !== 'DRIVER') {
    header('Location: ' . getDashboardUrl(getUserRole()));
    exit();
}

$userName = getUserName();
$initials = strtoupper(substr($userName, 0, 1) . (strpos($userName, ' ') !== false ? substr($userName, strpos($userName, ' ') + 1, 1) : ''));
$pageTitle = 'Driver Dashboard — ' . APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= BASE_URL ?>/../assets/css/style.css" />
  <link rel="stylesheet" href="<?= BASE_URL ?>/../assets/css/dashboard.css" />
</head>
<body>

<div class="dashboard-layout">
  <aside class="sidebar">
    <div class="sidebar-logo">
      <div class="sidebar-logo-icon">
        <svg width="22" height="22" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
          <rect x="4" y="18" width="40" height="18" rx="4" fill="white" fill-opacity="0.9"/>
          <rect x="8" y="12" width="28" height="10" rx="3" fill="white" fill-opacity="0.7"/>
          <circle cx="13" cy="38" r="4" fill="#E67E22"/>
          <circle cx="35" cy="38" r="4" fill="#E67E22"/>
        </svg>
      </div>
      <div class="sidebar-logo-text">Tour<span>Ride</span></div>
    </div>

    <nav class="sidebar-nav">
      <div class="sidebar-section-title">My Work</div>
      <a href="<?= BASE_URL ?>/driver/dashboard.php" class="sidebar-nav-item active">
        <span class="nav-icon">🏠</span> Dashboard
      </a>
      <a href="#" class="sidebar-nav-item">
        <span class="nav-icon">🚐</span> My Trips
      </a>
      <a href="#" class="sidebar-nav-item">
        <span class="nav-icon">📍</span> Live Tracking
      </a>
      <a href="#" class="sidebar-nav-item">
        <span class="nav-icon">📊</span> Trip History
      </a>
      <div class="sidebar-section-title">Account</div>
      <a href="#" class="sidebar-nav-item">
        <span class="nav-icon">👤</span> My Profile
      </a>
    </nav>

    <div class="sidebar-footer">
      <div class="sidebar-user">
        <div class="sidebar-avatar"><?= htmlspecialchars($initials) ?></div>
        <div class="sidebar-user-info">
          <div class="sidebar-user-name"><?= htmlspecialchars($userName) ?></div>
          <div class="sidebar-user-role">Driver</div>
        </div>
      </div>
      <a href="<?= BASE_URL ?>/logout.php" class="sidebar-logout"><span>🚪</span> Sign Out</a>
    </div>
  </aside>

  <div class="dashboard-main">
    <div class="topbar">
      <div>
        <div class="topbar-title">Driver Dashboard</div>
        <div class="topbar-breadcrumb">TourRide › Driver</div>
      </div>
      <div class="topbar-right">
        <span class="topbar-greeting hide-mobile">Hello, <strong><?= htmlspecialchars(explode(' ', $userName)[0]) ?></strong>!</span>
        <a href="<?= BASE_URL ?>/logout.php" class="btn btn-outline" style="padding:0.5rem 1rem;font-size:0.88rem;">Sign Out</a>
      </div>
    </div>

    <div class="dashboard-content">
      <div class="stat-grid">
        <div class="stat-card">
          <div class="stat-icon stat-icon-orange">🚐</div>
          <div><div class="stat-value">0</div><div class="stat-label">Today's Trips</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon stat-icon-green">✅</div>
          <div><div class="stat-value">0</div><div class="stat-label">Completed</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon stat-icon-blue">📍</div>
          <div><div class="stat-value">0 km</div><div class="stat-label">Distance Today</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon stat-icon-red">⭐</div>
          <div><div class="stat-value">N/A</div><div class="stat-label">Rating</div></div>
        </div>
      </div>

      <div class="coming-soon-card">
        <span class="coming-soon-icon">🚐</span>
        <h2 class="coming-soon-title">Driver Portal</h2>
        <p class="coming-soon-desc">
          Your driver dashboard is coming soon! You'll be able to view your assigned trips,
          update trip status, share your live location, and review your trip history.
        </p>
        <a href="<?= BASE_URL ?>/logout.php" class="btn btn-outline">Sign Out</a>
      </div>
    </div>
  </div>
</div>

</body>
</html>
