<?php
/**
 * Session Management Helpers
 * TourRide - Tourism Vehicle Booking and Trip Tracking System
 */

require_once __DIR__ . '/database.php';

/**
 * Start session securely if not already started
 */
function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        // Secure session settings
        ini_set('session.cookie_httponly', '1');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_samesite', 'Lax');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        setcookie(session_name(), session_id(), [
            'expires' => 0,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

/**
 * Set the authenticated user data in session
 */
function setUserSession(array $user): void
{
    startSession();
    session_regenerate_id(true); // Prevent session fixation

    $_SESSION['user_id']   = $user['user_id'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email']     = $user['email'];
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();
}

/**
 * Check if user is logged in.
 *
 * The account is read again once per request, so deactivating an account or
 * changing its role ends any session that is already open.
 */
function isLoggedIn(): bool
{
    static $checked = false;

    startSession();
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        return false;
    }
    if (!$checked) {
        $stmt = getDB()->prepare('SELECT role FROM users WHERE user_id = :id AND account_status = \'ACTIVE\'');
        $stmt->execute([':id' => (int) $_SESSION['user_id']]);
        if ($stmt->fetchColumn() !== $_SESSION['role']) {
            $_SESSION = [];
            return false;
        }
        $checked = true;
    }

    return true;
}

/**
 * Get current user's role
 */
function getUserRole(): ?string
{
    startSession();
    return $_SESSION['role'] ?? null;
}

/**
 * Get current user's ID
 */
function getUserId(): ?int
{
    startSession();
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Get current user's full name
 */
function getUserName(): ?string
{
    startSession();
    return $_SESSION['full_name'] ?? null;
}

/**
 * Destroy session and logout
 */
function destroySession(): void
{
    startSession();
    $_SESSION = [];

    // Destroy session cookie
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Set a flash message (displayed once then cleared)
 */
function setFlash(string $message, string $type = 'info'): void
{
    startSession();
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type']    = $type;
}

/**
 * Get and clear the flash message
 */
function getFlash(): ?array
{
    startSession();
    if (isset($_SESSION['flash_message'])) {
        $flash = [
            'message' => $_SESSION['flash_message'],
            'type'    => $_SESSION['flash_type'] ?? 'info',
        ];
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
        return $flash;
    }
    return null;
}

/**
 * Generate a CSRF token and store in session
 */
function generateCsrfToken(): string
{
    startSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify a submitted CSRF token
 */
function verifyCsrfToken(string $token): bool
{
    startSession();
    return isset($_SESSION['csrf_token']) &&
           hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get the redirect URL based on user role
 */
function getDashboardUrl(string $role): string
{
    $base = BASE_URL;
    return match ($role) {
        'CUSTOMER'             => $base . '/customer/dashboard.php',
        'TRANSPORT_OFFICER'    => $base . '/admin/dashboard.php',
        'DRIVER'               => $base . '/driver/dashboard.php',
        'MAINTENANCE_OFFICER'  => $base . '/maintenance/dashboard.php',
        default                => $base . '/login.php',
    };
}
