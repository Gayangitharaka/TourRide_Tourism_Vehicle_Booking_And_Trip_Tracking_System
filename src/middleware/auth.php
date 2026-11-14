<?php
/**
 * Authentication Middleware
 * Redirects to login if user is not authenticated
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/config/session.php';

startSession();

if (!isLoggedIn()) {
    setFlash('Please sign in to access that page.', 'warning');
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}
