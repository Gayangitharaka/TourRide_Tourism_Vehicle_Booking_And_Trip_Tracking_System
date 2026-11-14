<?php
/**
 * Validation Helper Functions
 * TourRide - Tourism Vehicle Booking and Trip Tracking System
 */

/**
 * Sanitize a string input (trim + strip tags)
 */
function sanitize(string $input): string
{
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email format
 */
function validateEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate Sri Lanka phone number
 * Accepts: +94XXXXXXXXX (12 chars) or 0XXXXXXXXX (10 chars)
 */
function validatePhone(string $phone): bool
{
    // Remove spaces and dashes for flexibility
    $phone = preg_replace('/[\s\-]/', '', $phone);

    // +94 format: +94 followed by 9 digits (total 12)
    if (preg_match('/^\+94[0-9]{9}$/', $phone)) {
        return true;
    }

    // Local 0XX format: starts with 0, total 10 digits
    if (preg_match('/^0[0-9]{9}$/', $phone)) {
        return true;
    }

    return false;
}

/**
 * Validate full name: letters, spaces, hyphens, apostrophes; min 3 chars
 */
function validateName(string $name): bool
{
    $name = trim($name);
    if (strlen($name) < 3) {
        return false;
    }
    return (bool) preg_match("/^[a-zA-Z\s'\-]+$/u", $name);
}

/**
 * Validate password strength.
 * Returns array of error messages (empty array = valid).
 */
function validatePassword(string $password): array
{
    $errors = [];

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }

    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter.';
    }

    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter.';
    }

    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number.';
    }

    if (!preg_match('/[\W_]/', $password)) {
        $errors[] = 'Password must contain at least one special character (e.g. @, #, $).';
    }

    return $errors;
}

/**
 * Calculate password strength score (0–4)
 */
function passwordStrengthScore(string $password): int
{
    $score = 0;
    if (strlen($password) >= 8)         $score++;
    if (preg_match('/[A-Z]/', $password)) $score++;
    if (preg_match('/[0-9]/', $password)) $score++;
    if (preg_match('/[\W_]/', $password)) $score++;
    return $score;
}

/**
 * Validate that a string is not empty after trimming
 */
function validateRequired(string $value): bool
{
    return trim($value) !== '';
}
