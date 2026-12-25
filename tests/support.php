<?php
// Assertions, test records, and a small HTTP client.

const TEST_PASSWORD = 'Test!Pass123';

final class SkipTest extends RuntimeException {}

function same(mixed $expected, mixed $actual, string $what = 'value'): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("$what: expected " . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

function contains(string $needle, ?string $text): void
{
    if ($text === null || !str_contains($text, $needle)) {
        throw new RuntimeException("expected text containing \"$needle\", got " . var_export($text === null ? null : substr($text, 0, 200), true));
    }
}

function lacks(string $needle, string $text): void
{
    if (str_contains($text, $needle)) {
        throw new RuntimeException("text should not contain \"$needle\"");
    }
}

function scalar(string $sql, array $params = []): mixed
{
    $stmt = getDB()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchColumn();
}

function insert_row(string $table, array $row): int
{
    $marks = implode(', ', array_fill(0, count($row), '?'));
    getDB()->prepare("INSERT INTO $table (" . implode(', ', array_keys($row)) . ") VALUES ($marks)")->execute(array_values($row));

    return (int) getDB()->lastInsertId();
}

function day(int $offset): string
{
    return date('Y-m-d', strtotime(sprintf('%+d days', $offset)));
}

function make_user(string $role): array
{
    static $n = 0, $hash = null;
    $n++;
    $hash ??= password_hash(TEST_PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]);
    $email = "user$n@example.com";
    $id = insert_row('users', [
        'full_name' => 'Test User', 'email' => $email, 'phone' => sprintf('0%09d', $n),
        'password_hash' => $hash, 'role' => $role,
    ]);

    return ['user_id' => $id, 'email' => $email];
}

function make_customer(): array
{
    $user = make_user('CUSTOMER');

    return $user + ['customer_id' => insert_row('customers', ['user_id' => $user['user_id']])];
}

function make_driver(array $with = []): array
{
    $user = make_user('DRIVER');

    return $user + ['driver_id' => insert_row('drivers', $with + [
        'user_id' => $user['user_id'], 'nic_number' => sprintf('%012d', $user['user_id']),
        'license_number' => 'TEST-' . $user['user_id'], 'license_expiry_date' => day(365),
    ])];
}

function make_vehicle(array $with = []): int
{
    static $n = 0;
    $n++;

    return insert_row('vehicles', $with + [
        'registration_number' => "TEST $n", 'make' => 'Toyota', 'model' => 'Axio', 'vehicle_type' => 'Car',
        'capacity' => 4, 'current_odometer' => 50000,
    ]);
}

function make_booking(array $with = [], string $payment = 'SUCCESS'): int
{
    $id = insert_row('bookings', $with + [
        'customer_id' => $with['customer_id'] ?? make_customer()['customer_id'],
        'pickup_location' => 'Colombo', 'destination' => 'Kandy', 'booking_date' => day(10),
        'booking_time' => '10:00:00', 'passenger_count' => 2, 'trip_type' => 'Day Tour', 'total_amount' => 10200,
    ]);
    insert_row('payments', ['booking_id' => $id, 'amount' => 10200, 'payment_status' => $payment]);

    return $id;
}

/** An assigned trip, ready for its driver to start. */
function make_trip(array $vehicle = []): array
{
    $driver = make_driver();
    $vehicleId = make_vehicle($vehicle);
    $booking = make_booking();
    same(null, (new Booking())->assign($booking, $vehicleId, $driver['driver_id']), 'assignment');

    return $driver + [
        'vehicle_id' => $vehicleId, 'booking_id' => $booking,
        'trip_id' => (int) scalar('SELECT trip_id FROM trips WHERE booking_id = ?', [$booking]),
    ];
}

function booking_status(int $id): string
{
    return (string) scalar('SELECT status FROM bookings WHERE booking_id = ?', [$id]);
}

function payment_status(int $id): string
{
    return (string) scalar('SELECT payment_status FROM payments WHERE booking_id = ?', [$id]);
}

/** One visitor with their own cookies, talking to the test web server. */
final class Browser
{
    public static string $base = '';
    private CurlHandle $curl;

    public function __construct()
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 20]);
    }

    /** @return array{status: int, to: string, body: string} */
    public function open(string $path, ?array $post = null): array
    {
        curl_setopt($this->curl, CURLOPT_URL, self::$base . $path);
        if ($post === null) {
            curl_setopt($this->curl, CURLOPT_HTTPGET, true);
        } else {
            curl_setopt($this->curl, CURLOPT_POST, true);
            curl_setopt($this->curl, CURLOPT_POSTFIELDS, http_build_query($post));
        }
        $body = curl_exec($this->curl);
        if ($body === false) {
            throw new RuntimeException('Request failed: ' . curl_error($this->curl));
        }

        return [
            'status' => (int) curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE),
            'to' => str_replace(self::$base, '', (string) curl_getinfo($this->curl, CURLINFO_REDIRECT_URL)),
            'body' => $body,
        ];
    }

    public function token(string $path): string
    {
        if (!preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $this->open($path)['body'], $match)) {
            throw new RuntimeException("No CSRF token on $path");
        }

        return $match[1];
    }

    public function login(string $email, string $password = TEST_PASSWORD): array
    {
        return $this->open('/login.php', ['csrf_token' => $this->token('/login.php'), 'email' => $email, 'password' => $password]);
    }
}
