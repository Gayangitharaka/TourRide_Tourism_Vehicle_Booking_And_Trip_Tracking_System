<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/MaintenanceRecord.php';

class ServiceSchedule
{
    private PDO $db;
    private bool $ready = false;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function all(): array
    {
        $this->ensure();

        return $this->db->query(
            'SELECT * FROM service_schedules ORDER BY sort_order, service_name'
        )->fetchAll();
    }

    public function findByName(string $name): ?array
    {
        $this->ensure();
        $stmt = $this->db->prepare(
            'SELECT * FROM service_schedules WHERE service_name = :name LIMIT 1'
        );
        $stmt->execute([':name' => $name]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function upcoming(array $vehicles, array $latestByType): array
    {
        $rows = [];
        foreach ($vehicles as $vehicle) {
            if ((string) ($vehicle['status'] ?? '') === 'INACTIVE') {
                continue;
            }
            $current = (float) $vehicle['current_odometer'];
            foreach ($this->all() as $schedule) {
                if (!$this->appliesTo($schedule, (string) $vehicle['vehicle_type'])) {
                    continue;
                }
                $key = (int) $vehicle['vehicle_id'] . "\n" . (string) $schedule['service_name'];
                $last = $latestByType[$key] ?? null;
                $dueAt = self::nextDueKm(
                    $current,
                    (int) $schedule['interval_km'],
                    $last ? (float) $last['mileage'] : null
                );
                $remaining = round($dueAt - $current, 1);
                $rows[] = [
                    'vehicle' => $vehicle,
                    'schedule' => $schedule,
                    'record' => $last,
                    'due_km' => $dueAt,
                    'remaining' => $remaining,
                    'attention' => self::attention($remaining),
                ];
            }
        }
        usort($rows, static function (array $a, array $b): int {
            return [$a['remaining'], MaintenanceRecord::vehicleName($a['vehicle']), (int) $a['schedule']['sort_order']]
                <=> [$b['remaining'], MaintenanceRecord::vehicleName($b['vehicle']), (int) $b['schedule']['sort_order']];
        });

        return $rows;
    }

    public function fillNextMileage(array &$input): void
    {
        if (trim((string) ($input['next_service_mileage'] ?? '')) !== '') {
            return;
        }
        $schedule = $this->findByName(trim((string) ($input['maintenance_type'] ?? '')));
        if ($schedule === null) {
            return;
        }
        $mileage = self::reading($input['mileage'] ?? '');
        if ($mileage === null) {
            return;
        }
        $input['next_service_mileage'] = self::kmInput($mileage + (float) $schedule['interval_km']);
    }

    public function resolveForm(array $input): array
    {
        if (($input['maintenance_type'] ?? '') === 'Other') {
            $input['maintenance_type'] = trim((string) ($input['other_service'] ?? ''));
        }
        $this->fillNextMileage($input);

        return $input;
    }

    public function initialForm(?array $record, ?array $vehicle, string $requestedService): array
    {
        if ($record !== null) {
            return [
                'vehicle_id' => (string) $record['vehicle_id'],
                'maintenance_type' => $record['maintenance_type'] ?? '',
                'service_date' => $record['service_date'] ?? date('Y-m-d'),
                'mileage' => self::kmInput((float) $record['mileage']),
                'next_service_date' => $record['next_service_date'] ?? '',
                'next_service_mileage' => isset($record['next_service_mileage']) && $record['next_service_mileage'] !== null
                    ? self::kmInput((float) $record['next_service_mileage'])
                    : '',
                'remarks' => $record['remarks'] ?? '',
                'vehicle_status' => '',
            ];
        }

        $input = [
            'vehicle_id' => $vehicle ? (string) $vehicle['vehicle_id'] : '',
            'maintenance_type' => trim($requestedService),
            'service_date' => date('Y-m-d'),
            'mileage' => $vehicle ? self::kmInput((float) $vehicle['current_odometer']) : '',
            'next_service_date' => '',
            'next_service_mileage' => '',
            'remarks' => '',
            'vehicle_status' => '',
        ];
        $this->fillNextMileage($input);

        return $input;
    }

    public static function needsAction(array $row): bool
    {
        return in_array($row['attention']['code'], ['OVERDUE', 'DUE_SOON'], true);
    }

    public static function nextDueKm(float $currentKm, int $intervalKm, ?float $lastKm): float
    {
        if ($intervalKm <= 0) {
            return round($currentKm, 1);
        }
        if ($lastKm !== null) {
            return round($lastKm + $intervalKm, 1);
        }
        $current = (int) round($currentKm);
        if ($current <= 0) {
            return (float) $intervalKm;
        }
        $remainder = $current % $intervalKm;

        return (float) ($remainder === 0 ? $current : $current + ($intervalKm - $remainder));
    }

    public static function attention(float $remaining): array
    {
        if ($remaining < 0) {
            return ['code' => 'OVERDUE', 'label' => 'Overdue'];
        }
        if ($remaining <= MaintenanceRecord::DUE_KM) {
            return ['code' => 'DUE_SOON', 'label' => 'Due Soon'];
        }

        return ['code' => 'UPCOMING', 'label' => 'Upcoming'];
    }

    public static function kmInput(float $km): string
    {
        $text = number_format(round($km, 1), 1, '.', '');

        return str_ends_with($text, '.0') ? substr($text, 0, -2) : $text;
    }

    private function appliesTo(array $schedule, string $vehicleType): bool
    {
        $types = trim((string) ($schedule['vehicle_types'] ?? ''));
        if ($types === '') {
            return true;
        }

        return in_array($vehicleType, array_map('trim', explode(',', $types)), true);
    }

    private static function reading(mixed $value): ?float
    {
        $text = trim((string) $value);
        if ($text === '' || !is_numeric($text)) {
            return null;
        }

        return round((float) $text, 1);
    }

    private function ensure(): void
    {
        if ($this->ready) {
            return;
        }
        if (!$this->tableExists()) {
            $this->createTable();
        }
        $count = (int) $this->db->query('SELECT COUNT(*) FROM service_schedules')->fetchColumn();
        if ($count === 0) {
            $stmt = $this->db->prepare(
                'INSERT INTO service_schedules (service_name, interval_km, details, sort_order, vehicle_types)
                 VALUES (:name, :interval_km, :details, :sort_order, :vehicle_types)'
            );
            foreach (self::defaults() as $row) {
                $stmt->execute([
                    ':name' => $row['service_name'],
                    ':interval_km' => $row['interval_km'],
                    ':details' => $row['details'],
                    ':sort_order' => $row['sort_order'],
                    ':vehicle_types' => $row['vehicle_types'],
                ]);
            }
        }
        $this->ready = true;
    }

    private function tableExists(): bool
    {
        $stmt = $this->db->query("SHOW TABLES LIKE 'service_schedules'");

        return $stmt->fetchColumn() !== false;
    }

    private function createTable(): void
    {
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS service_schedules (
                schedule_id INT AUTO_INCREMENT PRIMARY KEY,
                service_name VARCHAR(100) NOT NULL UNIQUE,
                interval_km INT NOT NULL,
                details VARCHAR(255) NOT NULL DEFAULT \'\',
                sort_order INT NOT NULL DEFAULT 0,
                vehicle_types VARCHAR(100) NULL,
                CHECK (interval_km > 0)
            ) ENGINE=InnoDB'
        );
    }

    private static function defaults(): array
    {
        return [
            ['service_name' => 'Full service', 'interval_km' => 5000, 'details' => 'Engine oil and filter, fluid top-up, and general inspection', 'sort_order' => 10, 'vehicle_types' => null],
            ['service_name' => 'Brake service', 'interval_km' => 5000, 'details' => 'Brake pads, discs, and adjustment', 'sort_order' => 20, 'vehicle_types' => null],
            ['service_name' => 'Physical inspection', 'interval_km' => 10000, 'details' => 'Steering rack, shocks, suspension, tires, alignment, battery, and chassis greasing', 'sort_order' => 30, 'vehicle_types' => null],
            ['service_name' => 'Filter and AC service', 'interval_km' => 10000, 'details' => 'Air filter, cabin filter, fuel filter, and AC check', 'sort_order' => 40, 'vehicle_types' => null],
            ['service_name' => 'Gear oil and fluids', 'interval_km' => 40000, 'details' => 'Gear oil, transmission fluid, differential oil, coolant, power steering fluid, and brake fluid', 'sort_order' => 50, 'vehicle_types' => null],
            ['service_name' => 'Major service', 'interval_km' => 80000, 'details' => 'Timing belt, water pump, clutch inspection, and spark plugs on petrol and hybrid vehicles', 'sort_order' => 60, 'vehicle_types' => null],
        ];
    }
}
