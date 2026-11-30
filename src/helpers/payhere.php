<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Booking.php';

function payhere_env(string $key): string
{
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        $path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
        if (is_file($path)) {
            $lines = file($path, FILE_IGNORE_NEW_LINES) ?: [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                $split = strpos($line, '=');
                if ($split === false) {
                    continue;
                }
                $name = trim(substr($line, 0, $split));
                $value = trim(substr($line, $split + 1));
                if (
                    (str_starts_with($value, '"') && str_ends_with($value, '"'))
                    || (str_starts_with($value, "'") && str_ends_with($value, "'"))
                ) {
                    $value = substr($value, 1, -1);
                }
                $vars[$name] = $value;
            }
        }
    }

    return trim((string) ($vars[$key] ?? ''));
}

function payhere_config(): array
{
    return [
        'merchant_id' => payhere_env('PAYHERE_MERCHANT_ID'),
        'merchant_secret' => payhere_env('PAYHERE_MERCHANT_SECRET'),
        'app_id' => payhere_env('PAYHERE_APP_ID'),
        'app_secret' => payhere_env('PAYHERE_APP_SECRET'),
    ];
}

function payhere_ready(): bool
{
    $config = payhere_config();

    return $config['merchant_id'] !== '' && $config['merchant_secret'] !== '';
}

function payhere_can_confirm(): bool
{
    $config = payhere_config();

    return $config['app_id'] !== '' && $config['app_secret'] !== '';
}

function payhere_link_hash(int $bookingId): string
{
    return hash_hmac('sha256', 'booking:' . $bookingId, payhere_config()['merchant_secret']);
}

function payhere_link_ok(int $bookingId, string $token): bool
{
    $secret = payhere_config()['merchant_secret'];
    if ($bookingId < 1 || $secret === '' || $token === '') {
        return false;
    }

    return hash_equals(payhere_link_hash($bookingId), $token);
}

function payhere_booking_id(string $orderId): ?int
{
    if (!preg_match('/^BK0*(\d+)$/', $orderId, $matches)) {
        return null;
    }

    return (int) $matches[1];
}

function payhere_amount(int|float|string $amount): string
{
    return number_format((float) $amount, 2, '.', '');
}

function payhere_hash(string $orderId, string $amount): string
{
    $config = payhere_config();

    return strtoupper(md5(
        $config['merchant_id']
        . $orderId
        . $amount
        . 'LKR'
        . strtoupper(md5($config['merchant_secret']))
    ));
}

function payhere_absolute(string $path): string
{
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^[A-Za-z0-9.\-:]+$/', $host)) {
        $host = 'localhost';
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    return ($https ? 'https' : 'http') . '://' . $host . $path;
}

function payhere_payer(int $userId): ?array
{
    $stmt = getDB()->prepare(
        'SELECT u.full_name, u.email, u.phone, c.address, c.country
         FROM users u
         LEFT JOIN customers c ON c.user_id = u.user_id
         WHERE u.user_id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $userId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }

    $parts = preg_split('/\s+/', trim((string) $row['full_name'])) ?: [];
    $first = $parts[0] ?? 'Customer';
    $last = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : $first;
    $phone = preg_replace('/\s+/', '', (string) ($row['phone'] ?? '')) ?? '';

    return [
        'first_name' => $first,
        'last_name' => $last,
        'email' => (string) $row['email'],
        'phone' => $phone,
        'address' => trim((string) ($row['address'] ?? '')) ?: 'Colombo',
        'city' => 'Colombo',
        'country' => trim((string) ($row['country'] ?? '')) ?: 'Sri Lanka',
    ];
}

function payhere_checkout(array $booking, array $payer): array
{
    $orderId = Booking::reference((int) $booking['booking_id']);
    $amount = payhere_amount($booking['total_amount']);

    return [
        'action' => 'https://sandbox.payhere.lk/pay/checkout',
        'fields' => [
            'merchant_id' => payhere_config()['merchant_id'],
            'return_url' => payhere_absolute(BASE_URL . '/customer/payhere-return.php?id=' . (int) $booking['booking_id'] . '&t=' . payhere_link_hash((int) $booking['booking_id'])),
            'cancel_url' => payhere_absolute(BASE_URL . '/customer/payhere-cancel.php?id=' . (int) $booking['booking_id'] . '&t=' . payhere_link_hash((int) $booking['booking_id'])),
            'notify_url' => payhere_absolute(BASE_URL . '/customer/payhere-notify.php'),
            'order_id' => $orderId,
            'items' => 'TourRide ' . $orderId,
            'currency' => 'LKR',
            'amount' => $amount,
            'first_name' => $payer['first_name'],
            'last_name' => $payer['last_name'],
            'email' => $payer['email'],
            'phone' => $payer['phone'],
            'address' => $payer['address'],
            'city' => $payer['city'],
            'country' => $payer['country'],
            'hash' => payhere_hash($orderId, $amount),
        ],
    ];
}

function payhere_notification_ok(array $post): bool
{
    $config = payhere_config();
    if ($config['merchant_secret'] === '' || ($post['merchant_id'] ?? '') !== $config['merchant_id']) {
        return false;
    }

    $local = strtoupper(md5(
        (string) ($post['merchant_id'] ?? '')
        . (string) ($post['order_id'] ?? '')
        . (string) ($post['payhere_amount'] ?? '')
        . (string) ($post['payhere_currency'] ?? '')
        . (string) ($post['status_code'] ?? '')
        . strtoupper(md5($config['merchant_secret']))
    ));
    $given = strtoupper((string) ($post['md5sig'] ?? ''));

    return $given !== '' && hash_equals($local, $given);
}

function payhere_status(string $code): ?string
{
    return match ($code) {
        '2' => 'SUCCESS',
        '0' => 'PENDING',
        '-1' => 'CANCELLED',
        '-2', '-3' => 'FAILED',
        default => null,
    };
}

function payhere_find_received(string $orderId): ?array
{
    if (!payhere_can_confirm()) {
        return null;
    }
    $config = payhere_config();
    $token = payhere_token($config['app_id'], $config['app_secret']);
    if ($token === null) {
        return null;
    }

    $response = payhere_request(
        'GET',
        'https://sandbox.payhere.lk/merchant/v1/payment/search?order_id=' . rawurlencode($orderId),
        ['Authorization: Bearer ' . $token, 'Accept: application/json'],
        null
    );
    $payload = json_decode($response['body'], true);
    if (!is_array($payload) || (int) ($payload['status'] ?? 0) !== 1 || !is_array($payload['data'] ?? null)) {
        return null;
    }
    foreach ($payload['data'] as $payment) {
        if (is_array($payment) && ($payment['status'] ?? '') === 'RECEIVED') {
            return $payment;
        }
    }

    return null;
}

function payhere_token(string $appId, string $appSecret): ?string
{
    $response = payhere_request(
        'POST',
        'https://sandbox.payhere.lk/merchant/v1/oauth/token',
        [
            'Authorization: Basic ' . base64_encode($appId . ':' . $appSecret),
            'Content-Type: application/x-www-form-urlencoded',
        ],
        'grant_type=client_credentials'
    );
    $payload = json_decode($response['body'], true);
    $token = is_array($payload) ? (string) ($payload['access_token'] ?? '') : '';

    return $token === '' ? null : $token;
}

function payhere_request(string $method, string $url, array $headers, ?string $body): array
{
    if (!function_exists('curl_init')) {
        return ['code' => 0, 'body' => ''];
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
    ]);
    $result = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    return ['code' => $code, 'body' => is_string($result) ? $result : ''];
}
