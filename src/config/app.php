<?php
/**
 * Application-wide Constants
 * TourRide - Tourism Vehicle Booking and Trip Tracking System
 */

// Application Info
define('APP_NAME', 'TourRide');
define('APP_TAGLINE', 'Your Journey, Our Responsibility');
define('APP_VERSION', '1.0.0');

// Base URL - adjust to match your server setup
define('BASE_URL', '/TourRide_Tourism_Vehicle_Booking_And_Trip_Tracking_System/public');

// Bookings are for Sri Lanka, so "today" and "now" must mean Sri Lanka time.
date_default_timezone_set('Asia/Colombo');

// Role Constants
define('ROLE_CUSTOMER', 'CUSTOMER');
define('ROLE_TRANSPORT_OFFICER', 'TRANSPORT_OFFICER');
define('ROLE_DRIVER', 'DRIVER');
define('ROLE_MAINTENANCE_OFFICER', 'MAINTENANCE_OFFICER');

// Role-based Dashboard Redirect Paths
define('DASHBOARD_CUSTOMER', BASE_URL . '/customer/dashboard.php');
define('DASHBOARD_TRANSPORT_OFFICER', BASE_URL . '/admin/dashboard.php');
define('DASHBOARD_DRIVER', BASE_URL . '/driver/dashboard.php');
define('DASHBOARD_MAINTENANCE_OFFICER', BASE_URL . '/maintenance/dashboard.php');

// Session Settings
define('SESSION_LIFETIME', 3600); // 1 hour in seconds

// Password Requirements
define('PASSWORD_MIN_LENGTH', 8);

// Account Status
define('ACCOUNT_ACTIVE', 'ACTIVE');
define('ACCOUNT_INACTIVE', 'INACTIVE');
