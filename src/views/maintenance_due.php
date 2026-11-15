<?php /** Vehicles due for service. */ ?>
<div class="toolbar">
  <p class="page-lead">Vehicles approaching the next service date.</p>
  <a class="section-link" href="<?= e($allUrl) ?>">View All</a>
</div>
<div class="table-card">
  <table class="data-table">
    <thead>
      <tr><th>#</th><th>Vehicle</th><th>Current Mileage</th><th>Next Service</th><th>Days Left</th><th>Status</th></tr>
    </thead>
    <tbody>
      <?php foreach (sample_due_maintenance() as $row): ?>
        <tr>
          <td><?= e($row['id']) ?></td>
          <td><?= e($row['vehicle']) ?></td>
          <td><?= e($row['mileage']) ?></td>
          <td><?= e($row['next']) ?></td>
          <td><?= (int) $row['days'] ?></td>
          <td><?= ui_status($row['status']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
