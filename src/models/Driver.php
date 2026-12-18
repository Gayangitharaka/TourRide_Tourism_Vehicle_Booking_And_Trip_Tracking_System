<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/validation.php';
require_once __DIR__ . '/../helpers/uploads.php';
require_once __DIR__ . '/User.php';

class Driver
{
    private PDO $db;
    private User $users;

    public const STATUSES = [
        'AVAILABLE' => 'Available',
        'ASSIGNED' => 'On Trip',
        'UNAVAILABLE' => 'Unavailable',
    ];

    public const FILES = [
        'nic_front' => ['column' => 'nic_front_path', 'label' => 'NIC (Front Side)'],
        'nic_back' => ['column' => 'nic_back_path', 'label' => 'NIC (Back Side)'],
        'license_front' => ['column' => 'license_front_path', 'label' => 'Driving Licence (Front Side)'],
        'license_back' => ['column' => 'license_back_path', 'label' => 'Driving Licence (Back Side)'],
        'driver_photo' => ['column' => 'driver_photo_path', 'label' => 'Driver Photo'],
    ];

    public function __construct()
    {
        $this->db = getDB();
        $this->users = new User();
    }

    public function all(?string $statusLabel = null): array
    {
        $sql = 'SELECT d.*, u.full_name, u.email, u.phone, u.account_status
                FROM drivers d
                INNER JOIN users u ON u.user_id = d.user_id';
        $params = [];
        $code = self::statusCode($statusLabel);
        if ($code !== null) {
            $sql .= ' WHERE d.availability_status = :status';
            $params[':status'] = $code;
        }
        $sql .= ' ORDER BY d.driver_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, u.full_name, u.email, u.phone, u.account_status
             FROM drivers d
             INNER JOIN users u ON u.user_id = d.user_id
             WHERE d.driver_id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function findByUserId(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, u.full_name, u.email, u.phone, u.account_status
             FROM drivers d
             INNER JOIN users u ON u.user_id = d.user_id
             WHERE d.user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute([':user_id' => $userId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function saveOwn(int $userId, array $input): array
    {
        $current = $this->findByUserId($userId);
        if ($current === null) {
            return ['general' => 'Your driver profile could not be found.'];
        }

        $name = trim((string) ($input['full_name'] ?? ''));
        $phone = preg_replace('/[\s\-]/', '', trim((string) ($input['phone'] ?? ''))) ?? '';
        $license = strtoupper(trim((string) ($input['license_number'] ?? '')));
        $expiry = trim((string) ($input['license_expiry_date'] ?? ''));
        $errors = [];
        if (!validateName($name)) {
            $errors['full_name'] = 'Name must be at least 3 letters.';
        }
        if (!validatePhone($phone)) {
            $errors['phone'] = 'Enter a valid Sri Lanka phone number (+94XXXXXXXXX or 0XXXXXXXXX).';
        } elseif ($this->users->phoneTaken($phone, $userId)) {
            $errors['phone'] = 'This phone number is already registered.';
        }
        if (!preg_match('/^[A-Z0-9\-]{4,20}$/', $license)) {
            $errors['license_number'] = 'Enter the driving licence number.';
        } elseif ($this->taken('license_number', $license, (int) $current['driver_id'])) {
            $errors['license_number'] = 'This licence number is already registered.';
        }
        if (!self::validDate($expiry)) {
            $errors['license_expiry_date'] = 'Enter the licence expiry date.';
        }
        if ($errors !== []) {
            return $errors;
        }

        $this->db->beginTransaction();
        try {
            $this->users->updateProfile($userId, $name, (string) $current['email'], $phone);
            $stmt = $this->db->prepare(
                'UPDATE drivers
                 SET license_number = :license_number, license_expiry_date = :license_expiry_date
                 WHERE driver_id = :driver_id'
            );
            $stmt->execute([
                ':license_number' => $license,
                ':license_expiry_date' => $expiry,
                ':driver_id' => (int) $current['driver_id'],
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return [];
    }

    public function validate(array $input, bool $creating, ?array $current = null): array
    {
        $errors = [];
        $name = trim((string) ($input['full_name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $phone = preg_replace('/[\s\-]/', '', trim((string) ($input['phone'] ?? ''))) ?? '';
        $nic = strtoupper(trim((string) ($input['nic_number'] ?? '')));
        $license = strtoupper(trim((string) ($input['license_number'] ?? '')));
        $expiry = trim((string) ($input['license_expiry_date'] ?? ''));
        $status = trim((string) ($input['availability_status'] ?? ''));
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
        if (!preg_match('/^(?:\d{9}[VX]|\d{12})$/', $nic)) {
            $errors['nic_number'] = 'Enter a valid NIC (9 digits plus V/X, or 12 digits).';
        } elseif ($this->taken('nic_number', $nic, $current['driver_id'] ?? null)) {
            $errors['nic_number'] = 'This NIC is already registered to a driver.';
        }
        if (!preg_match('/^[A-Z0-9\-]{4,20}$/', $license)) {
            $errors['license_number'] = 'Enter the driving licence number.';
        } elseif ($this->taken('license_number', $license, $current['driver_id'] ?? null)) {
            $errors['license_number'] = 'This licence number is already registered.';
        }
        if (!self::validDate($expiry)) {
            $errors['license_expiry_date'] = 'Enter the licence expiry date.';
        }
        if (!isset(self::STATUSES[$status])) {
            $errors['availability_status'] = 'Choose a status.';
        }
        if ($creating || $password !== '') {
            $passwordErrors = validatePassword($password);
            if ($passwordErrors !== []) {
                $errors['password'] = $passwordErrors[0];
            }
        }

        return $errors;
    }

    public function create(array $input, array $files): int
    {
        $this->db->beginTransaction();
        try {
            $userId = $this->users->create([
                'full_name' => trim((string) $input['full_name']),
                'email' => strtolower(trim((string) $input['email'])),
                'phone' => preg_replace('/[\s\-]/', '', trim((string) $input['phone'])),
                'password' => (string) $input['password'],
                'role' => ROLE_DRIVER,
            ]);

            $stmt = $this->db->prepare(
                'INSERT INTO drivers (
                    user_id, nic_number, address, license_number, license_expiry_date,
                    nic_front_path, nic_back_path, license_front_path, license_back_path,
                    driver_photo_path, availability_status
                 ) VALUES (
                    :user_id, :nic_number, :address, :license_number, :license_expiry_date,
                    :nic_front_path, :nic_back_path, :license_front_path, :license_back_path,
                    :driver_photo_path, :availability_status
                 )'
            );
            $stmt->execute($this->values($input, $files, $userId));
            $id = (int) $this->db->lastInsertId();
            $this->db->commit();

            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            foreach ($files as $path) {
                remove_upload($path);
            }
            throw $e;
        }
    }

    public function update(int $id, array $input, array $files): void
    {
        $current = $this->find($id);
        if ($current === null) {
            throw new RuntimeException('That driver could not be found.');
        }

        $this->db->beginTransaction();
        try {
            $this->users->updateProfile(
                (int) $current['user_id'],
                trim((string) $input['full_name']),
                strtolower(trim((string) $input['email'])),
                preg_replace('/[\s\-]/', '', trim((string) $input['phone']))
            );
            if (trim((string) ($input['password'] ?? '')) !== '') {
                $this->users->updatePassword((int) $current['user_id'], (string) $input['password']);
            }

            $stored = [];
            foreach (self::FILES as $key => $meta) {
                $stored[$key] = $files[$key] ?? $current[$meta['column']];
            }

            $stmt = $this->db->prepare(
                'UPDATE drivers SET
                    nic_number = :nic_number,
                    address = :address,
                    license_number = :license_number,
                    license_expiry_date = :license_expiry_date,
                    nic_front_path = :nic_front_path,
                    nic_back_path = :nic_back_path,
                    license_front_path = :license_front_path,
                    license_back_path = :license_back_path,
                    driver_photo_path = :driver_photo_path,
                    availability_status = :availability_status
                 WHERE driver_id = :driver_id'
            );
            $values = $this->values($input, $stored, (int) $current['user_id']);
            $values[':driver_id'] = $id;
            unset($values[':user_id']);
            $stmt->execute($values);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            foreach ($files as $path) {
                remove_upload($path);
            }
            throw $e;
        }

        foreach (self::FILES as $key => $meta) {
            if (isset($files[$key]) && !empty($current[$meta['column']]) && $current[$meta['column']] !== $files[$key]) {
                remove_upload($current[$meta['column']]);
            }
        }
    }

    public function delete(int $id): ?string
    {
        $driver = $this->find($id);
        if ($driver === null) {
            return 'That driver could not be found.';
        }

        $trips = $this->db->prepare('SELECT COUNT(*) FROM trips WHERE driver_id = :id');
        $trips->execute([':id' => $id]);
        if ((int) $trips->fetchColumn() > 0) {
            return 'This driver is assigned to a trip, so the record cannot be deleted. Set the status to Unavailable instead.';
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('DELETE FROM drivers WHERE driver_id = :id');
            $stmt->execute([':id' => $id]);
            $this->users->delete((int) $driver['user_id']);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        foreach (self::FILES as $meta) {
            remove_upload($driver[$meta['column']] ?? null);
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

    private function taken(string $column, string $value, ?int $exceptId): bool
    {
        if (!in_array($column, ['nic_number', 'license_number'], true)) {
            return false;
        }
        $sql = "SELECT COUNT(*) FROM drivers WHERE $column = :value";
        $params = [':value' => $value];
        if ($exceptId !== null) {
            $sql .= ' AND driver_id <> :id';
            $params[':id'] = $exceptId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    private function values(array $input, array $files, int $userId): array
    {
        $address = trim((string) ($input['address'] ?? ''));

        return [
            ':user_id' => $userId,
            ':nic_number' => strtoupper(trim((string) $input['nic_number'])),
            ':address' => $address === '' ? null : $address,
            ':license_number' => strtoupper(trim((string) $input['license_number'])),
            ':license_expiry_date' => trim((string) $input['license_expiry_date']),
            ':nic_front_path' => $files['nic_front'] ?? null,
            ':nic_back_path' => $files['nic_back'] ?? null,
            ':license_front_path' => $files['license_front'] ?? null,
            ':license_back_path' => $files['license_back'] ?? null,
            ':driver_photo_path' => $files['driver_photo'] ?? null,
            ':availability_status' => trim((string) $input['availability_status']),
        ];
    }

    private static function validDate(string $value): bool
    {
        $date = DateTime::createFromFormat('Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
