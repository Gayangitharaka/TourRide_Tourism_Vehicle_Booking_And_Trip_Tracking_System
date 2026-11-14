<?php
/**
 * TourRide - Logout
 * Clears session and redirects to login page
 */

require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/config/session.php';

startSession();

destroySession();

// Clear remember-me cookie if set
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

setFlash('You have been signed out successfully.', 'info');
header('Location: ' . BASE_URL . '/login.php');
exit();
