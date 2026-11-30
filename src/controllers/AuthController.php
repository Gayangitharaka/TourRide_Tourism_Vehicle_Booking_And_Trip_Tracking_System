<?php
/**
 * Authentication Controller
 * TourRide - Tourism Vehicle Booking and Trip Tracking System
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/validation.php';

class AuthController
{
    private User $userModel;

    public function __construct()
    {
        startSession();
        $this->userModel = new User();
    }

    /**
     * Handle POST login request
     */
    public function handleLogin(): void
    {
        // CSRF check
        $token = $_POST['csrf_token'] ?? '';
        if (!verifyCsrfToken($token)) {
            setFlash('Invalid request. Please try again.', 'error');
            $this->redirectToLogin();
            return;
        }

        $identity = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';   // Do NOT sanitize password before verify

        $errors = [];
        $isEmail = str_contains($identity, '@');

        if (!validateRequired($identity)) {
            $errors['email'] = 'Email or phone is required.';
        } elseif ($isEmail && !validateEmail($identity)) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif (!$isEmail && !validatePhone($identity)) {
            $errors['email'] = 'Enter a valid email or Sri Lanka phone number.';
        }

        if (!validateRequired($password)) {
            $errors['password'] = 'Password is required.';
        } elseif (strlen($password) < 6) {
            $errors['password'] = 'Password must be at least 6 characters.';
        }

        if (!empty($errors)) {
            $_SESSION['login_errors']  = $errors;
            $_SESSION['login_old']     = ['email' => $identity];
            $this->redirectToLogin();
            return;
        }

        $user = $isEmail
            ? $this->userModel->findByEmail($identity)
            : $this->userModel->findByPhone($identity);

        if ($user === null || !$this->userModel->verifyPassword($password, $user['password_hash'])) {
            $_SESSION['login_errors'] = ['general' => 'Invalid email, phone, or password. Please try again.'];
            $_SESSION['login_old']    = ['email' => $identity];
            $this->redirectToLogin();
            return;
        }

        // Check account status
        if ($user['account_status'] !== 'ACTIVE') {
            $_SESSION['login_errors'] = ['general' => 'Your account has been deactivated. Please contact support.'];
            $this->redirectToLogin();
            return;
        }

        // --- Set Session ---
        setUserSession($user);

        // Handle "Remember Me" cookie (7 days)
        if (!empty($_POST['remember_me'])) {
            $token = bin2hex(random_bytes(32));
            setcookie('remember_token', $token, time() + (86400 * 7), '/', '', false, true);
        }

        $next = (string) ($_SESSION['after_login'] ?? '');
        unset($_SESSION['after_login']);
        $dashboardUrl = getDashboardUrl($user['role']);
        header('Location: ' . (str_starts_with($next, BASE_URL . '/') ? $next : $dashboardUrl));
        exit();
    }

    /**
     * Handle POST signup request
     */
    public function handleSignup(): void
    {
        // CSRF check
        $token = $_POST['csrf_token'] ?? '';
        if (!verifyCsrfToken($token)) {
            setFlash('Invalid request. Please try again.', 'error');
            $this->redirectToSignup();
            return;
        }

        // Collect & sanitize inputs
        $fullName        = sanitize($_POST['full_name'] ?? '');
        $email           = sanitize($_POST['email'] ?? '');
        $phone           = sanitize($_POST['phone'] ?? '');
        $country         = sanitize($_POST['country'] ?? 'Sri Lanka');
        $address         = sanitize($_POST['address'] ?? '');
        $password        = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $termsAccepted   = !empty($_POST['terms']);

        $errors  = [];
        $oldData = compact('fullName', 'email', 'phone', 'country', 'address');

        // --- Validations ---
        if (!validateRequired($fullName)) {
            $errors['full_name'] = 'Full name is required.';
        } elseif (!validateName($fullName)) {
            $errors['full_name'] = 'Name must be at least 3 characters and contain only letters and spaces.';
        }

        if (!validateRequired($email)) {
            $errors['email'] = 'Email address is required.';
        } elseif (!validateEmail($email)) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif ($this->userModel->emailExists($email)) {
            $errors['email'] = 'This email address is already registered.';
        }

        if (!validateRequired($phone)) {
            $errors['phone'] = 'Phone number is required.';
        } elseif (!validatePhone($phone)) {
            $errors['phone'] = 'Enter a valid Sri Lanka phone number (+94XXXXXXXXX or 0XXXXXXXXX).';
        }

        if (!validateRequired($password)) {
            $errors['password'] = 'Password is required.';
        } else {
            $pwErrors = validatePassword($password);
            if (!empty($pwErrors)) {
                $errors['password'] = $pwErrors[0]; // Show first error
            }
        }

        if (!validateRequired($confirmPassword)) {
            $errors['confirm_password'] = 'Please confirm your password.';
        } elseif ($password !== $confirmPassword) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }

        if (!$termsAccepted) {
            $errors['terms'] = 'You must accept the Terms & Conditions to register.';
        }

        if (!empty($errors)) {
            $_SESSION['signup_errors'] = $errors;
            $_SESSION['signup_old']    = $oldData;
            $this->redirectToSignup();
            return;
        }

        // --- Create User in Transaction ---
        try {
            $pdo = getDB();
            $pdo->beginTransaction();

            $userId = $this->userModel->create([
                'full_name' => $fullName,
                'email'     => $email,
                'phone'     => $phone,
                'password'  => $password,
                'role'      => 'CUSTOMER',
            ]);

            $this->userModel->createCustomerProfile($userId, $country, $address);

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Signup error: ' . $e->getMessage());
            $_SESSION['signup_errors'] = ['general' => 'Registration failed. Please try again.'];
            $_SESSION['signup_old']    = $oldData;
            $this->redirectToSignup();
            return;
        }

        // --- Success ---
        setFlash('Account created successfully! Please sign in.', 'success');
        header('Location: ' . BASE_URL . '/login.php');
        exit();
    }

    private function redirectToLogin(): void
    {
        header('Location: ' . BASE_URL . '/login.php');
        exit();
    }

    private function redirectToSignup(): void
    {
        header('Location: ' . BASE_URL . '/signup.php');
        exit();
    }
}
