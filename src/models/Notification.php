<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/Booking.php';
require_once __DIR__ . '/Driver.php';
require_once __DIR__ . '/MaintenanceRecord.php';
require_once __DIR__ . '/ServiceSchedule.php';
require_once __DIR__ . '/Vehicle.php';

class Notification
{
    private Booking $bookings;

    public function __construct()
    {
        $this->bookings = new Booking();
    }

    public function forCustomer(int $userId): array
    {
        $rows = $this->bookings->forCustomer($userId);
        $rank = [
            'IN_PROGRESS' => 0,
            'ASSIGNED' => 1,
            'PENDING' => 2,
            'APPROVED' => 3,
        ];
        usort($rows, static function (array $a, array $b) use ($rank): int {
            $left = $rank[$a['status']] ?? 4;
            $right = $rank[$b['status']] ?? 4;
            if ($left !== $right) {
                return $left <=> $right;
            }

            return [$b['booking_date'], $b['booking_time'], $b['booking_id']]
                <=> [$a['booking_date'], $a['booking_time'], $a['booking_id']];
        });

        $notices = [];
        foreach ($rows as $row) {
            $reference = Booking::reference((int) $row['booking_id']);
            $status = Booking::label((string) $row['status']);
            $detail = $row['pickup_location'] . ' → ' . $row['destination'];
            if (!empty($row['registration_number'])) {
                $detail .= ' · ' . $row['registration_number'];
            }
            if (!empty($row['driver_name'])) {
                $detail .= ' · ' . $row['driver_name'];
            }
            $href = BASE_URL . '/customer/booking.php?id=' . (int) $row['booking_id'];
            if ($row['status'] === 'IN_PROGRESS') {
                $href = BASE_URL . '/customer/tracking.php?id=' . (int) $row['booking_id'];
            }
            $notices[] = [
                'title' => $reference . ' is ' . strtolower($status),
                'detail' => $detail,
                'when' => self::when((string) $row['booking_date'], (string) $row['booking_time']),
                'href' => $href,
            ];
        }

        return $notices;
    }

    public function forOfficer(): array
    {
        $notices = [];
        foreach ($this->bookings->all('Pending') as $row) {
            $notices[] = [
                'title' => Booking::reference((int) $row['booking_id']) . ' is pending',
                'detail' => $row['pickup_location'] . ' → ' . $row['destination'] . ' · ' . $row['customer_name'],
                'when' => self::when((string) $row['booking_date'], (string) $row['booking_time']),
                'href' => BASE_URL . '/admin/booking.php?id=' . (int) $row['booking_id'],
            ];
        }
        foreach ($this->bookings->inProgressTrips() as $row) {
            $detail = $row['pickup_location'] . ' → ' . $row['destination'];
            if (!empty($row['registration_number'])) {
                $detail .= ' · ' . $row['registration_number'];
            }
            $notices[] = [
                'title' => Booking::reference((int) $row['booking_id']) . ' is in progress',
                'detail' => $detail,
                'when' => self::when((string) $row['booking_date'], (string) $row['booking_time']),
                'href' => BASE_URL . '/admin/booking.php?id=' . (int) $row['booking_id'],
            ];
        }

        $notices = array_merge($notices, $this->serviceNotices(
            static fn (array $vehicle): string => BASE_URL . '/admin/maintenance-due.php'
        ));

        $limit = date('Y-m-d', strtotime('+30 days'));
        foreach ((new Driver())->all() as $driver) {
            $expiry = (string) $driver['license_expiry_date'];
            if ($expiry === '' || $expiry > $limit) {
                continue;
            }
            $notices[] = [
                'title' => $driver['full_name'] . '’s licence ' . ($expiry < date('Y-m-d') ? 'has expired' : 'expires ' . date('d M Y', strtotime($expiry))),
                'detail' => $driver['license_number'],
                'when' => '',
                'href' => BASE_URL . '/admin/driver.php?id=' . (int) $driver['driver_id'],
            ];
        }

        return $notices;
    }

    public function forDriver(int $userId): array
    {
        $driver = (new Driver())->findByUserId($userId);
        if ($driver === null) {
            return [];
        }

        $assigned = [];
        $cancelled = [];
        foreach ($this->bookings->tripsForDriver((int) $driver['driver_id']) as $row) {
            $isCancelled = $row['trip_status'] === 'CANCELLED' || ($row['booking_status'] ?? '') === 'CANCELLED';
            if ($isCancelled) {
                $cancelled[] = $row;
            } elseif ($row['trip_status'] === 'ASSIGNED') {
                $assigned[] = $row;
            }
        }
        usort($assigned, static fn (array $a, array $b): int => [$a['booking_date'], $a['booking_time'], $a['trip_id']]
            <=> [$b['booking_date'], $b['booking_time'], $b['trip_id']]);
        usort($cancelled, static fn (array $a, array $b): int => [$b['booking_date'], $b['booking_time'], $b['trip_id']]
            <=> [$a['booking_date'], $a['booking_time'], $a['trip_id']]);

        $notices = [];
        foreach ($assigned as $row) {
            $notices[] = $this->tripNotice(
                $row,
                Booking::reference((int) $row['booking_id']) . ' is assigned',
                BASE_URL . '/driver/trips.php?tab=upcoming&trip=' . (int) $row['trip_id']
            );
        }

        $expiry = (string) ($driver['license_expiry_date'] ?? '');
        $limit = date('Y-m-d', strtotime('+30 days'));
        if ($expiry !== '' && $expiry <= $limit) {
            $notices[] = [
                'title' => 'Your licence ' . ($expiry < date('Y-m-d') ? 'has expired' : 'expires ' . date('d M Y', strtotime($expiry))),
                'detail' => (string) $driver['license_number'],
                'when' => '',
                'href' => BASE_URL . '/driver/profile.php',
            ];
        }

        foreach ($cancelled as $row) {
            $notices[] = $this->tripNotice(
                $row,
                Booking::reference((int) $row['booking_id']) . ' was cancelled',
                BASE_URL . '/driver/trips.php?tab=all&trip=' . (int) $row['trip_id']
            );
        }

        return $notices;
    }

    public function forMaintenance(): array
    {
        return $this->serviceNotices(
            static fn (array $vehicle): string => BASE_URL . '/maintenance/due.php?show=due&vehicle=' . (int) $vehicle['vehicle_id']
        );
    }

    private function serviceNotices(callable $href): array
    {
        $notices = [];
        $upcoming = (new ServiceSchedule())->upcoming((new Vehicle())->all(), (new MaintenanceRecord())->latestByType());
        foreach ($upcoming as $row) {
            if (!ServiceSchedule::needsAction($row)) {
                continue;
            }
            $vehicle = $row['vehicle'];
            $remaining = (float) $row['remaining'];
            $distance = rtrim(rtrim(number_format(abs($remaining), 1, '.', ''), '0'), '.');
            $notices[] = [
                'title' => $vehicle['registration_number'] . ' · ' . $row['schedule']['service_name'],
                'detail' => $row['attention']['label'] . ' · ' . $distance . ' km ' . ($remaining < 0 ? 'over' : 'left'),
                'when' => '',
                'href' => $href($vehicle),
            ];
        }

        return $notices;
    }

    private function tripNotice(array $row, string $title, string $href): array
    {
        $detail = $row['pickup_location'] . ' → ' . $row['destination'];
        if (!empty($row['registration_number'])) {
            $detail .= ' · ' . $row['registration_number'];
        }

        return [
            'title' => $title,
            'detail' => $detail,
            'when' => self::when((string) $row['booking_date'], (string) $row['booking_time']),
            'href' => $href,
        ];
    }

    private static function when(string $date, string $time): string
    {
        $day = strtotime($date);
        $clock = strtotime($time);
        if ($day === false) {
            return '';
        }
        $text = date('d M Y', $day);
        if ($clock !== false) {
            $text .= ', ' . date('h:i A', $clock);
        }

        return $text;
    }
}
