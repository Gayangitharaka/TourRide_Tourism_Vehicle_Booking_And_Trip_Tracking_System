<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/MaintenanceOfficer.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$officers = new MaintenanceOfficer();
$status = (string) ($_GET['status'] ?? 'All');
$rows = $officers->all($status);

ui_open([
    'title' => 'Maintenance Officers',
    'heading' => 'Maintenance Officers',
    'active' => 'maintenance-officers',
    'breadcrumb' => 'Transport Officer › Maintenance Officers',
]);
?>
<div class="toolbar">
  <p class="page-lead">Staff who sign in to record vehicle maintenance. Customers still register themselves.</p>
  <a class="btn btn-primary btn-sm" href="<?= e(BASE_URL) ?>/admin/maintenance-officer-form.php">+ Add Officer</a>
</div>
<nav class="tabs">
  <?php foreach (['All', 'Active', 'Inactive'] as $filter): ?>
    <a class="<?= $status === $filter ? 'is-active' : '' ?>" href="?status=<?= e($filter) ?>"><?= e($filter) ?></a>
  <?php endforeach; ?>
</nav>
<div class="table-card">
  <table class="data-table">
    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php if ($rows === []): ?>
        <tr><td colspan="5" class="empty-state">No maintenance officers in this list yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><?= e($row['full_name']) ?></td>
          <td><?= e($row['email']) ?></td>
          <td><?= e($row['phone']) ?></td>
          <td><?= ui_status(MaintenanceOfficer::label($row['account_status'])) ?></td>
          <td class="row-actions">
            <a href="<?= e(BASE_URL) ?>/admin/maintenance-officer.php?id=<?= (int) $row['maintenance_officer_id'] ?>">View</a>
            <a href="<?= e(BASE_URL) ?>/admin/maintenance-officer-form.php?id=<?= (int) $row['maintenance_officer_id'] ?>">Edit</a>
            <form class="inline-delete" method="post" action="<?= e(BASE_URL) ?>/admin/maintenance-officer.php?id=<?= (int) $row['maintenance_officer_id'] ?>" onsubmit="return confirm('Delete this maintenance officer and their login?')">
              <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
              <input type="hidden" name="action" value="delete" />
              <button class="text-action text-action-danger" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php ui_close(); ?>
