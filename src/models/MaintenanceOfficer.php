<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/validation.php';
require_once __DIR__ . '/User.php';

class MaintenanceOfficer
{
    private PDO $db;
    private User $users;

    public const STATUSES = [
        'ACTIVE' => 'Active',
        'INACTIVE' => 'Inactive',
    ];

    public function __construct()
    {
        $this->db = getDB();
        $this->users = new User();
    }

    public function all(?string $statusLabel = null): array
    {
        $sql = 'SELECT m.maintenance_officer_id, m.user_id, u.full_name, u.email, u.phone, u.account_status
                FROM maintenance_officers m
                INNER JOIN users u ON u.user_id = m.user_id';
        $params = [];
        $code = self::statusCode($statusLabel);
        if ($code !== null) {
            $sql .= ' WHERE u.account_status = :status';
            $params[':status'] = $code;
        }
        $sql .= ' ORDER BY m.maintenance_officer_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT m.maintenance_officer_id, m.user_id, u.full_name, u.email, u.phone, u.account_status
             FROM maintenance_officers m
             INNER JOIN users u ON u.user_id = m.user_id
             WHERE m.maintenance_officer_id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function validate(array $input, bool $creating, ?array $current = null): array
    {
        $errors = [];
        $name = trim((string) ($input['full_name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $phone = preg_replace('/[\s\-]/', '', trim((string) ($input['phone'] ?? ''))) ?? '';
        $status = trim((string) ($input['account_status'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $userId = $current['user_id'] ?? null;

        if (!validateName($name)) {
            $errors['full_name'] = 'Name must be at least 3 letters.';
        }
        if (!validateEmail($email)) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif ($this->users->emailTaken($email, $userId)) {
            $errors['email'] = 'This email address is already registered.';
        }
        if (!validatePhone($phone)) {
            $errors['phone'] = 'Enter a valid Sri Lanka phone number (+94XXXXXXXXX or 0XXXXXXXXX).';
        } elseif ($this->users->phoneTaken($phone, $userId)) {
            $errors['phone'] = 'This phone number is already registered.';
        }
        if (!isset(self::STATUSES[$status])) {
            $errors['account_status'] = 'Choose a status.';
        }
        if ($creating || $password !== '') {
            $passwordErrors = validatePassword($password);
            if ($passwordErrors !== []) {
                $errors['password'] = $passwordErrors[0];
            }
        }

        return $errors;
    }

    public function create(array $input): int
    {
        $this->db->beginTransaction();
        try {
            $userId = $this->users->create([
                'full_name' => trim((string) $input['full_name']),
                'email' => strtolower(trim((string) $input['email'])),
                'phone' => preg_replace('/[\s\-]/', '', trim((string) $input['phone'])),
                'password' => (string) $input['password'],
                'role' => ROLE_MAINTENANCE_OFFICER,
                'account_status' => trim((string) $input['account_status']),
            ]);

            $stmt = $this->db->prepare(
                'INSERT INTO maintenance_officers (user_id) VALUES (:user_id)'
            );
            $stmt->execute([':user_id' => $userId]);
            $id = (int) $this->db->lastInsertId();
            $this->db->commit();

            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $id, array $input): void
    {
        $current = $this->find($id);
        if ($current === null) {
            throw new RuntimeException('That maintenance officer could not be found.');
        }

        $this->db->beginTransaction();
        try {
            $userId = (int) $current['user_id'];
            $this->users->updateProfile(
                $userId,
                trim((string) $input['full_name']),
                strtolower(trim((string) $input['email'])),
                preg_replace('/[\s\-]/', '', trim((string) $input['phone']))
            );
            $this->users->updateAccountStatus($userId, trim((string) $input['account_status']));
            if (trim((string) ($input['password'] ?? '')) !== '') {
                $this->users->updatePassword($userId, (string) $input['password']);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function delete(int $id): ?string
    {
        $officer = $this->find($id);
        if ($officer === null) {
            return 'That maintenance officer could not be found.';
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'DELETE FROM maintenance_officers WHERE maintenance_officer_id = :id'
            );
            $stmt->execute([':id' => $id]);
            $this->users->delete((int) $officer['user_id']);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return null;
    }

    public static function statusCode(?string $label): ?string
    {
        if ($label === null || $label === '' || $label === 'All') {
            return null;
        }
        foreach (self::STATUSES as $code => $name) {
            if ($label === $code || strcasecmp($label, $name) === 0) {
                return $code;
            }
        }

        return null;
    }

    public static function label(string $status): string
    {
        return self::STATUSES[$status] ?? $status;
    }
}
