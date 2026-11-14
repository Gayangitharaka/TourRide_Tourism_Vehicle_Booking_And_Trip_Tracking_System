<?php
/**
 * TourRide - AJAX Email Uniqueness Check
 * Returns JSON: {"exists": true|false}
 */

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/models/User.php';
require_once __DIR__ . '/../../src/helpers/validation.php';

// Only allow GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$email = trim($_GET['email'] ?? '');

if (!validateEmail($email)) {
    echo json_encode(['exists' => false, 'invalid' => true]);
    exit();
}

$userModel = new User();
$exists    = $userModel->emailExists($email);

echo json_encode(['exists' => $exists]);
exit();
