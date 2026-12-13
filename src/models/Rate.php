<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Vehicle.php';

class Rate
{
    private PDO $db;

    public const DEFAULTS = [
        'Car' => 85,
        'SUV' => 120,
        'Van' => 160,
        'Minibus' => 200,
        'Bus' => 250,
    ];

    public const SEATS = [
        'Car' => 4,
        'SUV' => 6,
        'Van' => 10,
        'Minibus' => 18,
        'Bus' => 40,
    ];

    private static bool $seatsReady = false;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? getDB();
        if ($db !== null) {
            self::$seatsReady = false;
        }
    }

    public static function typeForLabel(string $label): string
    {
        if ($label === 'Sedan') {
            return 'Car';
        }

        return in_array($label, Vehicle::TYPES, true) ? $label : 'Car';
    }

    public static function typeForCatalog(string $catalogId): string
    {
        $slug = strtolower(trim($catalogId));
        $aliases = [
            'car' => 'Car',
            'sedan' => 'Car',
            'corolla' => 'Car',
            'suv' => 'SUV',
            'rav4' => 'SUV',
            'van' => 'Van',
            'staria' => 'Van',
            'bus' => 'Bus',
            'minibus' => 'Minibus',
        ];
        if (isset($aliases[$slug])) {
            return $aliases[$slug];
        }
        foreach (Vehicle::TYPES as $type) {
            if (strcasecmp($slug, $type) === 0) {
                return $type;
            }
        }

        return 'Car';
    }

    public function catalog(): array
    {
        $cards = [];
        foreach ($this->all() as $row) {
            $type = (string) $row['vehicle_type'];
            $cards[] = [
                'id' => strtolower($type),
                'name' => $type,
                'type' => $type,
                'seats' => (int) $row['seats'],
                'rate' => (float) $row['rate_per_km'],
            ];
        }

        return $cards;
    }

    public function all(): array
    {
        $stored = [];
        if ($this->tableExists()) {
            $this->ensureSeats();
            $rows = $this->db->query('SELECT vehicle_type, rate_per_km, seats, updated_at FROM vehicle_rates')->fetchAll();
            foreach ($rows as $row) {
                $stored[$row['vehicle_type']] = $row;
            }
        }
        $ordered = [];
        foreach (Vehicle::TYPES as $type) {
            $ordered[] = $stored[$type] ?? $this->fallback($type);
        }

        return $ordered;
    }

    public function forType(string $type): array
    {
        if (!isset(self::DEFAULTS[$type])) {
            $type = 'Car';
        }
        if ($this->tableExists()) {
            $this->ensureSeats();
            $stmt = $this->db->prepare('SELECT vehicle_type, rate_per_km, seats, updated_at FROM vehicle_rates WHERE vehicle_type = ? LIMIT 1');
            $stmt->execute([$type]);
            $row = $stmt->fetch();
            if ($row) {
                return $row;
            }
        }

        return $this->fallback($type);
    }

    public function save(array $rates, array $seats): array
    {
        $errors = [];
        $cleanRates = [];
        $cleanSeats = [];
        foreach (Vehicle::TYPES as $type) {
            $raw = trim((string) ($rates[$type] ?? ''));
            if (!preg_match('/^\d+(\.\d{1,2})?$/', $raw)) {
                $errors[$type] = 'Enter the rate in rupees, with up to 2 decimal places.';
            } else {
                $value = round((float) $raw, 2);
                if ($value > 100000) {
                    $errors[$type] = 'Enter a rate from 0 to 100000.';
                } else {
                    $cleanRates[$type] = number_format($value, 2, '.', '');
                }
            }
            $seatRaw = trim((string) ($seats[$type] ?? ''));
            if (!preg_match('/^\d+$/', $seatRaw) || (int) $seatRaw < 1 || (int) $seatRaw > 60) {
                $errors[$type . '_seats'] = 'Enter a seat count from 1 to 60.';
            } else {
                $cleanSeats[$type] = (int) $seatRaw;
            }
        }
        if ($errors !== []) {
            return $errors;
        }

        $this->createTable();
        $this->ensureSeats();
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO vehicle_rates (vehicle_type, rate_per_km, seats) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE rate_per_km = ?, seats = ?'
            );
            foreach (Vehicle::TYPES as $type) {
                $stmt->execute([$type, $cleanRates[$type], $cleanSeats[$type], $cleanRates[$type], $cleanSeats[$type]]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return [];
    }

    public function quote(string $catalogId, string $pickup, string $destination, ?float $shownKm = null, ?string $fareType = null): ?array
    {
        require_once __DIR__ . '/../helpers/maps.php';
        startSession();

        $pickup = trim($pickup);
        $destination = trim($destination);
        $type = in_array((string) $fareType, Vehicle::TYPES, true) ? (string) $fareType : self::typeForCatalog($catalogId);
        $key = strtolower($pickup) . "\n" . strtolower($destination);
        $cached = $_SESSION['fare_km'][$key] ?? null;
        $measured = null;
        if (is_array($cached) && (int) ($cached['at'] ?? 0) > time() - 600 && isset($cached['km'])) {
            $measured = (float) $cached['km'];
        }
        if ($measured === null) {
            $measured = maps_driving_km($pickup, $destination);
            if ($measured !== null) {
                $_SESSION['fare_km'][$key] = ['at' => time(), 'km' => $measured];
            }
        }

        $km = $measured;
        if ($shownKm !== null && $shownKm >= 0.1 && $shownKm <= 1500) {
            $shownKm = round($shownKm, 1);
            if ($measured === null || abs($shownKm - $measured) <= max(5, $measured * 0.08)) {
                $km = $shownKm;
            }
        }
        if ($km === null) {
            return null;
        }

        $rate = round((float) $this->forType($type)['rate_per_km'], 2);

        return [
            'vehicle_type' => $type,
            'rate_per_km' => $rate,
            'distance_km' => $km,
            'total_amount' => round($km * $rate, 2),
        ];
    }

    private function tableExists(): bool
    {
        $stmt = $this->db->query("SHOW TABLES LIKE 'vehicle_rates'");

        return $stmt->fetchColumn() !== false;
    }

    private function createTable(): void
    {
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS vehicle_rates (
                vehicle_type VARCHAR(50) PRIMARY KEY,
                rate_per_km DECIMAL(10,2) NOT NULL,
                seats INT NOT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CHECK (rate_per_km >= 0),
                CHECK (seats > 0)
            ) ENGINE=InnoDB'
        );
    }

    private function ensureSeats(): void
    {
        if (self::$seatsReady || !$this->tableExists()) {
            return;
        }
        $present = $this->db->query(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vehicle_rates'"
        )->fetchAll(PDO::FETCH_COLUMN);
        $present = array_map(static fn (mixed $name): string => strtolower((string) $name), $present);
        if (!in_array('seats', $present, true)) {
            $this->db->exec('ALTER TABLE vehicle_rates ADD COLUMN seats INT NULL');
        }
        $stmt = $this->db->prepare('UPDATE vehicle_rates SET seats = ? WHERE vehicle_type = ? AND seats IS NULL');
        foreach (self::SEATS as $type => $seats) {
            $stmt->execute([$seats, $type]);
        }
        self::$seatsReady = true;
    }

    private function fallback(string $type): array
    {
        return [
            'vehicle_type' => $type,
            'rate_per_km' => self::DEFAULTS[$type],
            'seats' => self::SEATS[$type],
            'updated_at' => null,
        ];
    }
}
