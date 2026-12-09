<?php

require_once __DIR__ . '/../config/database.php';

class MaintenanceRecord
{
    public const DUE_DAYS = 14;
    public const DUE_KM = 500;

    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function all(?int $vehicleId = null, ?string $from = null, ?string $to = null): array
    {
        $sql = 'SELECT m.*, v.registration_number, v.make, v.model, v.vehicle_type,
                       v.current_odometer, v.status AS vehicle_status
                FROM maintenance_records m
                INNER JOIN vehicles v ON v.vehicle_id = m.vehicle_id';
        $where = [];
        $params = [];
        if ($vehicleId !== null) {
            $where[] = 'm.vehicle_id = :vehicle_id';
            $params[':vehicle_id'] = $vehicleId;
        }
        if ($from !== null) {
            $where[] = 'm.service_date >= :from_date';
            $params[':from_date'] = $from;
        }
        if ($to !== null) {
            $where[] = 'm.service_date <= :to_date';
            $params[':to_date'] = $to;
        }
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY m.service_date DESC, m.maintenance_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, v.registration_number, v.make, v.model, v.vehicle_type,
                    v.current_odometer, v.status AS vehicle_status
             FROM maintenance_records m
             INNER JOIN vehicles v ON v.vehicle_id = m.vehicle_id
             WHERE m.maintenance_id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function latestByVehicle(): array
    {
        $stmt = $this->db->query(
            'SELECT m.*
             FROM maintenance_records m
             INNER JOIN (
                SELECT vehicle_id, MAX(maintenance_id) AS maintenance_id
                FROM maintenance_records
                GROUP BY vehicle_id
             ) latest ON latest.maintenance_id = m.maintenance_id'
        );
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['vehicle_id']] = $row;
        }

        return $map;
    }

    public function latestByType(): array
    {
        $stmt = $this->db->query(
            'SELECT m.*
             FROM maintenance_records m
             INNER JOIN (
                SELECT vehicle_id, maintenance_type, MAX(maintenance_id) AS maintenance_id
                FROM maintenance_records
                GROUP BY vehicle_id, maintenance_type
             ) latest ON latest.maintenance_id = m.maintenance_id'
        );
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['vehicle_id'] . "\n" . (string) $row['maintenance_type']] = $row;
        }

        return $map;
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM maintenance_records')->fetchColumn();
    }

    public function validate(array $input, ?array $vehicle): array
    {
        $errors = [];
        $type = trim((string) ($input['maintenance_type'] ?? ''));
        $serviceDate = trim((string) ($input['service_date'] ?? ''));
        $nextDate = trim((string) ($input['next_service_date'] ?? ''));
        $mileage = self::reading($input['mileage'] ?? '');
        $nextMileageRaw = trim((string) ($input['next_service_mileage'] ?? ''));
        $nextMileage = $nextMileageRaw === '' ? null : self::reading($nextMileageRaw);
        $remarks = trim((string) ($input['remarks'] ?? ''));
        $requested = trim((string) ($input['vehicle_status'] ?? ''));

        if ($vehicle === null) {
            $errors['vehicle_id'] = 'Choose a vehicle from the fleet.';
        }
        if (strlen($type) < 2 || strlen($type) > 100) {
            $errors['maintenance_type'] = 'Enter the service, such as oil service or brake check.';
        }
        if (!self::validDate($serviceDate) || $serviceDate > date('Y-m-d')) {
            $errors['service_date'] = 'Enter a service date that is today or earlier.';
        }
        if ($mileage === null) {
            $errors['mileage'] = 'Enter the mileage in kilometres.';
        } elseif ($vehicle !== null && round($mileage, 1) < round((float) $vehicle['current_odometer'], 1)) {
            $errors['mileage'] = 'The mileage cannot be lower than the vehicle mileage of ' . self::kmText((float) $vehicle['current_odometer']) . ' km.';
        }
        if ($nextDate !== '' && !self::validDate($nextDate)) {
            $errors['next_service_date'] = 'Enter a valid next service date.';
        } elseif ($nextDate !== '' && self::validDate($serviceDate) && $nextDate <= $serviceDate) {
            $errors['next_service_date'] = 'The next service date must be after this service date.';
        }
        if ($nextMileageRaw !== '' && $nextMileage === null) {
            $errors['next_service_mileage'] = 'Enter the next service mileage in kilometres.';
        } elseif ($mileage !== null && $nextMileage !== null && $nextMileage <= $mileage) {
            $errors['next_service_mileage'] = 'The next service mileage must be higher than this reading.';
        }
        if (strlen($remarks) > 1000) {
            $errors['remarks'] = 'Remarks must be 1000 characters or fewer.';
        }
        if ($vehicle !== null && $requested !== '' && $requested !== (string) $vehicle['status']) {
            if (!in_array($requested, ['AVAILABLE', 'MAINTENANCE'], true)) {
                $errors['vehicle_status'] = 'Choose a vehicle status.';
            } elseif ((string) $vehicle['status'] === 'ASSIGNED') {
                $errors['vehicle_status'] = 'This vehicle is on a trip. Finish the trip before changing its maintenance status.';
            } elseif ((string) $vehicle['status'] === 'INACTIVE') {
                $errors['vehicle_status'] = 'This vehicle is inactive. A transport officer manages that status.';
            }
        }

        return $errors;
    }

    public function create(array $input): int
    {
        return $this->save(null, $input);
    }

    public function update(int $id, array $input): void
    {
        $this->save($id, $input);
    }

    public function due(array $vehicles, array $latest): array
    {
        $rows = [];
        foreach ($vehicles as $vehicle) {
            $record = $latest[(int) $vehicle['vehicle_id']] ?? null;
            $shown = self::displayStatus($vehicle, $record);
            $inShop = (string) $vehicle['status'] === 'MAINTENANCE';
            if (!$inShop && !in_array($shown['code'], ['DUE_SOON', 'OVERDUE'], true)) {
                continue;
            }
            $rows[] = [
                'vehicle' => $vehicle,
                'record' => $record,
                'attention' => $shown,
            ];
        }
        usort($rows, static function (array $a, array $b): int {
            return ($a['attention']['days'] ?? 9999) <=> ($b['attention']['days'] ?? 9999);
        });

        return $rows;
    }

    public static function attention(array $vehicle, ?array $record): array
    {
        if ($record === null || ($record['next_service_date'] === null && $record['next_service_mileage'] === null)) {
            return ['code' => 'OK', 'label' => 'OK', 'days' => null];
        }

        $today = new DateTimeImmutable('today');
        $days = null;
        $dateDue = false;
        $dateSoon = false;
        if (!empty($record['next_service_date'])) {
            $next = new DateTimeImmutable((string) $record['next_service_date']);
            $days = (int) $today->diff($next)->format('%r%a');
            $dateDue = $days < 0;
            $dateSoon = $days <= self::DUE_DAYS;
        }

        $kmDue = false;
        $kmSoon = false;
        if ($record['next_service_mileage'] !== null) {
            $remaining = (float) $record['next_service_mileage'] - (float) $vehicle['current_odometer'];
            $kmDue = $remaining <= 0;
            $kmSoon = $remaining <= self::DUE_KM;
        }

        if ($dateDue || $kmDue) {
            return ['code' => 'OVERDUE', 'label' => 'Overdue', 'days' => $days];
        }
        if ($dateSoon || $kmSoon) {
            return ['code' => 'DUE_SOON', 'label' => 'Due Soon', 'days' => $days];
        }

        return ['code' => 'OK', 'label' => 'OK', 'days' => $days];
    }

    public static function displayStatus(array $vehicle, ?array $record): array
    {
        $attention = self::attention($vehicle, $record);
        $status = (string) ($vehicle['status'] ?? $vehicle['vehicle_status'] ?? '');
        if ($status === 'MAINTENANCE' && $attention['code'] === 'OK') {
            $attention['code'] = 'MAINTENANCE';
            $attention['label'] = 'In Maintenance';
        }

        return $attention;
    }

    public static function reference(int $id): string
    {
        return 'M' . str_pad((string) $id, 3, '0', STR_PAD_LEFT);
    }

    public static function vehicleName(array $vehicle): string
    {
        $make = trim((string) ($vehicle['make'] ?? ''));
        $model = trim((string) ($vehicle['model'] ?? ''));
        $name = $make !== '' && str_starts_with(strtolower($model), strtolower($make))
            ? $model
            : trim($make . ' ' . $model);

        return $name . ' · ' . (string) $vehicle['registration_number'];
    }

    public static function modelLabel(array $vehicle): string
    {
        $name = self::vehicleName($vehicle);
        $suffix = ' · ' . (string) $vehicle['registration_number'];

        return str_ends_with($name, $suffix) ? substr($name, 0, -strlen($suffix)) : $name;
    }

    private function save(?int $id, array $input): int
    {
        $this->db->beginTransaction();
        try {
            $vehicle = $this->lockVehicle((int) ($input['vehicle_id'] ?? 0));
            if ($vehicle === null) {
                throw new RuntimeException('That vehicle could not be found.');
            }
            if ($this->validate($input, $vehicle) !== []) {
                throw new RuntimeException('The maintenance record is not valid.');
            }

            $values = [
                ':vehicle_id' => (int) $vehicle['vehicle_id'],
                ':maintenance_type' => trim((string) $input['maintenance_type']),
                ':service_date' => trim((string) $input['service_date']),
                ':mileage' => self::reading($input['mileage']),
                ':next_service_date' => trim((string) ($input['next_service_date'] ?? '')) ?: null,
                ':next_service_mileage' => trim((string) ($input['next_service_mileage'] ?? '')) === ''
                    ? null
                    : self::reading($input['next_service_mileage']),
                ':remarks' => trim((string) ($input['remarks'] ?? '')) ?: null,
            ];

            if ($id === null) {
                $stmt = $this->db->prepare(
                    'INSERT INTO maintenance_records (
                        vehicle_id, maintenance_type, service_date, mileage,
                        next_service_date, next_service_mileage, remarks
                     ) VALUES (
                        :vehicle_id, :maintenance_type, :service_date, :mileage,
                        :next_service_date, :next_service_mileage, :remarks
                     )'
                );
                $stmt->execute($values);
                $id = (int) $this->db->lastInsertId();
            } else {
                $values[':maintenance_id'] = $id;
                $stmt = $this->db->prepare(
                    'UPDATE maintenance_records SET
                        vehicle_id = :vehicle_id,
                        maintenance_type = :maintenance_type,
                        service_date = :service_date,
                        mileage = :mileage,
                        next_service_date = :next_service_date,
                        next_service_mileage = :next_service_mileage,
                        remarks = :remarks
                     WHERE maintenance_id = :maintenance_id'
                );
                $stmt->execute($values);
            }

            $this->raiseOdometer((int) $vehicle['vehicle_id'], (float) $values[':mileage']);
            $requested = trim((string) ($input['vehicle_status'] ?? ''));
            if ($requested !== '' && $requested !== (string) $vehicle['status']) {
                $this->db->prepare('UPDATE vehicles SET status = :status WHERE vehicle_id = :id')
                    ->execute([':status' => $requested, ':id' => $vehicle['vehicle_id']]);
            }
            $this->db->commit();

            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function lockVehicle(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM vehicles WHERE vehicle_id = :id LIMIT 1 FOR UPDATE');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    private function raiseOdometer(int $vehicleId, float $mileage): void
    {
        $this->db->prepare(
            'UPDATE vehicles
             SET current_odometer = :mileage
             WHERE vehicle_id = :id AND current_odometer < :limit_mileage'
        )->execute([
            ':mileage' => $mileage,
            ':id' => $vehicleId,
            ':limit_mileage' => $mileage,
        ]);
    }

    private static function kmText(float $km): string
    {
        $text = number_format(round($km, 1), 1, '.', '');

        return str_ends_with($text, '.0') ? substr($text, 0, -2) : $text;
    }

    private static function reading(mixed $value): ?float
    {
        $text = str_replace(',', '', trim((string) $value));
        if (!preg_match('/^\d+(\.\d)?$/', $text)) {
            return null;
        }
        $number = (float) $text;
        if ($number > 9999999) {
            return null;
        }

        return $number;
    }

    private static function validDate(string $value): bool
    {
        $date = DateTime::createFromFormat('Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
