<?php
area('Maintenance');

$state = fn (?int $km, ?int $days) => MaintenanceRecord::attention(['current_odometer' => 50000], [
    'next_service_mileage' => $km === null ? null : 50000 + $km,
    'next_service_date' => $days === null ? null : day($days),
])['code'];
test('Due by mileage: 501 km left is OK, 500 is due soon, 0 is overdue', fn () =>
    same(['OK', 'DUE_SOON', 'OVERDUE'], [$state(501, null), $state(500, null), $state(0, null)]));
test('Due by date: 15 days left is OK, 14 is due soon, yesterday is overdue', fn () =>
    same(['OK', 'DUE_SOON', 'OVERDUE'], [$state(null, 15), $state(null, 14), $state(null, -1)]));
test('A service cannot be dated in the future or below the vehicle mileage', function () {
    $errors = (new MaintenanceRecord())->validate(
        ['maintenance_type' => 'Full service', 'service_date' => day(1), 'mileage' => '49999'],
        ['current_odometer' => 50000, 'status' => 'AVAILABLE']
    );
    same(['service_date', 'mileage'], array_keys($errors));
});
