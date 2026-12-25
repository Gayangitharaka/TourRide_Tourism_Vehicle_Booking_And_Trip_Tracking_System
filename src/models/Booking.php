<?php

require_once __DIR__ . '/../config/database.php';

class Booking
{
    private PDO $db;

    public const TRIP_TYPES = ['Airport Transfer', 'Day Tour', 'Multi-day Tour', 'City Tour'];

    public const MULTI_DAY = 'Multi-day Tour';
    public const MAX_TOUR_DAYS = 30;

    public const LABELS = [
        'PENDING' => 'Pending',
        'APPROVED' => 'Approved',
        'ASSIGNED' => 'Assigned',
        'IN_PROGRESS' => 'In Progress',
        'COMPLETED' => 'Completed',
        'REJECTED' => 'Rejected',
        'CANCELLED' => 'Cancelled',
    ];

    public const TRIP_LABELS = [
        'ASSIGNED' => 'Assigned',
        'IN_PROGRESS' => 'In Progress',
        'COMPLETED' => 'Completed',
        'CANCELLED' => 'Cancelled',
    ];

    public function __construct()
    {
        $this->db = getDB();
        $this->ensureColumns();
    }

    public function customerIdForUser(int $userId): ?int
    {
        $stmt = $this->db->prepare('SELECT customer_id FROM customers WHERE user_id = :user_id LIMIT 1');
        $stmt->execute([':user_id' => $userId]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public function driverForUser(int $userId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM drivers WHERE user_id = :user_id LIMIT 1');
        $stmt->execute([':user_id' => $userId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function reference(int $id): string
    {
        return 'BK' . str_pad((string) $id, 3, '0', STR_PAD_LEFT);
    }

    /** The date of a booking or trip row, or the first and last date of a tour. */
    public static function dates(array $row): string
    {
        $text = date('d M Y', strtotime((string) $row['booking_date']));
        if (!empty($row['end_date'])) {
            $text .= ' to ' . date('d M Y', strtotime((string) $row['end_date']));
        }

        return $text;
    }

    /** The last day that a booking needs its vehicle and driver. */
    public static function lastDay(array $row): string
    {
        return (string) ($row['end_date'] ?? $row['booking_date']);
    }

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? $status;
    }

    public static function tripLabel(string $status): string
    {
        return self::TRIP_LABELS[$status] ?? $status;
    }

    public static function statusCode(?string $label): ?string
    {
        if ($label === null || $label === '' || strcasecmp($label, 'All') === 0) {
            return null;
        }
        foreach (self::LABELS as $code => $name) {
            if ($label === $code || strcasecmp($label, $name) === 0) {
                return $code;
            }
        }
        if (strcasecmp($label, 'Confirmed') === 0) {
            return 'ASSIGNED';
        }

        return null;
    }

    public function validate(array $input): array
    {
        $errors = [];
        $pickup = trim((string) ($input['pickup'] ?? ''));
        $destination = trim((string) ($input['destination'] ?? ''));
        $date = trim((string) ($input['date'] ?? ''));
        $endDate = trim((string) ($input['end_date'] ?? ''));
        $time = trim((string) ($input['time'] ?? ''));
        $passengers = trim((string) ($input['passengers'] ?? ''));
        $type = trim((string) ($input['trip_type'] ?? ''));

        if (!in_array($type, self::TRIP_TYPES, true)) {
            $errors['trip_type'] = 'Choose a trip type.';
        }
        if (strlen($pickup) < 3) {
            $errors['pickup'] = 'Enter the pickup location.';
        }
        if (strlen($destination) < 3) {
            $errors['destination'] = 'Enter the destination.';
        } elseif (strcasecmp($pickup, $destination) === 0) {
            $errors['destination'] = 'The destination must be different from the pickup.';
        }
        if (!$this->validDate($date) || $date < date('Y-m-d')) {
            $errors['date'] = 'Choose today or a future date.';
        }
        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time)) {
            $errors['time'] = 'Choose a pickup time.';
        } elseif ($date === date('Y-m-d') && substr($time, 0, 5) <= date('H:i')) {
            $errors['time'] = 'That time has already passed today. Choose a later time or another date.';
        }
        if ($type === self::MULTI_DAY && !isset($errors['date'])) {
            if (!$this->validDate($endDate) || $endDate <= $date) {
                $errors['end_date'] = 'Choose the last day of the tour. It must be after the first day.';
            } elseif ($endDate > date('Y-m-d', strtotime($date . ' +' . (self::MAX_TOUR_DAYS - 1) . ' days'))) {
                $errors['end_date'] = 'A tour can be at most ' . self::MAX_TOUR_DAYS . ' days.';
            }
        }
        if (!preg_match('/^\d+$/', $passengers) || (int) $passengers < 1 || (int) $passengers > 60) {
            $errors['passengers'] = 'Passenger count must be between 1 and 60.';
        }

        return $errors;
    }

    public function create(int $userId, array $input, array $quote): int
    {
        $customerId = $this->customerIdForUser($userId);
        if ($customerId === null) {
            throw new RuntimeException('Your customer profile is missing. Register again or contact the transport officer.');
        }
        $amount = round((float) ($quote['total_amount'] ?? 0), 2);
        $distance = round((float) ($quote['distance_km'] ?? 0), 1);
        $rate = round((float) ($quote['rate_per_km'] ?? 0), 2);
        $fareType = trim((string) ($quote['vehicle_type'] ?? ''));
        if ($amount <= 0 || $distance < 0.1 || $rate < 0 || $fareType === '') {
            throw new RuntimeException('The fare could not be calculated. Check the pickup and destination.');
        }

        $notes = trim(strip_tags((string) ($input['notes'] ?? '')));
        $time = trim((string) $input['time']);
        if (strlen($time) === 5) {
            $time .= ':00';
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO bookings (
                    customer_id, pickup_location, destination, booking_date, end_date, booking_time,
                    passenger_count, trip_type, special_requests, fare_type, distance_km, rate_per_km, total_amount, status
                 ) VALUES (
                    :customer_id, :pickup, :destination, :booking_date, :end_date, :booking_time,
                    :passengers, :trip_type, :notes, :fare_type, :distance_km, :rate_per_km, :amount, :status
                 )'
            );
            $stmt->execute([
                ':customer_id' => $customerId,
                ':pickup' => trim((string) $input['pickup']),
                ':destination' => trim((string) $input['destination']),
                ':booking_date' => trim((string) $input['date']),
                ':end_date' => trim((string) $input['trip_type']) === self::MULTI_DAY ? trim((string) $input['end_date']) : null,
                ':booking_time' => $time,
                ':passengers' => (int) $input['passengers'],
                ':trip_type' => trim((string) $input['trip_type']),
                ':notes' => $notes === '' ? null : $notes,
                ':fare_type' => $fareType,
                ':distance_km' => number_format($distance, 1, '.', ''),
                ':rate_per_km' => number_format($rate, 2, '.', ''),
                ':amount' => number_format($amount, 2, '.', ''),
                ':status' => 'PENDING',
            ]);
            $id = (int) $this->db->lastInsertId();

            $pay = $this->db->prepare(
                'INSERT INTO payments (booking_id, amount, payment_reference, payment_method, payment_status, payment_date)
                 VALUES (:booking_id, :amount, NULL, :method, \'PENDING\', NULL)'
            );
            $pay->execute([
                ':booking_id' => $id,
                ':amount' => number_format($amount, 2, '.', ''),
                ':method' => 'PayHere',
            ]);
            $this->db->commit();

            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function applyGatewayPayment(int $bookingId, string $status, string $reference, string $method, string $paidAmount): bool
    {
        if (!in_array($status, ['SUCCESS', 'FAILED', 'CANCELLED', 'PENDING'], true)) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT payment_status, amount FROM payments WHERE booking_id = :id LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([':id' => $bookingId]);
            $row = $stmt->fetch();
            if (!$row) {
                $this->db->rollBack();
                return false;
            }
            if ($row['payment_status'] === 'SUCCESS') {
                $this->db->commit();
                return $status === 'SUCCESS';
            }
            $paidAmount = str_replace(',', '', $paidAmount);
            if ($status === 'SUCCESS' && number_format((float) $row['amount'], 2, '.', '') !== number_format((float) $paidAmount, 2, '.', '')) {
                $this->db->rollBack();
                return false;
            }
            if ($status === 'PENDING') {
                $this->db->commit();
                return true;
            }

            $this->db->prepare(
                'UPDATE payments
                 SET payment_status = :status, payment_reference = :reference, payment_method = :method,
                     payment_date = CASE WHEN :paid = 1 THEN NOW() ELSE payment_date END
                 WHERE booking_id = :id'
            )->execute([
                ':status' => $status,
                ':reference' => $reference === '' ? null : substr($reference, 0, 100),
                ':method' => substr($method, 0, 50),
                ':paid' => $status === 'SUCCESS' ? 1 : 0,
                ':id' => $bookingId,
            ]);
            $this->db->commit();

            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare($this->selectSql() . ' WHERE b.booking_id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function forCustomer(int $userId, ?string $statusLabel = null): array
    {
        $sql = $this->selectSql() . ' WHERE c.user_id = :user_id';
        $params = [':user_id' => $userId];
        $code = self::statusCode($statusLabel);
        if ($code !== null) {
            $sql .= ' AND b.status = :status';
            $params[':status'] = $code;
        }
        $sql .= ' ORDER BY b.booking_date DESC, b.booking_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function all(?string $statusLabel = null, int $limit = 0): array
    {
        $sql = $this->selectSql();
        $params = [];
        $code = self::statusCode($statusLabel);
        if ($code !== null) {
            $sql .= ' WHERE b.status = :status';
            $params[':status'] = $code;
        }
        $sql .= ' ORDER BY b.created_at DESC, b.booking_id DESC';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function countStatus(string $status): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM bookings WHERE status = :status');
        $stmt->execute([':status' => $status]);

        return (int) $stmt->fetchColumn();
    }

    public function countTripsOn(string $date): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM trips t
             INNER JOIN bookings b ON b.booking_id = t.booking_id
             WHERE :date BETWEEN b.booking_date AND COALESCE(b.end_date, b.booking_date) AND t.trip_status <> :cancelled'
        );
        $stmt->execute([':date' => $date, ':cancelled' => 'CANCELLED']);

        return (int) $stmt->fetchColumn();
    }

    public function countActiveTrips(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM trips WHERE trip_status = 'IN_PROGRESS'");

        return (int) $stmt->fetchColumn();
    }

    public function reject(int $id): ?string
    {
        $booking = $this->find($id);
        if ($booking === null) {
            return 'That booking could not be found.';
        }
        if (!in_array($booking['status'], ['PENDING', 'APPROVED'], true) || !empty($booking['trip_id'])) {
            return 'Only a booking that is still waiting for assignment can be rejected.';
        }
        $stmt = $this->db->prepare("UPDATE bookings SET status = 'REJECTED' WHERE booking_id = :id");
        $stmt->execute([':id' => $id]);

        return null;
    }

    public function availableVehicles(string $date, string $lastDay, int $passengers): array
    {
        $stmt = $this->db->prepare(
            'SELECT vehicle_id, registration_number, make, model, vehicle_type, capacity, status
             FROM vehicles
             WHERE status = \'AVAILABLE\'
               AND capacity >= :passengers
               AND vehicle_id NOT IN (
                    SELECT t.vehicle_id
                    FROM trips t
                    INNER JOIN bookings b ON b.booking_id = t.booking_id
                    WHERE b.booking_date <= :last_day
                      AND COALESCE(b.end_date, b.booking_date) >= :first_day
                      AND t.trip_status IN (\'ASSIGNED\', \'IN_PROGRESS\')
               )
             ORDER BY capacity ASC, registration_number ASC'
        );
        $stmt->execute([':passengers' => $passengers, ':first_day' => $date, ':last_day' => $lastDay]);

        return $stmt->fetchAll();
    }

    public function availableDrivers(string $date, string $lastDay): array
    {
        $stmt = $this->db->prepare(
            'SELECT d.driver_id, d.license_number, d.license_expiry_date, u.full_name, u.phone
             FROM drivers d
             INNER JOIN users u ON u.user_id = d.user_id
             WHERE u.account_status = \'ACTIVE\'
               AND d.availability_status = \'AVAILABLE\'
               AND d.license_expiry_date >= :licence_day
               AND d.driver_id NOT IN (
                    SELECT t.driver_id
                    FROM trips t
                    INNER JOIN bookings b ON b.booking_id = t.booking_id
                    WHERE b.booking_date <= :last_day
                      AND COALESCE(b.end_date, b.booking_date) >= :first_day
                      AND t.trip_status IN (\'ASSIGNED\', \'IN_PROGRESS\')
               )
             ORDER BY u.full_name ASC'
        );
        $stmt->execute([':licence_day' => $lastDay, ':first_day' => $date, ':last_day' => $lastDay]);

        return $stmt->fetchAll();
    }

    public function assign(int $bookingId, int $vehicleId, int $driverId): ?string
    {
        $this->db->beginTransaction();
        try {
            $booking = $this->lockBooking($bookingId);
            if ($booking === null) {
                $this->db->rollBack();
                return 'That booking could not be found.';
            }
            if (!in_array($booking['status'], ['PENDING', 'APPROVED'], true)) {
                $this->db->rollBack();
                return 'This booking is no longer waiting for a vehicle and driver.';
            }
            $payment = $this->db->prepare('SELECT payment_status FROM payments WHERE booking_id = :id LIMIT 1 FOR UPDATE');
            $payment->execute([':id' => $bookingId]);
            if ((string) $payment->fetchColumn() !== 'SUCCESS') {
                $this->db->rollBack();
                return 'This booking cannot be assigned until the PayHere payment succeeds.';
            }

            $vehicle = $this->lockVehicle($vehicleId);
            $driver = $this->lockDriver($driverId);
            $date = (string) $booking['booking_date'];
            $lastDay = self::lastDay($booking);
            $passengers = (int) $booking['passenger_count'];

            if ($vehicle === null || $vehicle['status'] !== 'AVAILABLE') {
                $this->db->rollBack();
                return 'That vehicle is not available.';
            }
            if ((int) $vehicle['capacity'] < $passengers) {
                $this->db->rollBack();
                return 'That vehicle does not have enough seats for this booking.';
            }
            if ($this->vehicleBusy($vehicleId, $date, $lastDay)) {
                $this->db->rollBack();
                return 'That vehicle is already assigned on ' . ($lastDay === $date ? 'this date.' : 'one of these dates.');
            }
            if ($driver === null || ($driver['account_status'] ?? '') !== 'ACTIVE' || $driver['availability_status'] !== 'AVAILABLE') {
                $this->db->rollBack();
                return 'That driver is not available.';
            }
            if ((string) $driver['license_expiry_date'] < $lastDay) {
                $this->db->rollBack();
                return 'That driver\'s licence expires before the trip ends.';
            }
            if ($this->driverBusy($driverId, $date, $lastDay)) {
                $this->db->rollBack();
                return 'That driver is already assigned on ' . ($lastDay === $date ? 'this date.' : 'one of these dates.');
            }

            $trip = $this->db->prepare(
                'INSERT INTO trips (booking_id, vehicle_id, driver_id, trip_status)
                 VALUES (:booking_id, :vehicle_id, :driver_id, \'ASSIGNED\')'
            );
            $trip->execute([
                ':booking_id' => $bookingId,
                ':vehicle_id' => $vehicleId,
                ':driver_id' => $driverId,
            ]);
            $update = $this->db->prepare("UPDATE bookings SET status = 'ASSIGNED' WHERE booking_id = :id");
            $update->execute([':id' => $bookingId]);
            $this->db->commit();

            return null;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($e instanceof PDOException && $e->getCode() === '23000') {
                return 'This booking already has a vehicle and driver.';
            }
            throw $e;
        }
    }

    public function startTrip(int $driverId, int $tripId, string $reading): ?string
    {
        $odometer = $this->reading($reading);
        if ($odometer === null) {
            return 'Enter the starting odometer in kilometres.';
        }

        $this->db->beginTransaction();
        try {
            $trip = $this->lockTrip($tripId, $driverId);
            if ($trip === null) {
                $this->db->rollBack();
                return 'That trip could not be found.';
            }
            if ($trip['trip_status'] !== 'ASSIGNED') {
                $this->db->rollBack();
                return 'Only an assigned trip can be started.';
            }
            if ($this->driverHasActiveTrip($driverId, $tripId)) {
                $this->db->rollBack();
                return 'Finish the trip that is already in progress first.';
            }
            if ($this->recordHasActiveTrip('vehicle_id', (int) $trip['vehicle_id'], $tripId)) {
                $this->db->rollBack();
                return 'This vehicle is already on another trip.';
            }

            $vehicle = $this->lockVehicle((int) $trip['vehicle_id']);
            if ($vehicle === null || in_array($vehicle['status'], ['MAINTENANCE', 'INACTIVE'], true)) {
                $this->db->rollBack();
                return 'This vehicle cannot start a trip while it is inactive or in maintenance.';
            }
            if ($odometer < (float) $vehicle['current_odometer']) {
                $this->db->rollBack();
                return 'The starting reading cannot be lower than the vehicle mileage of ' . $this->formatKm((float) $vehicle['current_odometer']) . ' km.';
            }

            $this->db->prepare(
                'UPDATE trips
                 SET trip_status = \'IN_PROGRESS\', start_time = NOW(), start_odometer = :odometer
                 WHERE trip_id = :id'
            )->execute([':odometer' => $odometer, ':id' => $tripId]);
            $this->db->prepare("UPDATE bookings SET status = 'IN_PROGRESS' WHERE booking_id = :id")
                ->execute([':id' => $trip['booking_id']]);
            $this->db->prepare("UPDATE vehicles SET status = 'ASSIGNED' WHERE vehicle_id = :id")
                ->execute([':id' => $trip['vehicle_id']]);
            $this->db->prepare("UPDATE drivers SET availability_status = 'ASSIGNED' WHERE driver_id = :id")
                ->execute([':id' => $driverId]);
            $this->db->commit();

            return null;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function completeTrip(int $driverId, int $tripId, string $reading, string $remarks): ?string
    {
        $odometer = $this->reading($reading);
        if ($odometer === null) {
            return 'Enter the ending odometer in kilometres.';
        }
        $remarks = trim(strip_tags($remarks));
        if (strlen($remarks) > 1000) {
            return 'Remarks must be 1000 characters or fewer.';
        }

        $this->db->beginTransaction();
        try {
            $trip = $this->lockTrip($tripId, $driverId);
            if ($trip === null) {
                $this->db->rollBack();
                return 'That trip could not be found.';
            }
            if ($trip['trip_status'] !== 'IN_PROGRESS' || $trip['start_odometer'] === null) {
                $this->db->rollBack();
                return 'Record a starting odometer before completing the trip.';
            }
            $start = (float) $trip['start_odometer'];
            if ($odometer < $start) {
                $this->db->rollBack();
                return 'The ending reading cannot be lower than the starting reading of ' . $this->formatKm($start) . ' km.';
            }

            $vehicle = $this->lockVehicle((int) $trip['vehicle_id']);
            if ($vehicle !== null && $odometer < (float) $vehicle['current_odometer']) {
                $this->db->rollBack();
                return 'The ending reading cannot be lower than the vehicle mileage.';
            }

            $this->db->prepare(
                'UPDATE trips
                 SET trip_status = \'COMPLETED\', end_time = NOW(), end_odometer = :odometer,
                     distance = :distance, remarks = :remarks
                 WHERE trip_id = :id'
            )->execute([
                ':odometer' => $odometer,
                ':distance' => $odometer - $start,
                ':remarks' => $remarks === '' ? null : $remarks,
                ':id' => $tripId,
            ]);
            $this->db->prepare("UPDATE bookings SET status = 'COMPLETED' WHERE booking_id = :id")
                ->execute([':id' => $trip['booking_id']]);
            if ($vehicle !== null) {
                $this->db->prepare(
                    'UPDATE vehicles
                     SET current_odometer = :odometer,
                         status = CASE WHEN status = \'ASSIGNED\' THEN \'AVAILABLE\' ELSE status END
                     WHERE vehicle_id = :id'
                )->execute([':odometer' => $odometer, ':id' => $trip['vehicle_id']]);
            }
            $this->db->prepare(
                'UPDATE drivers
                 SET availability_status = \'AVAILABLE\'
                 WHERE driver_id = :id AND availability_status = \'ASSIGNED\''
            )->execute([':id' => $driverId]);
            $this->db->commit();

            return null;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function recordLocation(int $driverId, int $tripId, float $latitude, float $longitude): ?string
    {
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180 || ($latitude === 0.0 && $longitude === 0.0)) {
            return 'That location is not valid.';
        }

        $this->db->beginTransaction();
        try {
            $trip = $this->lockTrip($tripId, $driverId);
            if ($trip === null) {
                $this->db->rollBack();
                return 'That trip could not be found.';
            }
            if ($trip['trip_status'] !== 'IN_PROGRESS') {
                $this->db->rollBack();
                return 'Location can be shared only while the trip is in progress.';
            }

            $age = $this->db->prepare(
                'SELECT TIMESTAMPDIFF(SECOND, recorded_time, NOW())
                 FROM location_records
                 WHERE trip_id = :trip_id
                 ORDER BY location_id DESC
                 LIMIT 1'
            );
            $age->execute([':trip_id' => $tripId]);
            $seconds = $age->fetchColumn();
            if ($seconds !== false && $seconds !== null && (int) $seconds < 10) {
                $this->db->commit();
                return null;
            }

            $this->db->prepare(
                'INSERT INTO location_records (trip_id, latitude, longitude)
                 VALUES (:trip_id, :latitude, :longitude)'
            )->execute([
                ':trip_id' => $tripId,
                ':latitude' => number_format($latitude, 7, '.', ''),
                ':longitude' => number_format($longitude, 7, '.', ''),
            ]);
            $this->db->commit();

            return null;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function latestLocation(int $tripId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT latitude, longitude, recorded_time
             FROM location_records
             WHERE trip_id = :trip_id
             ORDER BY location_id DESC
             LIMIT 1'
        );
        $stmt->execute([':trip_id' => $tripId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function assignedTripForDriver(int $driverId): ?array
    {
        $stmt = $this->db->prepare(
            $this->tripSql() . " WHERE t.driver_id = :driver_id AND t.trip_status = 'ASSIGNED' ORDER BY b.booking_date ASC, b.booking_time ASC LIMIT 1"
        );
        $stmt->execute([':driver_id' => $driverId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function activeTripForDriver(int $driverId): ?array
    {
        $stmt = $this->db->prepare(
            $this->tripSql() . " WHERE t.driver_id = :driver_id AND t.trip_status = 'IN_PROGRESS' ORDER BY t.trip_id DESC LIMIT 1"
        );
        $stmt->execute([':driver_id' => $driverId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function tripByBooking(int $bookingId): ?array
    {
        $stmt = $this->db->prepare($this->tripSql() . ' WHERE t.booking_id = :booking_id LIMIT 1');
        $stmt->execute([':booking_id' => $bookingId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function inProgressForCustomer(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            $this->tripSql() . " WHERE c.user_id = :user_id AND t.trip_status = 'IN_PROGRESS' ORDER BY t.start_time DESC LIMIT 1"
        );
        $stmt->execute([':user_id' => $userId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function inProgressTrips(): array
    {
        $stmt = $this->db->query(
            $this->tripSql() . " WHERE t.trip_status = 'IN_PROGRESS' ORDER BY t.start_time DESC"
        );

        return $stmt->fetchAll();
    }

    public function tripsForDriver(int $driverId, string $tab = 'all'): array
    {
        $sql = $this->tripSql() . ' WHERE t.driver_id = :driver_id';
        $params = [':driver_id' => $driverId];
        $status = match ($tab) {
            'upcoming' => 'ASSIGNED',
            'in-progress' => 'IN_PROGRESS',
            'completed' => 'COMPLETED',
            default => null,
        };
        if ($status !== null) {
            $sql .= ' AND t.trip_status = :status';
            $params[':status'] = $status;
        }
        $sql .= ' ORDER BY b.booking_date ASC, b.booking_time ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function tripsForCustomer(int $userId, string $tab): array
    {
        $statuses = match ($tab) {
            'upcoming' => ['ASSIGNED'],
            'in-progress' => ['IN_PROGRESS'],
            'completed' => ['COMPLETED', 'CANCELLED'],
            default => [],
        };
        if ($statuses === []) {
            return [];
        }

        $sql = $this->tripSql() . ' WHERE c.user_id = :user_id AND t.trip_status IN (';
        $params = [':user_id' => $userId];
        $marks = [];
        foreach ($statuses as $index => $status) {
            $key = ':status' . $index;
            $marks[] = $key;
            $params[$key] = $status;
        }
        $direction = $tab === 'completed' ? 'DESC' : 'ASC';
        $sql .= implode(', ', $marks) . ') ORDER BY b.booking_date ' . $direction . ', b.booking_time ' . $direction;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function allTrips(): array
    {
        $stmt = $this->db->query($this->tripSql() . ' ORDER BY b.booking_date DESC, b.booking_time DESC');

        return $stmt->fetchAll();
    }

    /** Add columns that a database made from an older schema.sql does not have yet. */
    private function ensureColumns(): void
    {
        static $ready = false;
        if ($ready) {
            return;
        }
        $ready = true;
        $present = $this->db->query(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bookings'"
        )->fetchAll(PDO::FETCH_COLUMN);
        $present = array_map(static fn (mixed $name): string => strtolower((string) $name), $present);
        $anchor = 'special_requests';
        $columns = [
            'fare_type' => 'VARCHAR(50) NULL',
            'distance_km' => 'DECIMAL(10,1) NULL',
            'rate_per_km' => 'DECIMAL(10,2) NULL',
            'end_date' => 'DATE NULL',
        ];
        foreach ($columns as $name => $definition) {
            if (in_array($name, $present, true)) {
                $anchor = $name;
                continue;
            }
            $position = in_array($anchor, $present, true) ? ' AFTER `' . $anchor . '`' : '';
            $this->db->exec('ALTER TABLE bookings ADD COLUMN `' . $name . '` ' . $definition . $position);
            $present[] = $name;
            $anchor = $name;
        }
    }

    private function selectSql(): string
    {
        return 'SELECT b.*, u.full_name AS customer_name, u.phone AS customer_phone, u.email AS customer_email,
                    t.trip_id, t.trip_status, t.vehicle_id, t.driver_id,
                    v.registration_number, v.make AS vehicle_make, v.model AS vehicle_model, v.vehicle_type,
                    du.full_name AS driver_name, du.phone AS driver_phone,
                    p.payment_status, p.payment_reference
             FROM bookings b
             INNER JOIN customers c ON c.customer_id = b.customer_id
             INNER JOIN users u ON u.user_id = c.user_id
             LEFT JOIN trips t ON t.booking_id = b.booking_id
             LEFT JOIN vehicles v ON v.vehicle_id = t.vehicle_id
             LEFT JOIN drivers d ON d.driver_id = t.driver_id
             LEFT JOIN users du ON du.user_id = d.user_id
             LEFT JOIN payments p ON p.booking_id = b.booking_id';
    }

    private function tripSql(): string
    {
        return 'SELECT t.*, b.booking_id, b.pickup_location, b.destination, b.booking_date, b.end_date, b.booking_time,
                    b.passenger_count, b.trip_type, b.special_requests, b.status AS booking_status,
                    c.user_id AS customer_user_id, u.full_name AS customer_name, u.phone AS customer_phone,
                    v.registration_number, v.make AS vehicle_make, v.model AS vehicle_model, v.current_odometer,
                    du.full_name AS driver_name, du.phone AS driver_phone
             FROM trips t
             INNER JOIN bookings b ON b.booking_id = t.booking_id
             INNER JOIN customers c ON c.customer_id = b.customer_id
             INNER JOIN users u ON u.user_id = c.user_id
             INNER JOIN vehicles v ON v.vehicle_id = t.vehicle_id
             INNER JOIN drivers d ON d.driver_id = t.driver_id
             INNER JOIN users du ON du.user_id = d.user_id';
    }

    private function lockTrip(int $tripId, int $driverId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM trips WHERE trip_id = :id AND driver_id = :driver_id LIMIT 1 FOR UPDATE'
        );
        $stmt->execute([':id' => $tripId, ':driver_id' => $driverId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    private function driverHasActiveTrip(int $driverId, int $exceptTripId): bool
    {
        return $this->recordHasActiveTrip('driver_id', $driverId, $exceptTripId);
    }

    private function recordHasActiveTrip(string $column, int $id, int $exceptTripId): bool
    {
        if (!in_array($column, ['driver_id', 'vehicle_id'], true)) {
            return false;
        }
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM trips
             WHERE $column = :id AND trip_id <> :trip_id AND trip_status = 'IN_PROGRESS'"
        );
        $stmt->execute([':id' => $id, ':trip_id' => $exceptTripId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    private function reading(string $value): ?float
    {
        $value = str_replace(',', '', trim($value));
        if (!preg_match('/^\d+(\.\d)?$/', $value) || (float) $value > 9999999) {
            return null;
        }

        return (float) $value;
    }

    private function formatKm(float $value): string
    {
        return fmod($value, 1.0) === 0.0 ? number_format($value, 0) : number_format($value, 1);
    }

    private function lockBooking(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM bookings WHERE booking_id = :id LIMIT 1 FOR UPDATE');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    private function lockVehicle(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM vehicles WHERE vehicle_id = :id LIMIT 1 FOR UPDATE');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    private function lockDriver(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, u.account_status
             FROM drivers d
             INNER JOIN users u ON u.user_id = d.user_id
             WHERE d.driver_id = :id
             LIMIT 1
             FOR UPDATE'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    private function vehicleBusy(int $vehicleId, string $date, string $lastDay): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM trips t
             INNER JOIN bookings b ON b.booking_id = t.booking_id
             WHERE t.vehicle_id = :vehicle_id
               AND b.booking_date <= :last_day
               AND COALESCE(b.end_date, b.booking_date) >= :first_day
               AND t.trip_status IN (\'ASSIGNED\', \'IN_PROGRESS\')'
        );
        $stmt->execute([':vehicle_id' => $vehicleId, ':first_day' => $date, ':last_day' => $lastDay]);

        return (int) $stmt->fetchColumn() > 0;
    }

    private function driverBusy(int $driverId, string $date, string $lastDay): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM trips t
             INNER JOIN bookings b ON b.booking_id = t.booking_id
             WHERE t.driver_id = :driver_id
               AND b.booking_date <= :last_day
               AND COALESCE(b.end_date, b.booking_date) >= :first_day
               AND t.trip_status IN (\'ASSIGNED\', \'IN_PROGRESS\')'
        );
        $stmt->execute([':driver_id' => $driverId, ':first_day' => $date, ':last_day' => $lastDay]);

        return (int) $stmt->fetchColumn() > 0;
    }

    private function validDate(string $value): bool
    {
        $date = DateTime::createFromFormat('Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
