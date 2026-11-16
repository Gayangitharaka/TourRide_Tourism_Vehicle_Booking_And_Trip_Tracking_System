<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/uploads.php';

class Vehicle
{
    private PDO $db;

    public const STATUSES = [
        'AVAILABLE' => 'Available',
        'ASSIGNED' => 'In Service',
        'MAINTENANCE' => 'Maintenance',
        'INACTIVE' => 'Inactive',
    ];

    public const TYPES = ['Car', 'SUV', 'Van', 'Bus', 'Minibus'];
    public const FUELS = ['Petrol', 'Diesel', 'Hybrid'];

    public function __construct()
    {
        $this->db = getDB();
    }

    public function all(?string $statusLabel = null): array
    {
        $sql = 'SELECT * FROM vehicles';
        $params = [];
        $code = self::statusCode($statusLabel);
        if ($code !== null) {
            $sql .= ' WHERE status = :status';
            $params[':status'] = $code;
        }
        $sql .= ' ORDER BY vehicle_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM vehicles WHERE vehicle_id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function countStatus(string $status): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM vehicles WHERE status = :status');
        $stmt->execute([':status' => $status]);

        return (int) $stmt->fetchColumn();
    }

    public function validate(array $input, ?int $exceptId = null): array
    {
        $errors = [];
        $reg = strtoupper(trim((string) ($input['registration_number'] ?? '')));
        $make = trim((string) ($input['make'] ?? ''));
        $model = trim((string) ($input['model'] ?? ''));
        $type = trim((string) ($input['vehicle_type'] ?? ''));
        $fuel = trim((string) ($input['fuel_type'] ?? ''));
        $capacity = trim((string) ($input['capacity'] ?? ''));
        $odometer = str_replace(',', '', trim((string) ($input['current_odometer'] ?? '')));
        $status = trim((string) ($input['status'] ?? ''));
        $year = trim((string) ($input['vehicle_year'] ?? ''));
        $purchased = trim((string) ($input['purchase_date'] ?? ''));

        if ($reg === '' || !preg_match('/^[A-Z0-9][A-Z0-9 \-]{1,28}$/', $reg)) {
            $errors['registration_number'] = 'Enter a registration number such as CBA 1234.';
        } elseif ($this->registrationTaken($reg, $exceptId)) {
            $errors['registration_number'] = 'This registration number is already in the fleet.';
        }

        if (strlen($make) < 2) {
            $errors['make'] = 'Enter the vehicle make.';
        }
        if (strlen($model) < 1) {
            $errors['model'] = 'Enter the vehicle model.';
        }
        if (!in_array($type, self::TYPES, true)) {
            $errors['vehicle_type'] = 'Choose a vehicle type.';
        }
        if (!in_array($fuel, self::FUELS, true)) {
            $errors['fuel_type'] = 'Choose a fuel type.';
        }
        if (!preg_match('/^\d+$/', $capacity) || (int) $capacity < 1 || (int) $capacity > 60) {
            $errors['capacity'] = 'Seating capacity must be between 1 and 60.';
        }
        if (!preg_match('/^\d+(\.\d)?$/', $odometer) || (float) $odometer > 9999999) {
            $errors['current_odometer'] = 'Enter the current mileage in kilometres.';
        }
        if (!isset(self::STATUSES[$status])) {
            $errors['status'] = 'Choose a status.';
        }
        if ($year !== '' && (!preg_match('/^\d{4}$/', $year) || (int) $year < 1990 || (int) $year > (int) date('Y') + 1)) {
            $errors['vehicle_year'] = 'Enter a year from 1990 onward.';
        }
        if ($purchased !== '' && !self::validDate($purchased)) {
            $errors['purchase_date'] = 'Enter a valid purchase date.';
        }

        return $errors;
    }

    public function create(array $input, ?string $imagePath): int
    {
        $values = $this->values($input, $imagePath);
        $stmt = $this->db->prepare(
            'INSERT INTO vehicles (
                registration_number, make, model, vehicle_year, vehicle_type, capacity,
                fuel_type, current_odometer, vehicle_image_path, status, purchase_date, notes
             ) VALUES (
                :registration_number, :make, :model, :vehicle_year, :vehicle_type, :capacity,
                :fuel_type, :current_odometer, :vehicle_image_path, :status, :purchase_date, :notes
             )'
        );
        $stmt->execute($values);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $input, ?string $imagePath): void
    {
        $values = $this->values($input, $imagePath);
        $values[':vehicle_id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE vehicles SET
                registration_number = :registration_number,
                make = :make,
                model = :model,
                vehicle_year = :vehicle_year,
                vehicle_type = :vehicle_type,
                capacity = :capacity,
                fuel_type = :fuel_type,
                current_odometer = :current_odometer,
                vehicle_image_path = :vehicle_image_path,
                status = :status,
                purchase_date = :purchase_date,
                notes = :notes
             WHERE vehicle_id = :vehicle_id'
        );
        $stmt->execute($values);
    }

    public function delete(int $id): ?string
    {
        $vehicle = $this->find($id);
        if ($vehicle === null) {
            return 'That vehicle could not be found.';
        }

        $trips = $this->db->prepare('SELECT COUNT(*) FROM trips WHERE vehicle_id = :id');
        $trips->execute([':id' => $id]);
        $services = $this->db->prepare('SELECT COUNT(*) FROM maintenance_records WHERE vehicle_id = :id');
        $services->execute([':id' => $id]);
        if ((int) $trips->fetchColumn() > 0 || (int) $services->fetchColumn() > 0) {
            return 'This vehicle is used on a trip or maintenance record, so it cannot be deleted. Set the status to Inactive instead.';
        }

        $stmt = $this->db->prepare('DELETE FROM vehicles WHERE vehicle_id = :id');
        $stmt->execute([':id' => $id]);
        remove_upload($vehicle['vehicle_image_path'] ?? null);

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

    private function registrationTaken(string $registration, ?int $exceptId): bool
    {
        $sql = 'SELECT COUNT(*) FROM vehicles WHERE registration_number = :registration';
        $params = [':registration' => $registration];
        if ($exceptId !== null) {
            $sql .= ' AND vehicle_id <> :id';
            $params[':id'] = $exceptId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    private function values(array $input, ?string $imagePath): array
    {
        $year = trim((string) ($input['vehicle_year'] ?? ''));
        $purchased = trim((string) ($input['purchase_date'] ?? ''));
        $notes = trim((string) ($input['notes'] ?? ''));

        return [
            ':registration_number' => strtoupper(trim((string) $input['registration_number'])),
            ':make' => trim((string) $input['make']),
            ':model' => trim((string) $input['model']),
            ':vehicle_year' => $year === '' ? null : (int) $year,
            ':vehicle_type' => trim((string) $input['vehicle_type']),
            ':capacity' => (int) $input['capacity'],
            ':fuel_type' => trim((string) $input['fuel_type']),
            ':current_odometer' => (float) str_replace(',', '', (string) $input['current_odometer']),
            ':vehicle_image_path' => $imagePath,
            ':status' => trim((string) $input['status']),
            ':purchase_date' => $purchased === '' ? null : $purchased,
            ':notes' => $notes === '' ? null : $notes,
        ];
    }

    private static function validDate(string $value): bool
    {
        $date = DateTime::createFromFormat('Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
