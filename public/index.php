<?php
/**
 * TourRide - Entry Point
 * Redirects authenticated users to their dashboard, others to login
 */

require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/config/session.php';

startSession();

if (isLoggedIn()) {
    header('Location: ' . getDashboardUrl(getUserRole()));
} else {
    header('Location: ' . BASE_URL . '/login.php');
}
exit();
