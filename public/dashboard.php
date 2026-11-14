<?php
/**
 * TourRide - Dashboard Router
 * Redirects to the appropriate role-based dashboard after login
 */

require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/middleware/auth.php'; // Ensures user is logged in

$role = getUserRole();
$url  = getDashboardUrl($role);

header('Location: ' . $url);
exit();
