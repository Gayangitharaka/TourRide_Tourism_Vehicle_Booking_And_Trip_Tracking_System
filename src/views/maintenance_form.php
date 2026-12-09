<?php
/** Add or edit a maintenance record. Expects $formAction, $cancelUrl, $vehicles, $old, $errors, $history, $editing. */
$field = static function (string $key) use ($old): string {
    return (string) ($old[$key] ?? '');
};
$selectedVehicle = (int) $field('vehicle_id');
$schedules = $schedules ?? [];
$knownServices = array_column($schedules, 'service_name');
$currentService = $field('maintenance_type');
$customService = $currentService !== '' && $currentService !== 'Other' && !in_array($currentService, $knownServices, true);
$intervals = [];
$groupedServices = [];
foreach ($schedules as $schedule) {
    $intervals[$schedule['service_name']] = (int) $schedule['interval_km'];
    $groupedServices[(int) $schedule['interval_km']][] = $schedule;
}
$formParams = [];
if (!empty($recordId)) {
    $formParams['id'] = (int) $recordId;
}
if (!empty($backDue)) {
    $formParams['back'] = 'due';
}
$formTarget = $formAction . ($formParams === [] ? '' : '?' . http_build_query($formParams));
?>
<form class="form-card" method="post" action="<?= e($formTarget) ?>">
  <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['general']) ?></div>
  <?php endif; ?>
  <div class="form-grid">
    <div class="form-group">
      <label class="form-label" for="vehicle_id">Vehicle *</label>
      <select class="form-control<?= isset($errors['vehicle_id']) ? ' is-invalid' : '' ?>" id="vehicle_id" name="vehicle_id" required>
        <option value="">Choose a vehicle</option>
        <?php foreach ($vehicles as $vehicle): ?>
          <option value="<?= (int) $vehicle['vehicle_id'] ?>" data-odometer="<?= e(ServiceSchedule::kmInput((float) $vehicle['current_odometer'])) ?>" <?= $selectedVehicle === (int) $vehicle['vehicle_id'] ? 'selected' : '' ?>>
            <?= e(MaintenanceRecord::vehicleName($vehicle)) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <?php if (isset($errors['vehicle_id'])): ?><div class="form-error"><?= e($errors['vehicle_id']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="maintenance_type">Service *</label>
      <select class="form-control<?= isset($errors['maintenance_type']) ? ' is-invalid' : '' ?>" id="maintenance_type" name="maintenance_type" required>
        <option value="">Choose a service</option>
        <?php if ($customService): ?>
          <option value="<?= e($currentService) ?>" selected><?= e($currentService) ?></option>
        <?php endif; ?>
        <?php foreach ($groupedServices as $interval => $group): ?>
          <optgroup label="Every <?= e(number_format((int) $interval)) ?> km">
            <?php foreach ($group as $schedule): ?>
              <option value="<?= e($schedule['service_name']) ?>" <?= $currentService === $schedule['service_name'] ? 'selected' : '' ?>><?= e($schedule['service_name']) ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endforeach; ?>
        <option value="Other" <?= $currentService === 'Other' ? 'selected' : '' ?>>Other</option>
      </select>
      <?php if (isset($errors['maintenance_type'])): ?><div class="form-error"><?= e($errors['maintenance_type']) ?></div><?php endif; ?>
    </div>
    <div class="form-group" id="other-service-wrap" <?= $currentService === 'Other' ? '' : 'hidden' ?>>
      <label class="form-label" for="other_service">Other service *</label>
      <input class="form-control" id="other_service" name="other_service" placeholder="Describe the repair" value="<?= e($field('other_service')) ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="service_date">Service Date *</label>
      <input class="form-control<?= isset($errors['service_date']) ? ' is-invalid' : '' ?>" id="service_date" type="date" name="service_date" required value="<?= e($field('service_date')) ?>" />
      <?php if (isset($errors['service_date'])): ?><div class="form-error"><?= e($errors['service_date']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="mileage">Mileage (km) *</label>
      <input class="form-control<?= isset($errors['mileage']) ? ' is-invalid' : '' ?>" id="mileage" name="mileage" inputmode="decimal" required placeholder="e.g. 45200" value="<?= e($field('mileage')) ?>" />
      <?php if (isset($errors['mileage'])): ?><div class="form-error"><?= e($errors['mileage']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="next_service_date">Next Service Date</label>
      <input class="form-control<?= isset($errors['next_service_date']) ? ' is-invalid' : '' ?>" id="next_service_date" type="date" name="next_service_date" value="<?= e($field('next_service_date')) ?>" />
      <?php if (isset($errors['next_service_date'])): ?><div class="form-error"><?= e($errors['next_service_date']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="next_service_mileage">Next Service Mileage (km)</label>
      <input class="form-control<?= isset($errors['next_service_mileage']) ? ' is-invalid' : '' ?>" id="next_service_mileage" name="next_service_mileage" inputmode="decimal" placeholder="e.g. 50000" value="<?= e($field('next_service_mileage')) ?>" />
      <?php if (isset($errors['next_service_mileage'])): ?><div class="form-error"><?= e($errors['next_service_mileage']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="vehicle_status">Vehicle status</label>
      <select class="form-control<?= isset($errors['vehicle_status']) ? ' is-invalid' : '' ?>" id="vehicle_status" name="vehicle_status">
        <option value="" <?= $field('vehicle_status') === '' ? 'selected' : '' ?>>Keep the current status</option>
        <option value="AVAILABLE" <?= $field('vehicle_status') === 'AVAILABLE' ? 'selected' : '' ?>>Available</option>
        <option value="MAINTENANCE" <?= $field('vehicle_status') === 'MAINTENANCE' ? 'selected' : '' ?>>Under maintenance</option>
      </select>
      <?php if (isset($errors['vehicle_status'])): ?><div class="form-error"><?= e($errors['vehicle_status']) ?></div><?php endif; ?>
    </div>
    <div class="form-group span-2">
      <label class="form-label" for="remarks">Remarks</label>
      <textarea class="form-control<?= isset($errors['remarks']) ? ' is-invalid' : '' ?>" id="remarks" name="remarks" placeholder="Parts replaced, workshop, or follow-up"><?= e($field('remarks')) ?></textarea>
      <?php if (isset($errors['remarks'])): ?><div class="form-error"><?= e($errors['remarks']) ?></div><?php endif; ?>
    </div>
  </div>
  <div class="form-actions">
    <a class="btn btn-outline" href="<?= e($cancelUrl) ?>">Cancel</a>
    <button class="btn btn-primary" type="submit"><?= !empty($editing) ? 'Update Record' : 'Save Record' ?></button>
  </div>
</form>
<script>
(function () {
  var intervals = <?= json_encode($intervals, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var editing = <?= !empty($editing) ? 'true' : 'false' ?>;
  var service = document.getElementById('maintenance_type');
  var otherWrap = document.getElementById('other-service-wrap');
  var other = document.getElementById('other_service');
  var mileage = document.getElementById('mileage');
  var next = document.getElementById('next_service_mileage');
  var vehicle = document.getElementById('vehicle_id');
  function syncOther() {
    var isOther = service.value === 'Other';
    otherWrap.hidden = !isOther;
    other.required = isOther;
  }
  function syncNext() {
    var interval = intervals[service.value];
    var reading = parseFloat(mileage.value);
    if (!interval || !isFinite(reading)) return;
    next.value = String(Math.round((reading + interval) * 10) / 10);
  }
  service.addEventListener('change', function () {
    syncOther();
    syncNext();
  });
  mileage.addEventListener('change', syncNext);
  vehicle.addEventListener('change', function () {
    if (editing) return;
    var option = vehicle.options[vehicle.selectedIndex];
    var odometer = option ? option.getAttribute('data-odometer') : '';
    if (odometer) mileage.value = odometer;
    syncNext();
  });
  syncOther();
})();
</script>
<?php if ($history !== []): ?>
  <section class="table-card" style="margin-top:1rem;">
    <div class="toolbar" style="padding:1rem 1rem 0;"><h2 style="color:var(--primary);font-size:1.1rem;">Service history</h2></div>
    <table class="data-table">
      <thead><tr><th>ID</th><th>Service</th><th>Date</th><th>Mileage</th><th>Next</th></tr></thead>
      <tbody>
        <?php foreach ($history as $row): ?>
          <tr>
            <td><a href="<?= e($formAction) ?>?id=<?= (int) $row['maintenance_id'] ?><?= !empty($backDue) ? '&back=due' : '' ?>"><?= e(MaintenanceRecord::reference((int) $row['maintenance_id'])) ?></a></td>
            <td><?= e($row['maintenance_type']) ?></td>
            <td><?= e(date('d M Y', strtotime((string) $row['service_date']))) ?></td>
            <td><?= e(ui_km($row['mileage'])) ?></td>
            <td><?= !empty($row['next_service_date']) ? e(date('d M Y', strtotime((string) $row['next_service_date']))) : '—' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
<?php endif; ?>
