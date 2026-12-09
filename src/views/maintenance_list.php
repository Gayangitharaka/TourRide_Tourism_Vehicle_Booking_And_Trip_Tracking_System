<?php
/** Service history. $rows are maintenance records. $recordUrl opens one record. */
?>
<div class="toolbar">
  <?php if (!empty($lead)): ?><p class="page-lead"><?= e($lead) ?></p><?php endif; ?>
  <a class="btn btn-primary btn-sm" href="<?= e($recordUrl) ?>">+ Record Maintenance</a>
</div>
<div class="table-card">
  <table class="data-table">
    <thead>
      <tr>
        <th>ID</th><th>Vehicle</th><th>Service</th><th>Service Date</th><th>Next Service</th><th>Mileage</th><th>Status</th><th></th>
      </tr>
    </thead>
    <tbody>
      <?php if ($rows === []): ?>
        <tr><td colspan="8" class="empty-state">No maintenance records yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $row): ?>
        <?php $attention = MaintenanceRecord::displayStatus($row, $row); ?>
        <tr>
          <td><?= e(MaintenanceRecord::reference((int) $row['maintenance_id'])) ?></td>
          <td><?= e(MaintenanceRecord::vehicleName($row)) ?></td>
          <td><?= e($row['maintenance_type']) ?></td>
          <td><?= e(date('d M Y', strtotime((string) $row['service_date']))) ?></td>
          <td><?= !empty($row['next_service_date']) ? e(date('d M Y', strtotime((string) $row['next_service_date']))) : '—' ?></td>
          <td><?= e(ui_km($row['mileage'])) ?></td>
          <td><?= ui_status($attention['label']) ?></td>
          <td><a href="<?= e($recordUrl) ?>?id=<?= (int) $row['maintenance_id'] ?>">Edit</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
