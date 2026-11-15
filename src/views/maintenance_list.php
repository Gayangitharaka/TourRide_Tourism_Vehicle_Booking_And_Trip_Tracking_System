<?php
/** Shared maintenance table. $recordUrl is the "record" page. */
?>
<div class="toolbar">
  <p class="page-lead">Service history for the TourRide fleet.</p>
  <a class="btn btn-primary btn-sm" href="<?= e($recordUrl) ?>">+ Record Maintenance</a>
</div>
<div class="table-card">
  <table class="data-table">
    <thead>
      <tr>
        <th>ID</th><th>Vehicle</th><th>Last Service</th><th>Next Service</th><th>Mileage</th><th>Status</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach (sample_maintenance() as $row): ?>
        <tr>
          <td><?= e($row['id']) ?></td>
          <td><?= e($row['vehicle']) ?></td>
          <td><?= e($row['last']) ?></td>
          <td><?= e($row['next']) ?></td>
          <td><?= e($row['mileage']) ?></td>
          <td><?= ui_status($row['status']) ?></td>
          <td><a href="<?= e($recordUrl) ?>?id=<?= e($row['id']) ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <div class="table-foot"><?= ui_pager() ?></div>
</div>
