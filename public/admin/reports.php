<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Booking.php';
require_once __DIR__ . '/../../src/models/Vehicle.php';
require_once __DIR__ . '/../../src/models/Driver.php';
require_once __DIR__ . '/../../src/models/MaintenanceRecord.php';
require_once __DIR__ . '/../../src/models/ServiceSchedule.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$tabs = [
    'bookings' => 'Bookings',
    'trips' => 'Trips',
    'vehicles' => 'Vehicles',
    'drivers' => 'Drivers',
    'maintenance' => 'Maintenance',
];
$tab = (string) ($_GET['tab'] ?? 'bookings');
if (!isset($tabs[$tab])) {
    $tab = 'bookings';
}

$from = (string) ($_GET['from'] ?? date('Y-m-01'));
$to = (string) ($_GET['to'] ?? date('Y-m-d'));
$validFrom = DateTime::createFromFormat('Y-m-d', $from);
$validTo = DateTime::createFromFormat('Y-m-d', $to);
if ($validFrom === false || $validFrom->format('Y-m-d') !== $from) {
    $from = date('Y-m-01');
}
if ($validTo === false || $validTo->format('Y-m-d') !== $to) {
    $to = date('Y-m-d');
}
if ($from > $to) {
    [$from, $to] = [$to, $from];
}

$inRange = static function (string $date) use ($from, $to): bool {
    return $date !== '' && $date >= $from && $date <= $to;
};

$barsFrom = static function (array $counts, array $order = []): array {
    $ordered = [];
    foreach ($order as $label) {
        if (isset($counts[$label])) {
            $ordered[$label] = $counts[$label];
            unset($counts[$label]);
        }
    }
    foreach ($counts as $label => $count) {
        $ordered[$label] = $count;
    }
    $max = $ordered === [] ? 1 : max($ordered);
    $bars = [];
    foreach ($ordered as $label => $count) {
        $bars[] = [
            'label' => (string) $label,
            'count' => (int) $count,
            'width' => $max > 0 ? (int) round(((int) $count / $max) * 100) : 0,
        ];
    }

    return $bars;
};

$bookings = new Booking();
$fleet = new Vehicle();
$driversModel = new Driver();
$records = new MaintenanceRecord();

$bookingRows = array_values(array_filter(
    $bookings->all(),
    static fn (array $row): bool => $inRange((string) $row['booking_date'])
));
$tripRows = array_values(array_filter(
    $bookings->allTrips(),
    static fn (array $row): bool => $inRange((string) $row['booking_date'])
));
$vehicles = $fleet->all();
$drivers = $driversModel->all();
$serviceRows = $records->all(null, $from, $to);

$cards = [];
$barTitle = '';
$bars = [];
$columns = [];
$tableRows = [];
$empty = 'Nothing in this range.';

if ($tab === 'bookings') {
    $byStatus = array_count_values(array_column($bookingRows, 'status'));
    $cards = [
        ['Total Bookings', count($bookingRows), 'list', 'blue'],
        ['Pending', (int) ($byStatus['PENDING'] ?? 0), 'calendar', 'orange'],
        ['Completed', (int) ($byStatus['COMPLETED'] ?? 0), 'route', 'green'],
        ['Rejected', (int) ($byStatus['REJECTED'] ?? 0), 'chart', 'red'],
    ];
    $byType = [];
    foreach ($bookingRows as $row) {
        $type = trim((string) ($row['fare_type'] ?? ''));
        $byType[$type === '' ? 'Not set' : $type] = ($byType[$type === '' ? 'Not set' : $type] ?? 0) + 1;
    }
    $barTitle = 'Bookings by vehicle type';
    $bars = $barsFrom($byType, Vehicle::TYPES);
    $columns = ['ID', 'Date', 'Customer', 'Route', 'Status'];
    foreach ($bookingRows as $row) {
        $tableRows[] = [
            ['text' => Booking::reference((int) $row['booking_id']), 'href' => BASE_URL . '/admin/booking.php?id=' . (int) $row['booking_id']],
            date('d M Y', strtotime((string) $row['booking_date'])),
            (string) $row['customer_name'],
            (string) $row['pickup_location'] . ' → ' . (string) $row['destination'],
            ['status' => Booking::label((string) $row['status'])],
        ];
    }
    $empty = 'No bookings in this range.';
}

if ($tab === 'trips') {
    $byStatus = array_count_values(array_column($tripRows, 'trip_status'));
    $cards = [
        ['Trips', count($tripRows), 'route', 'blue'],
        ['Assigned', (int) ($byStatus['ASSIGNED'] ?? 0), 'calendar', 'orange'],
        ['In Progress', (int) ($byStatus['IN_PROGRESS'] ?? 0), 'car', 'blue'],
        ['Completed', (int) ($byStatus['COMPLETED'] ?? 0), 'list', 'green'],
    ];
    $named = [];
    foreach (Booking::TRIP_LABELS as $code => $label) {
        if (isset($byStatus[$code])) {
            $named[$label] = $byStatus[$code];
        }
    }
    $barTitle = 'Trips by status';
    $bars = $barsFrom($named);
    $columns = ['Date', 'Customer', 'Driver', 'Vehicle', 'Status'];
    foreach ($tripRows as $row) {
        $tableRows[] = [
            ['text' => date('d M Y', strtotime((string) $row['booking_date'])), 'href' => BASE_URL . '/admin/booking.php?id=' . (int) $row['booking_id']],
            (string) $row['customer_name'],
            (string) $row['driver_name'],
            (string) $row['registration_number'],
            ['status' => Booking::tripLabel((string) $row['trip_status'])],
        ];
    }
    $empty = 'No trips in this range.';
}

if ($tab === 'vehicles') {
    $byStatus = array_count_values(array_column($vehicles, 'status'));
    $tripsByVehicle = [];
    foreach ($tripRows as $row) {
        $id = (int) $row['vehicle_id'];
        $tripsByVehicle[$id] = ($tripsByVehicle[$id] ?? 0) + 1;
    }
    $cards = [
        ['Fleet', count($vehicles), 'car', 'blue'],
        ['Available', (int) ($byStatus['AVAILABLE'] ?? 0), 'list', 'green'],
        ['In Service', (int) ($byStatus['ASSIGNED'] ?? 0), 'route', 'orange'],
        ['Maintenance', (int) ($byStatus['MAINTENANCE'] ?? 0), 'wrench', 'red'],
    ];
    $byType = [];
    foreach ($vehicles as $row) {
        $type = (string) $row['vehicle_type'];
        $byType[$type] = ($byType[$type] ?? 0) + 1;
    }
    $barTitle = 'Fleet by vehicle type';
    $bars = $barsFrom($byType, Vehicle::TYPES);
    $columns = ['Reg. No.', 'Vehicle', 'Type', 'Trips', 'Status'];
    foreach ($vehicles as $row) {
        $tableRows[] = [
            ['text' => (string) $row['registration_number'], 'href' => BASE_URL . '/admin/vehicle.php?id=' . (int) $row['vehicle_id']],
            MaintenanceRecord::modelLabel($row),
            (string) $row['vehicle_type'],
            (string) ($tripsByVehicle[(int) $row['vehicle_id']] ?? 0),
            ['status' => Vehicle::label((string) $row['status'])],
        ];
    }
    $empty = 'No vehicles in the fleet.';
}

if ($tab === 'drivers') {
    $byStatus = array_count_values(array_column($drivers, 'availability_status'));
    $licenceDue = 0;
    foreach ($drivers as $row) {
        if ((string) $row['license_expiry_date'] <= $to) {
            $licenceDue++;
        }
    }
    $cards = [
        ['Drivers', count($drivers), 'users', 'blue'],
        ['Available', (int) ($byStatus['AVAILABLE'] ?? 0), 'list', 'green'],
        ['On Trip', (int) ($byStatus['ASSIGNED'] ?? 0), 'route', 'orange'],
        ['Licence due', $licenceDue, 'calendar', 'red'],
    ];
    $named = [];
    foreach (Driver::STATUSES as $code => $label) {
        if (isset($byStatus[$code])) {
            $named[$label] = $byStatus[$code];
        }
    }
    $barTitle = 'Drivers by status';
    $bars = $barsFrom($named);
    $columns = ['Driver', 'Phone', 'Licence expiry', 'Status'];
    foreach ($drivers as $row) {
        $tableRows[] = [
            ['text' => (string) $row['full_name'], 'href' => BASE_URL . '/admin/driver.php?id=' . (int) $row['driver_id']],
            (string) $row['phone'],
            date('d M Y', strtotime((string) $row['license_expiry_date'])),
            ['status' => Driver::label((string) $row['availability_status'])],
        ];
    }
    $empty = 'No drivers yet.';
}

if ($tab === 'maintenance') {
    $dueSoon = 0;
    $overdue = 0;
    foreach ((new ServiceSchedule())->upcoming($vehicles, $records->latestByType()) as $row) {
        if ($row['attention']['code'] === 'OVERDUE') {
            $overdue++;
        } elseif ($row['attention']['code'] === 'DUE_SOON') {
            $dueSoon++;
        }
    }
    $cards = [
        ['Records', count($serviceRows), 'list', 'blue'],
        ['Due Soon', $dueSoon, 'calendar', 'orange'],
        ['Overdue', $overdue, 'wrench', 'red'],
        ['In Maintenance', (int) $fleet->countStatus('MAINTENANCE'), 'car', 'green'],
    ];
    $byType = [];
    foreach ($serviceRows as $row) {
        $type = (string) $row['maintenance_type'];
        $byType[$type] = ($byType[$type] ?? 0) + 1;
    }
    arsort($byType);
    $barTitle = 'Services in this range';
    $bars = $barsFrom($byType);
    $columns = ['Date', 'Vehicle', 'Service', 'Mileage'];
    foreach ($serviceRows as $row) {
        $tableRows[] = [
            date('d M Y', strtotime((string) $row['service_date'])),
            (string) $row['registration_number'],
            (string) $row['maintenance_type'],
            ui_km($row['mileage']),
        ];
    }
    $empty = 'No services were recorded in this range.';
}

$self = BASE_URL . '/admin/reports.php';

ui_open([
    'title' => 'Reports',
    'heading' => 'Reports',
    'active' => 'reports',
    'breadcrumb' => 'Transport Officer › Reports',
]);
require __DIR__ . '/../../src/views/reports.php';
ui_close();
