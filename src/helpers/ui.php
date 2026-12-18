<?php
/**
 * Shared layout for TourRide screens.
 * Colors follow the Figma theme: navy #182840 and blue #0080F8.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/samples.php';

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function ui_css(string $file): string
{
    $path = dirname(__DIR__, 2) . '/assets/css/' . $file;
    $version = is_file($path) ? filemtime($path) : 1;

    return BASE_URL . '/../assets/css/' . $file . '?v=' . $version;
}

function ui_guard(string $role): void
{
    if (getUserRole() !== $role) {
        header('Location: ' . getDashboardUrl((string) getUserRole()));
        exit();
    }
}

function ui_role_label(?string $role): string
{
    return match ($role) {
        ROLE_CUSTOMER => 'Customer',
        ROLE_TRANSPORT_OFFICER => 'Transport Officer',
        ROLE_DRIVER => 'Driver',
        ROLE_MAINTENANCE_OFFICER => 'Maintenance Officer',
        default => 'Guest',
    };
}

function ui_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = strtoupper(substr($parts[0] ?? 'U', 0, 1));
    if (isset($parts[1])) {
        $letters .= strtoupper(substr($parts[1], 0, 1));
    }
    return $letters;
}

function ui_money(int|float $amount): string
{
    return 'Rs. ' . number_format((float) $amount, 0);
}

function ui_lkr(int|float|string|null $amount): string
{
    $value = round((float) $amount, 2);
    $decimals = abs($value - round($value)) < 0.001 ? 0 : 2;

    return 'Rs. ' . number_format($value, $decimals);
}

function ui_km(int|float|string|null $km): string
{
    $text = number_format(round((float) $km, 1), 1, '.', '');
    if (str_ends_with($text, '.0')) {
        $text = substr($text, 0, -2);
    }

    return $text . ' km';
}

function ui_status(string $status): string
{
    $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', $status));
    return '<span class="status status-' . e($slug) . '">' . e($status) . '</span>';
}

function ui_icon(string $name): string
{
    $paths = [
        'home' => '<path d="M4 10.5 12 4l8 6.5"/><path d="M6 10.2V19a1 1 0 0 0 1 1h3.2v-4.2h3.6V20H17a1 1 0 0 0 1-1v-8.8"/>',
        'car' => '<path d="M4 14h16l-1.4-4.2A2 2 0 0 0 16.7 8H7.3a2 2 0 0 0-1.9 1.8L4 14z"/><path d="M6 14v2M18 14v2"/><circle cx="7.5" cy="16.5" r="1.4"/><circle cx="16.5" cy="16.5" r="1.4"/>',
        'calendar' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3.5v4M16 3.5v4M4 10h16"/>',
        'list' => '<path d="M9 7h11M9 12h11M9 17h11M4 7h.01M4 12h.01M4 17h.01"/>',
        'pin' => '<path d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11z"/><circle cx="12" cy="10" r="2.4"/>',
        'bell' => '<path d="M6 16V11a6 6 0 1 1 12 0v5l1.4 2H4.6L6 16z"/><path d="M10 19a2 2 0 0 0 4 0"/>',
        'user' => '<circle cx="12" cy="8" r="3.2"/><path d="M5 19.2a7 7 0 0 1 14 0"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 3.5v2M12 18.5v2M3.5 12h2M18.5 12h2M5.8 5.8l1.4 1.4M16.8 16.8l1.4 1.4M18.2 5.8l-1.4 1.4M7.2 16.8 5.8 18.2"/>',
        'users' => '<circle cx="9" cy="9" r="3"/><path d="M3.6 19a5.4 5.4 0 0 1 10.8 0"/><circle cx="17" cy="9.2" r="2.1"/><path d="M16.2 14.6a4.2 4.2 0 0 1 4.2 3.8"/>',
        'wrench' => '<path d="M14.7 6.2a3.8 3.8 0 0 0-5.2 5.1L5 16.8 7.2 19l4.5-4.5a3.8 3.8 0 0 0 5.1-5.2L14.2 12 12 9.8l2.7-3.6z"/>',
        'chart' => '<path d="M4 19V5M4 19h16M8 16v-4M12 16V8M16 16v-2"/>',
        'route' => '<circle cx="6" cy="7" r="2.2"/><circle cx="18" cy="17" r="2.2"/><path d="M8 8.2c3.2.4 4.2 2.4 4.2 4.2S14.2 16 18 15.2"/>',
        'logout' => '<path d="M10 7V5a2 2 0 0 1 2-2h7v18h-7a2 2 0 0 1-2-2v-2"/><path d="M4 12h11M12 8l4 4-4 4"/>',
    ];
    $path = $paths[$name] ?? $paths['home'];

    return '<svg class="nav-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

function ui_logo_mark(): string
{
    return '<svg width="26" height="26" viewBox="0 0 48 48" fill="none" aria-hidden="true">'
        . '<rect x="4" y="18" width="40" height="18" rx="4" fill="white" fill-opacity="0.92"/>'
        . '<rect x="8" y="12" width="28" height="10" rx="3" fill="white" fill-opacity="0.72"/>'
        . '<circle cx="13" cy="38" r="4" fill="#0080F8"/>'
        . '<circle cx="35" cy="38" r="4" fill="#0080F8"/>'
        . '</svg>';
}

function ui_nav(string $role): array
{
    $b = BASE_URL;

    return match ($role) {
        ROLE_CUSTOMER => [
            ['section' => 'Main', 'items' => [
                ['id' => 'dashboard', 'label' => 'Dashboard', 'href' => "$b/customer/dashboard.php", 'icon' => 'home'],
                ['id' => 'book', 'label' => 'Book a Ride', 'href' => "$b/customer/book.php", 'icon' => 'route'],
                ['id' => 'bookings', 'label' => 'My Bookings', 'href' => "$b/customer/bookings.php", 'icon' => 'list'],
                ['id' => 'tracking', 'label' => 'Live Tracking', 'href' => "$b/customer/tracking.php", 'icon' => 'pin'],
                ['id' => 'vehicles', 'label' => 'Vehicles', 'href' => "$b/customer/vehicles.php", 'icon' => 'car'],
                ['id' => 'trips', 'label' => 'My Trips', 'href' => "$b/customer/trips.php", 'icon' => 'calendar'],
            ]],
            ['section' => 'Account', 'items' => [
                ['id' => 'notifications', 'label' => 'Notifications', 'href' => "$b/customer/notifications.php", 'icon' => 'bell'],
                ['id' => 'profile', 'label' => 'Profile', 'href' => "$b/customer/profile.php", 'icon' => 'user'],
                ['id' => 'settings', 'label' => 'Settings', 'href' => "$b/customer/settings.php", 'icon' => 'settings'],
            ]],
        ],
        ROLE_DRIVER => [
            ['section' => 'My Work', 'items' => [
                ['id' => 'dashboard', 'label' => 'Dashboard', 'href' => "$b/driver/dashboard.php", 'icon' => 'home'],
                ['id' => 'trips', 'label' => 'My Trips', 'href' => "$b/driver/trips.php", 'icon' => 'calendar'],
                ['id' => 'location', 'label' => 'Location', 'href' => "$b/driver/location.php", 'icon' => 'pin'],
            ]],
            ['section' => 'Account', 'items' => [
                ['id' => 'notifications', 'label' => 'Notifications', 'href' => "$b/driver/notifications.php", 'icon' => 'bell'],
                ['id' => 'profile', 'label' => 'Profile', 'href' => "$b/driver/profile.php", 'icon' => 'user'],
            ]],
        ],
        ROLE_TRANSPORT_OFFICER => [
            ['section' => 'Manage', 'items' => [
                ['id' => 'dashboard', 'label' => 'Dashboard', 'href' => "$b/admin/dashboard.php", 'icon' => 'home'],
                ['id' => 'bookings', 'label' => 'Bookings', 'href' => "$b/admin/bookings.php", 'icon' => 'list'],
                ['id' => 'vehicles', 'label' => 'Vehicles', 'href' => "$b/admin/vehicles.php", 'icon' => 'car'],
                ['id' => 'rates', 'label' => 'Rates', 'href' => "$b/admin/rates.php", 'icon' => 'chart'],
                ['id' => 'drivers', 'label' => 'Drivers', 'href' => "$b/admin/drivers.php", 'icon' => 'users'],
                ['id' => 'maintenance-officers', 'label' => 'Maintenance Officers', 'href' => "$b/admin/maintenance-officers.php", 'icon' => 'wrench'],
                ['id' => 'trips', 'label' => 'Trips', 'href' => "$b/admin/trips.php", 'icon' => 'route'],
                ['id' => 'maintenance', 'label' => 'Maintenance', 'href' => "$b/admin/maintenance.php", 'icon' => 'wrench'],
                ['id' => 'reports', 'label' => 'Reports', 'href' => "$b/admin/reports.php", 'icon' => 'chart'],
                ['id' => 'messages', 'label' => 'Messages', 'href' => "$b/admin/messages.php", 'icon' => 'list'],
            ]],
            ['section' => 'Account', 'items' => [
                ['id' => 'notifications', 'label' => 'Notifications', 'href' => "$b/admin/notifications.php", 'icon' => 'bell'],
                ['id' => 'settings', 'label' => 'Settings', 'href' => "$b/admin/settings.php", 'icon' => 'settings'],
            ]],
        ],
        ROLE_MAINTENANCE_OFFICER => [
            ['section' => 'Maintenance', 'items' => [
                ['id' => 'dashboard', 'label' => 'Dashboard', 'href' => "$b/maintenance/dashboard.php", 'icon' => 'home'],
                ['id' => 'vehicles', 'label' => 'Vehicles', 'href' => "$b/maintenance/vehicles.php", 'icon' => 'car'],
                ['id' => 'records', 'label' => 'Maintenance Records', 'href' => "$b/maintenance/records.php", 'icon' => 'wrench'],
                ['id' => 'due', 'label' => 'Upcoming Services', 'href' => "$b/maintenance/due.php", 'icon' => 'calendar'],
                ['id' => 'reports', 'label' => 'Reports', 'href' => "$b/maintenance/reports.php", 'icon' => 'chart'],
            ]],
            ['section' => 'Account', 'items' => [
                ['id' => 'notifications', 'label' => 'Notifications', 'href' => "$b/maintenance/notifications.php", 'icon' => 'bell'],
                ['id' => 'profile', 'label' => 'Profile', 'href' => "$b/maintenance/profile.php", 'icon' => 'user'],
            ]],
        ],
        default => [],
    };
}

function ui_open(array $options): void
{
    $title = $options['title'] ?? APP_NAME;
    $active = $options['active'] ?? '';
    $heading = $options['heading'] ?? $title;
    $breadcrumb = $options['breadcrumb'] ?? ui_role_label(getUserRole());
    $role = (string) getUserRole();
    $userName = getUserName() ?: 'User';
    $first = explode(' ', $userName)[0];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($title) ?> — <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= e(ui_css('style.css')) ?>" />
  <link rel="stylesheet" href="<?= e(ui_css('dashboard.css')) ?>" />
  <link rel="stylesheet" href="<?= e(ui_css('ui.css')) ?>" />
</head>
<body>
<div class="dashboard-layout">
  <aside class="sidebar">
    <a class="sidebar-logo" href="<?= e(getDashboardUrl($role)) ?>">
      <div class="sidebar-logo-icon"><?= ui_logo_mark() ?></div>
      <div class="sidebar-logo-text">Tour<span>Ride</span></div>
    </a>
    <nav class="sidebar-nav" aria-label="Primary">
      <?php foreach (ui_nav($role) as $group): ?>
        <div class="sidebar-section-title"><?= e($group['section']) ?></div>
        <?php foreach ($group['items'] as $item): ?>
          <a href="<?= e($item['href']) ?>" class="sidebar-nav-item<?= $item['id'] === $active ? ' active' : '' ?>">
            <span class="nav-icon"><?= ui_icon($item['icon']) ?></span>
            <?= e($item['label']) ?>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
      <a class="sidebar-user" href="<?= e(ui_profile_url($role)) ?>">
        <div class="sidebar-avatar"><?= e(ui_initials($userName)) ?></div>
        <div class="sidebar-user-info">
          <div class="sidebar-user-name"><?= e($userName) ?></div>
          <div class="sidebar-user-role"><?= e(ui_role_label($role)) ?></div>
        </div>
      </a>
      <a href="<?= e(BASE_URL) ?>/logout.php" class="sidebar-logout">
        <?= ui_icon('logout') ?> Logout
      </a>
    </div>
  </aside>
  <div class="dashboard-main">
    <header class="topbar">
      <div>
        <div class="topbar-title"><?= e($heading) ?></div>
        <div class="topbar-breadcrumb">TourRide › <?= e($breadcrumb) ?></div>
      </div>
      <div class="topbar-right">
        <span class="topbar-greeting hide-mobile">Hello, <strong><?= e($first) ?></strong></span>
        <a class="topbar-bell" href="<?= e(ui_notifications_url($role)) ?>" aria-label="Notifications"><?= ui_icon('bell') ?></a>
      </div>
    </header>
    <div class="dashboard-content">
    <?php
    $flash = getFlash();
    if ($flash) {
        echo '<div class="alert alert-' . e($flash['type']) . '" role="status">' . e($flash['message']) . '</div>';
    }
    if (!empty($_GET['saved'])) {
        echo '<div class="alert alert-success" role="status">Details captured for this preview. They will be stored when the backend is connected.</div>';
    }
}

function ui_close(): void
{
    echo '</div></div></div></body></html>';
}

function ui_profile_url(string $role): string
{
    return match ($role) {
        ROLE_CUSTOMER => BASE_URL . '/customer/profile.php',
        ROLE_DRIVER => BASE_URL . '/driver/profile.php',
        ROLE_MAINTENANCE_OFFICER => BASE_URL . '/maintenance/profile.php',
        default => BASE_URL . '/admin/settings.php',
    };
}

function ui_notifications_url(string $role): string
{
    return match ($role) {
        ROLE_CUSTOMER => BASE_URL . '/customer/notifications.php',
        ROLE_TRANSPORT_OFFICER => BASE_URL . '/admin/notifications.php',
        ROLE_DRIVER => BASE_URL . '/driver/notifications.php',
        ROLE_MAINTENANCE_OFFICER => BASE_URL . '/maintenance/notifications.php',
        default => BASE_URL . '/maintenance/due.php',
    };
}

function ui_notices(array $notices): void
{
    if (!$notices) {
        echo '<div class="empty-state"><h3>No notifications</h3></div>';
        return;
    }
    echo '<ul class="notice-list">';
    foreach ($notices as $notice) {
        echo '<li><a href="' . e($notice['href']) . '"><strong>' . e($notice['title']) . '</strong>';
        if (($notice['detail'] ?? '') !== '') {
            echo '<span>' . e($notice['detail']) . '</span><br>';
        }
        if (($notice['when'] ?? '') !== '') {
            echo '<small>' . e($notice['when']) . '</small>';
        }
        echo '</a></li>';
    }
    echo '</ul>';
}

function ui_pager(int $pages = 3): string
{
    $page = max(1, (int) ($_GET['page'] ?? 1));
    if ($page > $pages) {
        $page = 1;
    }
    $query = $_GET;
    unset($query['page']);
    $prefix = $query ? http_build_query($query) . '&' : '';

    $html = '<nav class="pager" aria-label="Pagination">';
    $html .= '<a class="pager-link" href="?' . $prefix . 'page=' . max(1, $page - 1) . '">‹</a>';
    for ($i = 1; $i <= $pages; $i++) {
        $html .= '<a class="pager-link' . ($i === $page ? ' is-active' : '') . '" href="?' . $prefix . 'page=' . $i . '">' . $i . '</a>';
    }
    $html .= '<a class="pager-link" href="?' . $prefix . 'page=' . min($pages, $page + 1) . '">›</a>';
    $html .= '</nav>';

    return $html;
}

function ui_auth_close(): void
{
    echo '</main></div><script src="' . e(BASE_URL) . '/../assets/js/auth.js"></script></body></html>';
}

function ui_auth_open(string $title, string $cornerHref, string $cornerLabel): void
{
    $photo = BASE_URL . '/../assets/images/2.jpg';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($title) ?> — <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= e(ui_css('style.css')) ?>" />
  <link rel="stylesheet" href="<?= e(ui_css('auth.css')) ?>" />
</head>
<body class="fig-auth">
<div class="fig-auth-bg" style="background-image:url('<?= e($photo) ?>')">
  <header class="fig-auth-bar">
    <a class="fig-brand" href="<?= e(BASE_URL) ?>/index.php">
      <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><path fill="#182840" d="M2 20 10 5l3.2 6.2L16 8l6 12H2z"/></svg>
      TourRide
    </a>
    <a class="fig-corner" href="<?= e($cornerHref) ?>">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="3.2"/><path d="M5 19.2a7 7 0 0 1 14 0"/></svg>
      <?= e($cornerLabel) ?>
    </a>
  </header>
  <main class="fig-auth-main">
    <?php
}

function ui_public_open(string $title, string $active = 'home'): void
{
    startSession();
    $loggedIn = isLoggedIn();
    $dashboard = $loggedIn ? getDashboardUrl((string) getUserRole()) : BASE_URL . '/login.php';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($title) ?> — <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= e(ui_css('style.css')) ?>" />
  <link rel="stylesheet" href="<?= e(ui_css('ui.css')) ?>" />
  <link rel="stylesheet" href="<?= e(ui_css('public.css')) ?>" />
</head>
<body class="public-body">
<header class="site-header">
  <a class="site-logo" href="<?= e(BASE_URL) ?>/index.php">
    <span class="site-logo-mark"><?= ui_logo_mark() ?></span>
    Tour<span>Ride</span>
  </a>
  <button class="nav-toggle" type="button" aria-label="Open menu" onclick="document.body.classList.toggle('nav-open')">Menu</button>
  <nav class="site-nav" aria-label="Site">
    <a href="<?= e(BASE_URL) ?>/index.php" class="<?= $active === 'home' ? 'is-active' : '' ?>">Home</a>
    <a href="<?= e(BASE_URL) ?>/vehicles.php" class="<?= $active === 'vehicles' ? 'is-active' : '' ?>">Vehicles</a>
    <a href="<?= e(BASE_URL) ?>/about.php" class="<?= $active === 'about' ? 'is-active' : '' ?>">About</a>
    <a href="<?= e(BASE_URL) ?>/contact.php" class="<?= $active === 'contact' ? 'is-active' : '' ?>">Contact</a>
  </nav>
  <div class="site-actions">
    <?php if ($loggedIn): ?>
      <a class="btn btn-outline btn-sm" href="<?= e($dashboard) ?>">Dashboard</a>
      <a class="btn btn-primary btn-sm" href="<?= e(BASE_URL) ?>/logout.php">Logout</a>
    <?php else: ?>
      <a class="nav-login" href="<?= e(BASE_URL) ?>/login.php">Login</a>
      <a class="btn btn-primary btn-sm" href="<?= e(BASE_URL) ?>/signup.php">Sign Up</a>
    <?php endif; ?>
  </div>
</header>
    <?php
}

function ui_public_close(): void
{
    ?>
<footer class="site-footer">
  <div class="footer-brand">Tour<span>Ride</span></div>
  <p>Book your perfect ride and travel with confidence.</p>
  <nav class="footer-links">
    <a href="<?= e(BASE_URL) ?>/about.php">About</a>
    <a href="<?= e(BASE_URL) ?>/contact.php">Contact</a>
    <a href="<?= e(BASE_URL) ?>/terms.php">Terms</a>
    <a href="<?= e(BASE_URL) ?>/privacy.php">Privacy</a>
  </nav>
</footer>
</body>
</html>
    <?php
}

function ui_seat_choices(): array
{
    return [1, 2, 4, 6, 10, 18, 40];
}

function ui_vehicle_cards(string $bookBase, array $vehicles): void
{
    $carry = [];
    foreach (['pickup', 'destination', 'date', 'passengers'] as $key) {
        $value = trim((string) ($_GET[$key] ?? ''));
        if ($value === '' || strcasecmp($value, 'All') === 0) {
            continue;
        }
        $carry[$key] = $value;
    }
    if (!$vehicles) {
        echo '<div class="empty-state"><h3>No vehicles match these filters</h3><p>Try another type or passenger count.</p></div>';
        return;
    }
    echo '<div class="vehicle-grid">';
    foreach ($vehicles as $vehicle) {
        $params = $carry;
        $params['vehicle'] = (string) $vehicle['id'];
        $href = $bookBase . '?' . http_build_query($params);
        echo '<article class="v-card">';
        echo '<div class="v-card-media v-tone-' . e(strtolower((string) $vehicle['type'])) . '">';
        echo '<span class="v-type">' . e($vehicle['type']) . '</span>';
        echo ui_logo_mark();
        echo '</div><div class="v-card-body">';
        echo '<h3>' . e($vehicle['name']) . '</h3>';
        echo '<p class="v-meta">' . (int) $vehicle['seats'] . ' seats</p>';
        echo '<div class="v-card-foot"><div class="v-price"><strong>' . e(ui_lkr($vehicle['rate'] ?? 0)) . '</strong><span> / km</span></div>';
        echo '<a class="btn btn-primary btn-sm" href="' . e($href) . '">Book Now</a>';
        echo '</div></div></article>';
    }
    echo '</div>';
}
