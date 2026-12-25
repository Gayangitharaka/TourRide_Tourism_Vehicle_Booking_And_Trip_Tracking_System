<?php
/**
 * Create a transport officer account and, unless told not to, demo data.
 *
 *   php database/seed_demo.php                  officer and demo data
 *   php database/seed_demo.php --officer-only   officer only
 *   php database/seed_demo.php --database=NAME  use another database
 *
 * Set TOURRIDE_DEMO_PASSWORD to choose the password. Otherwise a random one is
 * created and printed once. No password is kept in this file.
 *
 * Existing rows are not changed. Running it again skips what is already there.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/helpers/validation.php';

const OFFICER_EMAIL = 'officer@example.com';
const MAINTENANCE_EMAIL = 'maintenance@example.com';
const CUSTOMERS = [
    ['Nimal Perera', 'customer1@example.com', '0000000011', 'Sri Lanka', 'Colombo'],
    ['Emma Clarke', 'customer2@example.com', '0000000012', 'United Kingdom', 'London'],
    ['Kenji Tanaka', 'customer3@example.com', '0000000013', 'Japan', 'Osaka'],
];
const DRIVERS = [
    ['Demo Driver One', 'driver1@example.com', '0000000021', '000000000001', 'DEMO-0001'],
    ['Demo Driver Two', 'driver2@example.com', '0000000022', '000000000002', 'DEMO-0002'],
    ['Demo Driver Three', 'driver3@example.com', '0000000023', '000000000003', 'DEMO-0003'],
];
// Registration, make, model, type, seats, fuel, odometer.
const VEHICLES = [
    ['DEMO 1001', 'Toyota', 'Axio', 'Car', 4, 'Hybrid', 60000],
    ['DEMO 1002', 'Mitsubishi', 'Montero', 'SUV', 6, 'Diesel', 82000],
    ['DEMO 1003', 'Nissan', 'Caravan', 'Van', 10, 'Diesel', 104000],
];
// Pickup, destination, approximate road distance in km, trip type.
const ROUTES = [
    ['Bandaranaike International Airport', 'Colombo Fort', 35.0, 'Airport Transfer'],
    ['Colombo Fort', 'Kandy', 120.0, 'Day Tour'],
    ['Kandy', 'Nuwara Eliya', 77.0, 'Day Tour'],
    ['Colombo Fort', 'Galle', 125.0, 'Day Tour'],
    ['Bandaranaike International Airport', 'Negombo', 12.0, 'Airport Transfer'],
];

$options = getopt('', ['officer-only', 'database:']);
$database = (string) ($options['database'] ?? DB_NAME);
$password = (string) (getenv('TOURRIDE_DEMO_PASSWORD') ?: 'Tr!' . bin2hex(random_bytes(6)) . 'A1');
if (validatePassword($password) !== []) {
    fwrite(STDERR, 'TOURRIDE_DEMO_PASSWORD: ' . validatePassword($password)[0] . PHP_EOL);
    exit(1);
}

try {
    $db = new PDO('mysql:host=' . DB_HOST . ';dbname=' . $database . ';charset=' . DB_CHARSET, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    fwrite(STDERR, 'Could not open the database: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

$insert = static function (string $table, array $row) use ($db): int {
    $columns = array_keys($row);
    $marks = implode(', ', array_fill(0, count($row), '?'));
    $db->prepare("INSERT INTO $table (" . implode(', ', $columns) . ") VALUES ($marks)")->execute(array_values($row));

    return (int) $db->lastInsertId();
};
$exists = static function (string $email) use ($db): bool {
    $stmt = $db->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
    $stmt->execute([$email]);

    return (int) $stmt->fetchColumn() > 0;
};
$addUser = static function (string $name, string $email, ?string $phone, string $role) use ($insert, $hash): int {
    return $insert('users', [
        'full_name' => $name, 'email' => $email, 'phone' => $phone,
        'password_hash' => $hash, 'role' => $role, 'account_status' => 'ACTIVE',
    ]);
};

$created = [];
$db->beginTransaction();
try {
    if (!$exists(OFFICER_EMAIL)) {
        $insert('transport_officers', [
            'user_id' => $addUser('Transport Officer', OFFICER_EMAIL, '0000000001', 'TRANSPORT_OFFICER'),
        ]);
        $created[] = OFFICER_EMAIL . '  (transport officer)';
    }

    if (!isset($options['officer-only']) && !$exists(CUSTOMERS[0][1])) {
        if (!$exists(MAINTENANCE_EMAIL)) {
            $insert('maintenance_officers', [
                'user_id' => $addUser('Maintenance Officer', MAINTENANCE_EMAIL, '0000000002', 'MAINTENANCE_OFFICER'),
            ]);
            $created[] = MAINTENANCE_EMAIL . '  (maintenance officer)';
        }

        $customers = [];
        foreach (CUSTOMERS as [$name, $email, $phone, $country, $address]) {
            $customers[] = $insert('customers', [
                'user_id' => $addUser($name, $email, $phone, 'CUSTOMER'),
                'country' => $country, 'address' => $address,
            ]);
            $created[] = $email . '  (customer)';
        }

        // Dates come from MySQL so they match what the application compares against.
        $today = new DateTimeImmutable((string) $db->query('SELECT CURDATE()')->fetchColumn());

        $drivers = [];
        foreach (DRIVERS as [$name, $email, $phone, $nic, $licence]) {
            $drivers[] = $insert('drivers', [
                'user_id' => $addUser($name, $email, $phone, 'DRIVER'),
                'nic_number' => $nic, 'license_number' => $licence,
                'license_expiry_date' => $today->modify('+2 years')->format('Y-m-d'),
                'availability_status' => 'AVAILABLE',
            ]);
            $created[] = $email . '  (driver)';
        }

        $vehicles = [];
        $odometer = [];
        foreach (VEHICLES as $i => [$registration, $make, $model, $type, $seats, $fuel, $km]) {
            $vehicles[$i] = $insert('vehicles', [
                'registration_number' => $registration, 'make' => $make, 'model' => $model,
                'vehicle_year' => 2019, 'vehicle_type' => $type, 'capacity' => $seats,
                'fuel_type' => $fuel, 'current_odometer' => $km, 'status' => 'AVAILABLE',
            ]);
            $odometer[$i] = (float) $km;
        }
        $rates = $db->query('SELECT vehicle_type, rate_per_km FROM vehicle_rates')->fetchAll(PDO::FETCH_KEY_PAIR);

        // Add a booking with its payment, and a trip when a vehicle is assigned.
        $addBooking = static function (int $n, int $day, string $status, string $payment) use (
            $insert, $db, $today, $customers, $drivers, $vehicles, $rates, &$odometer
        ): void {
            [$pickup, $destination, $km, $tripType] = ROUTES[$n % count(ROUTES)];
            $slot = $n % count(VEHICLES);
            [, , , $type, $seats] = VEHICLES[$slot];
            $rate = (float) ($rates[$type] ?? 100);
            $amount = round($km * $rate, 2);
            $date = $today->modify(sprintf('%+d days', $day))->format('Y-m-d');
            $made = $today->modify(sprintf('%+d days', min($day - 3, -1)))->format('Y-m-d') . ' 09:00:00';

            $booking = $insert('bookings', [
                'customer_id' => $customers[$n % count($customers)],
                'pickup_location' => $pickup, 'destination' => $destination,
                'booking_date' => $date, 'booking_time' => sprintf('%02d:00:00', 7 + $n % 5),
                'passenger_count' => 1 + $n % $seats, 'trip_type' => $tripType,
                'special_requests' => 'Demo data', 'fare_type' => $type,
                'distance_km' => $km, 'rate_per_km' => $rate, 'total_amount' => $amount,
                'status' => $status, 'created_at' => $made,
            ]);
            $insert('payments', [
                'booking_id' => $booking, 'amount' => $amount, 'payment_method' => 'Demo data',
                'payment_reference' => $payment === 'SUCCESS' ? 'DEMO-' . $booking : null,
                'payment_status' => $payment, 'payment_date' => $payment === 'SUCCESS' ? $made : null,
            ]);
            if (!in_array($status, ['ASSIGNED', 'IN_PROGRESS', 'COMPLETED'], true)) {
                return;
            }

            $trip = ['booking_id' => $booking, 'vehicle_id' => $vehicles[$slot], 'driver_id' => $drivers[$slot], 'trip_status' => $status];
            if ($status !== 'ASSIGNED') {
                $trip['start_time'] = $status === 'COMPLETED'
                    ? $date . sprintf(' %02d:00:00', 7 + $n % 5)
                    : (string) $db->query('SELECT NOW() - INTERVAL 20 MINUTE')->fetchColumn();
                $trip['start_odometer'] = $odometer[$slot];
            }
            if ($status === 'COMPLETED') {
                $odometer[$slot] += $km;
                $trip['end_time'] = $date . sprintf(' %02d:30:00', 10 + $n % 5);
                $trip['end_odometer'] = $odometer[$slot];
                $trip['distance'] = $km;
                $trip['remarks'] = 'Demo data';
            }
            $tripId = $insert('trips', $trip);

            if ($status === 'IN_PROGRESS') {
                $insert('location_records', ['trip_id' => $tripId, 'latitude' => 7.0840000, 'longitude' => 80.0098000]);
                $db->prepare("UPDATE vehicles SET status = 'ASSIGNED' WHERE vehicle_id = ?")->execute([$vehicles[$slot]]);
                $db->prepare("UPDATE drivers SET availability_status = 'ASSIGNED' WHERE driver_id = ?")->execute([$drivers[$slot]]);
            }
        };

        // Fifteen completed trips over the last six weeks, oldest first so mileage only goes up.
        for ($n = 0; $n < 15; $n++) {
            $addBooking($n, -45 + $n * 3, 'COMPLETED', 'SUCCESS');
        }
        $addBooking(16, 0, 'IN_PROGRESS', 'SUCCESS');   // to show tracking
        $addBooking(15, 4, 'ASSIGNED', 'SUCCESS');      // to show a driver starting a trip
        $addBooking(17, 5, 'PENDING', 'SUCCESS');       // paid, ready to assign
        $addBooking(18, 6, 'PENDING', 'SUCCESS');       // paid, ready to assign
        $addBooking(19, 7, 'PENDING', 'PENDING');       // unpaid, so assignment is refused
        $addBooking(20, 8, 'REJECTED', 'PENDING');

        foreach ($vehicles as $i => $vehicleId) {
            $db->prepare('UPDATE vehicles SET current_odometer = ? WHERE vehicle_id = ?')->execute([$odometer[$i], $vehicleId]);
            // First vehicle overdue, second due soon, third not due.
            $sinceService = [5200, 4800, 500][$i];
            $insert('maintenance_records', [
                'vehicle_id' => $vehicleId, 'maintenance_type' => 'Full service',
                'service_date' => $today->modify('-60 days')->format('Y-m-d'),
                'mileage' => $odometer[$i] - $sinceService,
                'next_service_mileage' => $odometer[$i] - $sinceService + 5000,
                'remarks' => 'Demo data',
            ]);
        }
    }
    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, 'Nothing was saved: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

if ($created === []) {
    echo "Nothing to add to $database. The accounts are already there and were not changed." . PHP_EOL;
    exit;
}
echo "Added to $database:" . PHP_EOL . '  ' . implode(PHP_EOL . '  ', $created) . PHP_EOL;
echo "Password for these accounts: $password" . PHP_EOL . 'Write it down. It is not shown again.' . PHP_EOL;
