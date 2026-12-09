<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/MaintenanceOfficer.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$officers = new MaintenanceOfficer();
$existing = null;
if (($_GET['id'] ?? '') !== '') {
    $existing = $officers->find((int) $_GET['id']);
    if ($existing === null) {
        setFlash('That maintenance officer could not be found.', 'error');
        header('Location: ' . BASE_URL . '/admin/maintenance-officers.php');
        exit();
    }
}

$errors = [];
$old = $existing ? [
    'full_name' => $existing['full_name'],
    'phone' => $existing['phone'],
    'email' => $existing['email'],
    'account_status' => $existing['account_status'],
] : [
    'account_status' => 'ACTIVE',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('Invalid request. Please try again.', 'error');
        header('Location: ' . BASE_URL . '/admin/maintenance-officer-form.php' . ($existing ? '?id=' . (int) $existing['maintenance_officer_id'] : ''));
        exit();
    }

    $old = $_POST;
    $errors = $officers->validate($_POST, $existing === null, $existing);
    if ($errors === []) {
        try {
            if ($existing) {
                $officers->update((int) $existing['maintenance_officer_id'], $_POST);
                setFlash('Maintenance officer updated.', 'success');
                $id = (int) $existing['maintenance_officer_id'];
            } else {
                $id = $officers->create($_POST);
                setFlash('Maintenance officer added. They can sign in with this email and password.', 'success');
            }
            header('Location: ' . BASE_URL . '/admin/maintenance-officer.php?id=' . $id);
            exit();
        } catch (Throwable $e) {
            error_log('Maintenance officer save failed: ' . $e->getMessage());
            $errors['general'] = 'The maintenance officer could not be saved. Please try again.';
        }
    }
}

$field = static function (string $key) use ($old): string {
    return (string) ($old[$key] ?? '');
};

ui_open([
    'title' => $existing ? 'Edit Maintenance Officer' : 'Add Maintenance Officer',
    'heading' => $existing ? 'Edit Maintenance Officer' : 'Add Maintenance Officer',
    'active' => 'maintenance-officers',
    'breadcrumb' => 'Transport Officer › Maintenance Officer',
]);
?>
<form class="form-card" method="post" action="<?= e(BASE_URL) ?>/admin/maintenance-officer-form.php<?= $existing ? '?id=' . (int) $existing['maintenance_officer_id'] : '' ?>">
  <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['general']) ?></div>
  <?php endif; ?>
  <p class="page-lead">This person signs in as a maintenance officer. The public signup page stays for customers.</p>
  <div class="form-grid">
    <div class="form-group">
      <label class="form-label" for="full_name">Full Name *</label>
      <input class="form-control<?= isset($errors['full_name']) ? ' is-invalid' : '' ?>" id="full_name" name="full_name" required placeholder="e.g. Nimal Fernando" value="<?= e($field('full_name')) ?>" />
      <?php if (isset($errors['full_name'])): ?><div class="form-error"><?= e($errors['full_name']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="phone">Phone Number *</label>
      <input class="form-control<?= isset($errors['phone']) ? ' is-invalid' : '' ?>" id="phone" name="phone" required placeholder="e.g. 0771234567" value="<?= e($field('phone')) ?>" />
      <?php if (isset($errors['phone'])): ?><div class="form-error"><?= e($errors['phone']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="email">Email Address *</label>
      <input class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" id="email" name="email" type="email" required placeholder="e.g. nimal@example.com" value="<?= e($field('email')) ?>" />
      <?php if (isset($errors['email'])): ?><div class="form-error"><?= e($errors['email']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="account_status">Status *</label>
      <select class="form-control" id="account_status" name="account_status">
        <?php foreach (MaintenanceOfficer::STATUSES as $code => $label): ?>
          <option value="<?= e($code) ?>" <?= $field('account_status') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (isset($errors['account_status'])): ?><div class="form-error"><?= e($errors['account_status']) ?></div><?php endif; ?>
    </div>
    <div class="form-group span-2">
      <label class="form-label" for="password"><?= $existing ? 'New Password' : 'Login Password *' ?></label>
      <input class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>" id="password" name="password" type="password" autocomplete="new-password" <?= $existing ? '' : 'required' ?> placeholder="<?= $existing ? 'Leave blank to keep the current password' : 'At least 8 characters' ?>" />
      <p class="field-hint">They sign in with the email above. Use 8 or more characters, with upper and lower case, a number, and a symbol.</p>
      <?php if (isset($errors['password'])): ?><div class="form-error"><?= e($errors['password']) ?></div><?php endif; ?>
    </div>
  </div>
  <div class="form-actions">
    <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/admin/maintenance-officers.php">Cancel</a>
    <button class="btn btn-primary" type="submit"><?= $existing ? 'Update Officer' : 'Save Officer' ?></button>
  </div>
</form>
<?php ui_close(); ?>
