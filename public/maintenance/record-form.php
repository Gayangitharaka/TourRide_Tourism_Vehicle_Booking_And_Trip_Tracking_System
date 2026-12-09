<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/MaintenanceRecord.php';
require_once __DIR__ . '/../../src/models/ServiceSchedule.php';
require_once __DIR__ . '/../../src/models/Vehicle.php';
ui_guard(ROLE_MAINTENANCE_OFFICER);

$records = new MaintenanceRecord();
$schedule = new ServiceSchedule();
$fleet = new Vehicle();
$vehicles = $fleet->all();
$record = null;
if (($_GET['id'] ?? '') !== '') {
    $record = $records->find((int) $_GET['id']);
    if ($record === null) {
        setFlash('That maintenance record could not be found.', 'error');
        header('Location: ' . BASE_URL . '/maintenance/records.php');
        exit();
    }
}

$selectedId = (int) ($record['vehicle_id'] ?? ($_GET['vehicle'] ?? 0));
$selectedVehicle = $selectedId > 0 ? $fleet->find($selectedId) : null;
$errors = [];
$old = $schedule->initialForm($record, $selectedVehicle, (string) ($_GET['service'] ?? ''));

$backDue = ($_GET['back'] ?? '') === 'due';
$recordsUrl = BASE_URL . '/maintenance/records.php';
$dueUrl = BASE_URL . '/maintenance/due.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('Invalid request. Please try again.', 'error');
        $query = [];
        if ($record) {
            $query['id'] = (int) $record['maintenance_id'];
        }
        if ($backDue) {
            $query['back'] = 'due';
        }
        header('Location: ' . BASE_URL . '/maintenance/record-form.php' . ($query === [] ? '' : '?' . http_build_query($query)));
        exit();
    }
    $old = $schedule->resolveForm($_POST);
    $vehicle = $fleet->find((int) ($old['vehicle_id'] ?? 0));
    $errors = $records->validate($old, $vehicle);
    if ($errors === []) {
        try {
            if ($record) {
                $records->update((int) $record['maintenance_id'], $old);
                $id = (int) $record['maintenance_id'];
                setFlash('Maintenance record updated.', 'success');
            } else {
                $id = $records->create($old);
                setFlash('Maintenance record saved.', 'success');
            }
            header('Location: ' . ($backDue ? $dueUrl : BASE_URL . '/maintenance/record-form.php?id=' . $id));
            exit();
        } catch (Throwable $e) {
            error_log('Maintenance save failed: ' . $e->getMessage());
            $errors['general'] = 'The maintenance record could not be saved. Please try again.';
        }
    }
}

$historyVehicle = (int) ($old['vehicle_id'] ?? 0);
$history = $historyVehicle > 0 ? $records->all($historyVehicle) : [];
$formAction = BASE_URL . '/maintenance/record-form.php';
$cancelUrl = $backDue ? $dueUrl : $recordsUrl;
$recordId = $record['maintenance_id'] ?? null;
$editing = $record !== null;
$schedules = $schedule->all();

ui_open([
    'title' => $record ? 'Edit Maintenance' : 'Record Maintenance',
    'heading' => $record ? 'Maintenance ' . MaintenanceRecord::reference((int) $record['maintenance_id']) : 'Record Maintenance',
    'active' => $backDue ? 'due' : 'records',
    'breadcrumb' => 'Maintenance Officer',
]);
require __DIR__ . '/../../src/views/maintenance_form.php';
ui_close();
