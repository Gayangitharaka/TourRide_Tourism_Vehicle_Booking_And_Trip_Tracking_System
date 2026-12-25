<?php
/**
 * Database Configuration - PDO Singleton
 * TourRide - Tourism Vehicle Booking and Trip Tracking System
 */

// Database credentials - update these to match your environment
define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) {
    define('DB_NAME', 'tourride_db'); // The tests define their own database first.
}
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

class Database
{
    private static ?PDO $instance = null;

    /**
     * Get PDO singleton instance
     */
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST,
                DB_NAME,
                DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                // In production, log error instead of displaying
                error_log('Database connection failed: ' . $e->getMessage());
                die(json_encode([
                    'error' => true,
                    'message' => 'Database connection failed. Please try again later.'
                ]));
            }
        }

        return self::$instance;
    }

    // Prevent instantiation and cloning
    private function __construct() {}
    private function __clone() {}
}

/**
 * Convenience function to get the PDO instance
 */
function getDB(): PDO
{
    return Database::getInstance();
}
