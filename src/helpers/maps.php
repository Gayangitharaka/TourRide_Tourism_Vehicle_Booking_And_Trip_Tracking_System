<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/session.php';

function maps_env(string $key): string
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

function maps_driving_km(string $origin, string $destination): ?float
{
    $key = maps_key();
    $origin = trim($origin);
    $destination = trim($destination);
    if ($key === '' || !function_exists('curl_init') || strlen($origin) < 3 || strlen($destination) < 3) {
        return null;
    }

    $payload = json_encode([
        'origin' => ['address' => $origin . ', Sri Lanka'],
        'destination' => ['address' => $destination . ', Sri Lanka'],
        'travelMode' => 'DRIVE',
        'routingPreference' => 'TRAFFIC_UNAWARE',
    ]);
    $ch = curl_init('https://routes.googleapis.com/directions/v2:computeRoutes');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'X-Goog-Api-Key: ' . $key,
            'X-Goog-FieldMask: routes.distanceMeters',
        ],
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false || $code !== 200) {
        error_log('Driving distance lookup failed with HTTP ' . $code);
        return null;
    }
    $data = json_decode($body, true);
    $meters = $data['routes'][0]['distanceMeters'] ?? null;
    if (!is_numeric($meters)) {
        return null;
    }
    $km = round(((float) $meters) / 1000, 1);
    if ($km < 0.1 || $km > 1500) {
        return null;
    }

    return $km;
}

function maps_key(): string
{
    return maps_env('GOOGLE_MAPS_API_KEY');
}

function maps_booking_id(): int
{
    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        return $id;
    }
    $ref = (string) ($_GET['ref'] ?? '');
    if (preg_match('/^BK0*(\d+)$/i', $ref, $match) === 1) {
        return (int) $match[1];
    }

    return 0;
}

function maps_vehicle(array $trip): string
{
    $make = trim((string) ($trip['vehicle_make'] ?? ''));
    $model = trim((string) ($trip['vehicle_model'] ?? ''));
    $name = ($make !== '' && $model !== '' && stripos($model, $make) === 0)
        ? $model
        : trim($make . ' ' . $model);
    $reg = trim((string) ($trip['registration_number'] ?? ''));
    if ($reg !== '') {
        $name = trim($name . ' · ' . $reg, ' ·');
    }

    return $name !== '' ? $name : 'Not assigned';
}

function maps_from_here_url(string $place): string
{
    return 'https://www.google.com/maps/dir/?api=1&origin=' . rawurlencode('My Location')
        . '&destination=' . rawurlencode($place)
        . '&travelmode=driving';
}

function maps_directions_url(string $pickup, string $destination): string
{
    return 'https://www.google.com/maps/dir/?api=1&origin=' . rawurlencode($pickup)
        . '&destination=' . rawurlencode($destination)
        . '&travelmode=driving';
}

function maps_pickup_url(string $pickup): string
{
    return maps_from_here_url($pickup);
}

function maps_phone_href(string $phone): string
{
    $number = preg_replace('/[^\d+]/', '', $phone) ?? '';

    return $number === '' ? '' : 'tel:' . $number;
}

function maps_time(?string $recorded): string
{
    if ($recorded === null || $recorded === '') {
        return '';
    }
    $time = strtotime($recorded);

    return $time === false ? '' : date('d M Y, h:i A', $time);
}

function maps_point_payload(?array $point, string $status): array
{
    $show = $point !== null && in_array($status, ['IN_PROGRESS', 'COMPLETED'], true);
    $payload = [
        'ok' => true,
        'status' => $status,
        'waiting' => !$show,
    ];
    if ($show) {
        $payload['latitude'] = (float) $point['latitude'];
        $payload['longitude'] = (float) $point['longitude'];
        $payload['recorded_at'] = maps_time((string) $point['recorded_time']);
    }

    return $payload;
}

function maps_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($payload);
    exit();
}

function maps_require_role(string $role): void
{
    startSession();
    if (!isLoggedIn() || getUserRole() !== $role) {
        maps_json(['ok' => false, 'message' => 'Please sign in again.'], 401);
    }
}

function maps_book_scripts(): void
{
    $js = dirname(__DIR__, 2) . '/assets/js/book-map.js';
    $version = is_file($js) ? filemtime($js) : 1;
    $src = BASE_URL . '/../assets/js/book-map.js?v=' . $version;
    echo '<script src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"></script>';
    $key = maps_key();
    if ($key === '') {
        return;
    }
    $url = 'https://maps.googleapis.com/maps/api/js?key=' . rawurlencode($key) . '&callback=bookMapReady&v=weekly';
    echo '<script src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" async defer></script>';
}

function maps_scripts(bool $withMap = true): void
{
    $js = dirname(__DIR__, 2) . '/assets/js/tracking.js';
    $version = is_file($js) ? filemtime($js) : 1;
    $src = BASE_URL . '/../assets/js/tracking.js?v=' . $version;
    echo '<script src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"></script>';
    if (!$withMap) {
        return;
    }
    $key = maps_key();
    if ($key === '') {
        return;
    }
    $url = 'https://maps.googleapis.com/maps/api/js?key=' . rawurlencode($key) . '&callback=tourrideMapReady&v=weekly';
    echo '<script src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" async defer></script>';
}
