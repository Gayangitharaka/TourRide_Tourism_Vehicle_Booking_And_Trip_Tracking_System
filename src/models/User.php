<?php
/**
 * User Model
 * TourRide - Tourism Vehicle Booking and Trip Tracking System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/validation.php';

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

    public function emailTaken(string $email, ?int $exceptUserId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE email = :email';
        $params = [':email' => $email];
        if ($exceptUserId !== null) {
            $sql .= ' AND user_id <> :user_id';
            $params[':user_id'] = $exceptUserId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function phoneTaken(string $phone, ?int $exceptUserId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE phone = :phone';
        $params = [':phone' => $phone];
        if ($exceptUserId !== null) {
            $sql .= ' AND user_id <> :user_id';
            $params[':user_id'] = $exceptUserId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function updateProfile(int $userId, string $fullName, string $email, ?string $phone): void
    {
        $stmt = $this->db->prepare(
            'UPDATE users
             SET full_name = :full_name, email = :email, phone = :phone
             WHERE user_id = :user_id'
        );
        $stmt->execute([
            ':full_name' => $fullName,
            ':email' => $email,
            ':phone' => $phone,
            ':user_id' => $userId,
        ]);
    }

    public function updatePassword(int $userId, string $plain): void
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET password_hash = :password_hash WHERE user_id = :user_id'
        );
        $stmt->execute([
            ':password_hash' => $this->hashPassword($plain),
            ':user_id' => $userId,
        ]);
    }

    public function updateAccountStatus(int $userId, string $status): void
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET account_status = :account_status WHERE user_id = :user_id'
        );
        $stmt->execute([
            ':account_status' => $status,
            ':user_id' => $userId,
        ]);
    }

    public function delete(int $userId): void
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $userId]);
    }

    public function passwordHash(int $userId): ?string
    {
        $stmt = $this->db->prepare('SELECT password_hash FROM users WHERE user_id = :user_id LIMIT 1');
        $stmt->execute([':user_id' => $userId]);
        $hash = $stmt->fetchColumn();

        return $hash === false ? null : (string) $hash;
    }

    public function changePassword(int $userId, string $current, string $next): ?string
    {
        $hash = $this->passwordHash($userId);
        if ($hash === null || !$this->verifyPassword($current, $hash)) {
            return 'The current password is incorrect.';
        }
        $errors = validatePassword($next);
        if ($errors !== []) {
            return $errors[0];
        }
        if ($this->verifyPassword($next, $hash)) {
            return 'Choose a different password from the current one.';
        }
        $this->updatePassword($userId, $next);

        return null;
    }

    public function customerCity(int $userId): string
    {
        $stmt = $this->db->prepare('SELECT address FROM customers WHERE user_id = :user_id LIMIT 1');
        $stmt->execute([':user_id' => $userId]);
        $city = $stmt->fetchColumn();

        return $city === false || $city === null ? '' : (string) $city;
    }

    public function saveCustomerCity(int $userId, string $city): void
    {
        $city = trim($city);
        $stmt = $this->db->prepare('SELECT customer_id FROM customers WHERE user_id = :user_id LIMIT 1');
        $stmt->execute([':user_id' => $userId]);
        if ($stmt->fetchColumn() === false) {
            $this->createCustomerProfile($userId, 'Sri Lanka', $city);

            return;
        }
        $update = $this->db->prepare('UPDATE customers SET address = :address WHERE user_id = :user_id');
        $update->execute([
            ':address' => $city,
            ':user_id' => $userId,
        ]);
    }

    /**
     * Create a reset token. The caller must send it to the returned email and
     * must not show it to the person who asked. Returns null if there is no
     * active account, or if a token was already issued in the last minute.
     */
    public function issuePasswordReset(string $identity): ?array
    {
        $this->ensureResetTable();
        $identity = trim($identity);
        if (str_contains($identity, '@')) {
            $user = $this->findByEmail(strtolower($identity));
        } else {
            $phone = preg_replace('/[\s\-]/', '', $identity) ?? '';
            $user = $this->findByPhone($phone);
        }
        if ($user === null || ($user['account_status'] ?? '') !== 'ACTIVE') {
            return null;
        }

        $recent = $this->db->prepare(
            'SELECT COUNT(*) FROM password_resets
             WHERE user_id = :user_id AND expires_at > DATE_ADD(NOW(), INTERVAL 29 MINUTE)'
        );
        $recent->execute([':user_id' => (int) $user['user_id']]);
        if ((int) $recent->fetchColumn() > 0) {
            return null;
        }

        $clear = $this->db->prepare('DELETE FROM password_resets WHERE user_id = :user_id');
        $clear->execute([':user_id' => (int) $user['user_id']]);
        $token = bin2hex(random_bytes(32));
        $insert = $this->db->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL 30 MINUTE))'
        );
        $insert->execute([
            ':user_id' => (int) $user['user_id'],
            ':token_hash' => hash('sha256', $token),
        ]);

        return ['email' => (string) $user['email'], 'token' => $token];
    }

    public function resetPassword(string $token, string $password): ?string
    {
        $this->ensureResetTable();
        $errors = validatePassword($password);
        if ($errors !== []) {
            return $errors[0];
        }
        $this->db->beginTransaction();
        try {
            // MySQL wrote expires_at, so MySQL checks it. PHP may use another timezone.
            $stmt = $this->db->prepare(
                'SELECT user_id
                 FROM password_resets
                 WHERE token_hash = :token_hash AND expires_at > NOW()
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([':token_hash' => hash('sha256', $token)]);
            $userId = $stmt->fetchColumn();
            if ($userId === false) {
                $this->db->rollBack();
                return 'This reset link is no longer valid.';
            }
            $this->updatePassword((int) $userId, $password);
            $clear = $this->db->prepare('DELETE FROM password_resets WHERE user_id = :user_id');
            $clear->execute([':user_id' => (int) $userId]);
            $this->db->commit();

            return null;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function resetTokenValid(string $token): bool
    {
        if ($token === '') {
            return false;
        }
        $this->ensureResetTable();
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM password_resets WHERE token_hash = :token_hash AND expires_at > NOW()'
        );
        $stmt->execute([':token_hash' => hash('sha256', $token)]);

        return (int) $stmt->fetchColumn() > 0;
    }

    private function ensureResetTable(): void
    {
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS password_resets (
                reset_id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                token_hash CHAR(64) NOT NULL UNIQUE,
                expires_at DATETIME NOT NULL,
                FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
            ) ENGINE=InnoDB'
        );
    }
}
