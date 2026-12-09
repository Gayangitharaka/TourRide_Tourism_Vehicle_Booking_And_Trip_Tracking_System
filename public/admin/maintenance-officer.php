<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/MaintenanceOfficer.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$officers = new MaintenanceOfficer();
$officer = $officers->find((int) ($_GET['id'] ?? 0));
if ($officer === null) {
    setFlash('That maintenance officer could not be found.', 'error');
    header('Location: ' . BASE_URL . '/admin/maintenance-officers.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('Invalid request. Please try again.', 'error');
    } else {
        try {
            $reason = $officers->delete((int) $officer['maintenance_officer_id']);
        } catch (Throwable $e) {
            error_log('Maintenance officer delete failed: ' . $e->getMessage());
            $reason = 'The maintenance officer could not be deleted. Please try again.';
        }
        if ($reason === null) {
            setFlash('Maintenance officer deleted.', 'success');
            header('Location: ' . BASE_URL . '/admin/maintenance-officers.php');
            exit();
        }
        setFlash($reason, 'error');
    }
    header('Location: ' . BASE_URL . '/admin/maintenance-officer.php?id=' . (int) $officer['maintenance_officer_id']);
    exit();
}

ui_open([
    'title' => $officer['full_name'],
    'heading' => $officer['full_name'],
    'active' => 'maintenance-officers',
    'breadcrumb' => 'Transport Officer › Maintenance Officer',
]);
?>
<section class="summary-card">
  <div class="pay-brand">
    <h2 style="margin:0;"><?= e($officer['full_name']) ?></h2>
    <?= ui_status(MaintenanceOfficer::label($officer['account_status'])) ?>
  </div>
  <div class="detail-row"><span>Phone</span><strong><?= e($officer['phone']) ?></strong></div>
  <div class="detail-row"><span>Email</span><strong><?= e($officer['email']) ?></strong></div>
  <div class="detail-row"><span>Role</span><strong>Maintenance Officer</strong></div>
  <div class="form-actions">
    <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/admin/maintenance-officers.php">Back</a>
    <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/maintenance-officer-form.php?id=<?= (int) $officer['maintenance_officer_id'] ?>">Edit</a>
    <form class="inline-delete" method="post" onsubmit="return confirm('Delete this maintenance officer and their login?')">
      <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
      <input type="hidden" name="action" value="delete" />
      <button class="btn btn-danger" type="submit">Delete</button>
    </form>
  </div>
</section>
<?php ui_close(); ?>
