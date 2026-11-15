<?php
/**
 * Static sample data taken from the TourRide Figma frames.
 * Used so every screen can be navigated before the backend is connected.
 */

function sample_catalog(): array
{
    return [
        [
            'id' => 'corolla',
            'name' => 'Toyota Corolla',
            'type' => 'Sedan',
            'seats' => 4,
            'price' => 8500,
            'feature' => 'Air Conditioning',
            'reg' => 'CBA 1234',
        ],
        [
            'id' => 'rav4',
            'name' => 'Toyota RAV4',
            'type' => 'SUV',
            'seats' => 5,
            'price' => 12500,
            'feature' => 'Air Conditioning',
            'reg' => 'ABC 5678',
        ],
        [
            'id' => 'staria',
            'name' => 'Hyundai Staria',
            'type' => 'Van',
            'seats' => 10,
            'price' => 18000,
            'feature' => 'Air Conditioning',
            'reg' => 'PD 1111',
        ],
    ];
}

function sample_catalog_item(string $id): array
{
    foreach (sample_catalog() as $vehicle) {
        if ($vehicle['id'] === $id) {
            return $vehicle;
        }
    }
    return sample_catalog()[0];
}

function sample_customer_bookings(): array
{
    return [
        [
            'id' => 'BK001',
            'date' => '12 Oct 2026',
            'time' => '10:00 AM',
            'type' => 'Airport Transfer',
            'route' => 'Airport → Kandy',
            'pickup' => 'Bandaranaike International Airport',
            'destination' => 'Kandy',
            'status' => 'Completed',
            'vehicle' => 'Toyota Corolla',
            'vehicle_meta' => 'Sedan · 4 Seats',
            'reg' => 'CAB-1234',
            'driver' => 'Kamal Perera',
            'passengers' => 2,
            'amount' => 8500,
        ],
        [
            'id' => 'BK002',
            'date' => '15 Oct 2026',
            'time' => '08:00 AM',
            'type' => 'Day Tour',
            'route' => 'Kandy → Ella',
            'pickup' => 'Kandy',
            'destination' => 'Ella',
            'status' => 'Pending',
            'vehicle' => 'Toyota RAV4',
            'vehicle_meta' => 'SUV · 5 Seats',
            'reg' => 'ABC 5678',
            'driver' => 'Unassigned',
            'passengers' => 3,
            'amount' => 12500,
        ],
        [
            'id' => 'BK003',
            'date' => '18 Oct 2026',
            'time' => '10:00 AM',
            'type' => 'Multi-day Tour',
            'route' => 'Colombo → Galle',
            'pickup' => 'Colombo',
            'destination' => 'Galle',
            'status' => 'In Progress',
            'vehicle' => 'Toyota Corolla',
            'vehicle_meta' => 'Sedan · 4 Seats',
            'reg' => 'CAB-1234',
            'driver' => 'Kamal Perera',
            'passengers' => 2,
            'amount' => 18500,
        ],
        [
            'id' => 'BK004',
            'date' => '20 Oct 2026',
            'time' => '06:30 PM',
            'type' => 'Airport Transfer',
            'route' => 'Kandy → Airport',
            'pickup' => 'Kandy',
            'destination' => 'Bandaranaike International Airport',
            'status' => 'Cancelled',
            'vehicle' => 'Hyundai Staria',
            'vehicle_meta' => 'Van · 10 Seats',
            'reg' => 'PD 1111',
            'driver' => 'Nimal Silva',
            'passengers' => 6,
            'amount' => 18000,
        ],
    ];
}

function sample_customer_booking(string $id): ?array
{
    foreach (sample_customer_bookings() as $booking) {
        if ($booking['id'] === $id) {
            return $booking;
        }
    }
    return null;
}

function sample_driver_trips(): array
{
    return [
        [
            'id' => 'BK001',
            'date' => '10 May 2025',
            'time' => '10:00 AM',
            'route' => 'Airport → Hotel',
            'status' => 'In Progress',
            'tab' => 'in-progress',
            'vehicle' => 'Toyota Corolla',
            'customer' => 'Sarah Perera',
            'start' => '10:00 AM',
            'route_line' => '10 May 2025, City Tour',
            'location' => '10 May 2025',
        ],
        [
            'id' => 'BK005',
            'date' => '12 May 2025',
            'time' => '01:30 AM',
            'route' => 'Hotel → City Tour',
            'status' => 'Upcoming',
            'tab' => 'upcoming',
            'vehicle' => 'Toyota Hiace',
            'customer' => 'John Silva',
            'start' => '01:30 AM',
            'route_line' => '12 May 2025, City Tour',
            'location' => 'Garage',
        ],
        [
            'id' => 'BK006',
            'date' => '15 May 2025',
            'time' => '02:00 PM',
            'route' => 'City Tour → Airport',
            'status' => 'Upcoming',
            'tab' => 'upcoming',
            'vehicle' => 'Toyota Corolla',
            'customer' => 'Nimal Perera',
            'start' => '02:00 PM',
            'route_line' => '15 May 2025, Airport',
            'location' => 'Garage',
        ],
        [
            'id' => 'BK000',
            'date' => '02 May 2025',
            'time' => '09:00 AM',
            'route' => 'Colombo → Kandy',
            'status' => 'Completed',
            'tab' => 'completed',
            'vehicle' => 'Toyota Corolla',
            'customer' => 'David Smith',
            'start' => '09:00 AM',
            'route_line' => '02 May 2025, Kandy',
            'location' => 'Kandy',
        ],
    ];
}

function sample_fleet(): array
{
    return [
        ['id' => 'V001', 'reg' => 'CBA 1234', 'model' => 'Toyota Corolla', 'type' => 'Car', 'fuel' => 'Petrol', 'capacity' => 4, 'status' => 'Available', 'mileage' => '45,000', 'purchased' => '12 Mar 2022'],
        ['id' => 'V002', 'reg' => 'KDA 5678', 'model' => 'Toyota Hiace', 'type' => 'Van', 'fuel' => 'Diesel', 'capacity' => 10, 'status' => 'In Service', 'mileage' => '72,000', 'purchased' => '04 Aug 2021'],
        ['id' => 'V003', 'reg' => 'ABC 5678', 'model' => 'SUV', 'type' => 'SUV', 'fuel' => 'Petrol', 'capacity' => 5, 'status' => 'In Service', 'mileage' => '38,000', 'purchased' => '19 Jan 2023'],
        ['id' => 'V004', 'reg' => 'PD 1111', 'model' => 'Hyundai Staria', 'type' => 'Van', 'fuel' => 'Diesel', 'capacity' => 10, 'status' => 'Maintenance', 'mileage' => '61,000', 'purchased' => '22 Nov 2022'],
    ];
}

function sample_fleet_item(string $id): ?array
{
    foreach (sample_fleet() as $vehicle) {
        if ($vehicle['id'] === $id) {
            return $vehicle;
        }
    }
    return null;
}

function sample_drivers(): array
{
    return [
        ['id' => 'D001', 'name' => 'Kasun Perera', 'licence' => '012345678', 'expiry' => '12/06/2027', 'phone' => '0771234567', 'status' => 'Available', 'email' => 'kasun@example.com', 'nic' => '901234567V', 'address' => 'No. 12, Colombo Road'],
        ['id' => 'D002', 'name' => 'Nimal Silva', 'licence' => '007654321', 'expiry' => '15/08/2026', 'phone' => '0779876543', 'status' => 'Available', 'email' => 'nimal@example.com', 'nic' => '882211445V', 'address' => 'No. 8, Kandy Road'],
        ['id' => 'D003', 'name' => 'Sampath Wijesinghe', 'licence' => '004561789', 'expiry' => '20/09/2026', 'phone' => '0712345644', 'status' => 'On Trip', 'email' => 'sampath@example.com', 'nic' => '853344221V', 'address' => 'No. 21, Galle Road'],
        ['id' => 'D004', 'name' => 'Ruwan Fernando', 'licence' => '071233288', 'expiry' => '12/09/2027', 'phone' => '0766666891', 'status' => 'Available', 'email' => 'ruwan@example.com', 'nic' => '791122334V', 'address' => 'No. 4, Negombo'],
    ];
}

function sample_driver(string $id): ?array
{
    foreach (sample_drivers() as $driver) {
        if ($driver['id'] === $id) {
            return $driver;
        }
    }
    return null;
}

function sample_admin_bookings(): array
{
    return [
        ['id' => 'BK001', 'customer' => 'John Silva', 'type' => 'Airport Transfer', 'status' => 'Pending', 'date' => '12 Oct 2026', 'route' => 'Airport → Kandy'],
        ['id' => 'BK002', 'customer' => 'Nimal Perera', 'type' => 'Day Tour', 'status' => 'Confirmed', 'date' => '12 Oct 2026', 'route' => 'Kandy → Ella'],
        ['id' => 'BK003', 'customer' => 'Sarah Brown', 'type' => 'Multi-day Tour', 'status' => 'Confirmed', 'date' => '13 Oct 2026', 'route' => 'Colombo → Galle'],
        ['id' => 'BK004', 'customer' => 'David Smith', 'type' => 'Airport Transfer', 'status' => 'In Progress', 'date' => '13 Oct 2026', 'route' => 'Kandy → Airport'],
    ];
}

function sample_maintenance(): array
{
    return [
        ['id' => 'M001', 'vehicle' => 'Toyota Corolla', 'last' => '12 Oct 2026', 'next' => '12 Jan 2027', 'mileage' => '85,000 km', 'status' => 'OK', 'service' => 'Full service'],
        ['id' => 'M002', 'vehicle' => 'Toyota Hiace', 'last' => '10 Jul 2026', 'next' => '17 Oct 2026', 'mileage' => '72,000 km', 'status' => 'Due Soon', 'service' => 'Oil Service'],
        ['id' => 'M003', 'vehicle' => 'Nissan Sunny', 'last' => '08 Oct 2026', 'next' => '08 Jan 2027', 'mileage' => '64,000 km', 'status' => 'OK', 'service' => 'Inspection'],
        ['id' => 'M004', 'vehicle' => 'KIA', 'last' => '05 Jul 2026', 'next' => '18 Oct 2026', 'mileage' => '90,000 km', 'status' => 'Due Soon', 'service' => 'Brake Check'],
        ['id' => 'M005', 'vehicle' => 'BMW', 'last' => '01 Oct 2026', 'next' => '01 Jan 2027', 'mileage' => '45,000 km', 'status' => 'OK', 'service' => 'Full service'],
    ];
}

function sample_due_maintenance(): array
{
    return [
        ['id' => 'T002', 'vehicle' => 'Toyota Hiace', 'mileage' => '78,000', 'next' => '15 Jan 2026', 'days' => 67, 'status' => 'Due Soon'],
        ['id' => 'T006', 'vehicle' => 'Minibus', 'mileage' => '118,000', 'next' => '19 Apr 2026', 'days' => 128, 'status' => 'Due Soon'],
        ['id' => 'T004', 'vehicle' => 'Van', 'mileage' => '65,000', 'next' => '25 May 2026', 'days' => 157, 'status' => 'Due Soon'],
    ];
}

function sample_upcoming_maintenance(): array
{
    return [
        ['reg' => 'CAB-1234', 'service' => 'Oil Service', 'status' => 'Due Soon'],
        ['reg' => 'WP-5678', 'service' => 'Inspection', 'status' => 'Due Soon'],
        ['reg' => 'CAR-9012', 'service' => 'Brake Check', 'status' => 'Due Soon'],
    ];
}
