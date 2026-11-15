<?php
/**
 * User Model
 * TourRide - Tourism Vehicle Booking and Trip Tracking System
 */

require_once __DIR__ . '/../config/database.php';

class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Find a user by email address
     *
     * @param  string     $email
     * @return array|null  User row or null if not found
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT user_id, full_name, email, phone, password_hash, role, account_status
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function findByPhone(string $phone): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT user_id, full_name, email, phone, password_hash, role, account_status
             FROM users
             WHERE phone = :phone
             LIMIT 1'
        );
        $stmt->execute([':phone' => $phone]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    /**
     * Check if an email already exists in the users table
     *
     * @param  string $email
     * @return bool
     */
    public function emailExists(string $email): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM users WHERE email = :email'
        );
        $stmt->execute([':email' => $email]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Create a new user record
     *
     * @param  array $data  Keys: full_name, email, phone, password (plain), role
     * @return int          Newly created user_id
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (full_name, email, phone, password_hash, role, account_status)
             VALUES (:full_name, :email, :phone, :password_hash, :role, :account_status)'
        );

        $stmt->execute([
            ':full_name'     => $data['full_name'],
            ':email'         => $data['email'],
            ':phone'         => $data['phone'] ?? null,
            ':password_hash' => $this->hashPassword($data['password']),
            ':role'          => $data['role'],
            ':account_status' => $data['account_status'] ?? 'ACTIVE',
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Create the customer profile linked to a user_id
     *
     * @param  int    $userId
     * @param  string $country
     * @param  string $address
     * @return bool
     */
    public function createCustomerProfile(int $userId, string $country = '', string $address = ''): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO customers (user_id, country, address)
             VALUES (:user_id, :country, :address)'
        );

        return $stmt->execute([
            ':user_id'  => $userId,
            ':country'  => $country ?: null,
            ':address'  => $address ?: null,
        ]);
    }

    /**
     * Hash a plain-text password using bcrypt
     *
     * @param  string $plain
     * @return string
     */
    public function hashPassword(string $plain): string
    {
        return password_hash($plain, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    /**
     * Verify a plain-text password against a stored hash
     *
     * @param  string $plain
     * @param  string $hash
     * @return bool
     */
    public function verifyPassword(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }

    /**
     * Find user by user_id
     *
     * @param  int        $userId
     * @return array|null
     */
    public function findById(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT user_id, full_name, email, phone, role, account_status, created_at
             FROM users
             WHERE user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute([':user_id' => $userId]);
        $user = $stmt->fetch();

        return $user ?: null;
    }
}
