<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Driver.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$drivers = new Driver();
$existing = null;
if (($_GET['id'] ?? '') !== '') {
    $existing = $drivers->find((int) $_GET['id']);
    if ($existing === null) {
        setFlash('That driver could not be found.', 'error');
        header('Location: ' . BASE_URL . '/admin/drivers.php');
        exit();
    }
}

$errors = [];
$old = $existing ? [
    'full_name' => $existing['full_name'],
    'phone' => $existing['phone'],
    'email' => $existing['email'],
    'address' => $existing['address'],
    'nic_number' => $existing['nic_number'],
    'license_number' => $existing['license_number'],
    'license_expiry_date' => $existing['license_expiry_date'],
    'availability_status' => $existing['availability_status'],
] : [
    'availability_status' => 'AVAILABLE',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('Invalid request. Please try again.', 'error');
        header('Location: ' . BASE_URL . '/admin/driver-form.php' . ($existing ? '?id=' . (int) $existing['driver_id'] : ''));
        exit();
    }

    $old = $_POST;
    $errors = $drivers->validate($_POST, $existing === null, $existing);
    $stored = [];
    if ($errors === []) {
        try {
            foreach (Driver::FILES as $key => $meta) {
                if (!empty($_FILES[$key]['name'])) {
                    $stored[$key] = store_upload($_FILES[$key], 'drivers');
                }
            }
        } catch (RuntimeException $e) {
            $errors['documents'] = $e->getMessage();
            foreach ($stored as $path) {
                remove_upload($path);
            }
            $stored = [];
        }
    }

    if ($errors === []) {
        try {
            if ($existing) {
                $drivers->update((int) $existing['driver_id'], $_POST, $stored);
                setFlash('Driver updated.', 'success');
                $id = (int) $existing['driver_id'];
            } else {
                $id = $drivers->create($_POST, $stored);
                setFlash('Driver added. They can sign in with this email and password.', 'success');
            }
            header('Location: ' . BASE_URL . '/admin/driver.php?id=' . $id);
            exit();
        } catch (Throwable $e) {
            error_log('Driver save failed: ' . $e->getMessage());
            $errors['general'] = 'The driver could not be saved. Please try again.';
        }
    }
}

$field = static function (string $key) use ($old): string {
    return (string) ($old[$key] ?? '');
};

ui_open([
    'title' => $existing ? 'Edit Driver' : 'Add Driver',
    'heading' => $existing ? 'Edit Driver' : 'Add New Driver',
    'active' => 'drivers',
    'breadcrumb' => 'Transport Officer › Driver',
]);
?>
<form class="form-card" method="post" enctype="multipart/form-data" action="<?= e(BASE_URL) ?>/admin/driver-form.php<?= $existing ? '?id=' . (int) $existing['driver_id'] : '' ?>">
  <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['general']) ?></div>
  <?php endif; ?>
  <div class="form-grid">
    <div class="form-group">
      <label class="form-label" for="full_name">Full Name *</label>
      <input class="form-control<?= isset($errors['full_name']) ? ' is-invalid' : '' ?>" id="full_name" name="full_name" required placeholder="e.g. Kasun Perera" value="<?= e($field('full_name')) ?>" />
      <?php if (isset($errors['full_name'])): ?><div class="form-error"><?= e($errors['full_name']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="phone">Phone Number *</label>
      <input class="form-control<?= isset($errors['phone']) ? ' is-invalid' : '' ?>" id="phone" name="phone" required placeholder="e.g. 0771234567" value="<?= e($field('phone')) ?>" />
      <?php if (isset($errors['phone'])): ?><div class="form-error"><?= e($errors['phone']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="email">Email Address *</label>
      <input class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" id="email" name="email" type="email" required placeholder="e.g. kasun@example.com" value="<?= e($field('email')) ?>" />
      <?php if (isset($errors['email'])): ?><div class="form-error"><?= e($errors['email']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="address">Address</label>
      <input class="form-control" id="address" name="address" placeholder="e.g. No. 12, Colombo Road" value="<?= e($field('address')) ?>" />
    </div>
    <div class="form-group">
      <label class="form-label" for="nic_number">NIC Number *</label>
      <input class="form-control<?= isset($errors['nic_number']) ? ' is-invalid' : '' ?>" id="nic_number" name="nic_number" required placeholder="e.g. 901234567V" value="<?= e($field('nic_number')) ?>" />
      <?php if (isset($errors['nic_number'])): ?><div class="form-error"><?= e($errors['nic_number']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="license_number">Driving Licence No. *</label>
      <input class="form-control<?= isset($errors['license_number']) ? ' is-invalid' : '' ?>" id="license_number" name="license_number" required placeholder="e.g. B1234567" value="<?= e($field('license_number')) ?>" />
      <?php if (isset($errors['license_number'])): ?><div class="form-error"><?= e($errors['license_number']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="license_expiry_date">Licence Expiry Date *</label>
      <input class="form-control<?= isset($errors['license_expiry_date']) ? ' is-invalid' : '' ?>" id="license_expiry_date" type="date" name="license_expiry_date" required value="<?= e($field('license_expiry_date')) ?>" />
      <?php if (isset($errors['license_expiry_date'])): ?><div class="form-error"><?= e($errors['license_expiry_date']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
      <label class="form-label" for="availability_status">Status *</label>
      <select class="form-control" id="availability_status" name="availability_status">
        <?php foreach (Driver::STATUSES as $code => $label): ?>
          <option value="<?= e($code) ?>" <?= $field('availability_status') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group span-2">
      <label class="form-label" for="password"><?= $existing ? 'New Password' : 'Login Password *' ?></label>
      <input class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>" id="password" name="password" type="password" autocomplete="new-password" <?= $existing ? '' : 'required' ?> placeholder="<?= $existing ? 'Leave blank to keep the current password' : 'At least 8 characters' ?>" />
      <p class="field-hint">The driver signs in with the email above. Use 8 or more characters, with upper and lower case, a number, and a symbol.</p>
      <?php if (isset($errors['password'])): ?><div class="form-error"><?= e($errors['password']) ?></div><?php endif; ?>
    </div>
  </div>
  <h2 style="margin-top:0.5rem;">Document Uploads</h2>
  <?php if (isset($errors['documents'])): ?><div class="form-error"><?= e($errors['documents']) ?></div><?php endif; ?>
  <?php foreach (Driver::FILES as $key => $meta): ?>
    <div class="file-row">
      <span>
        <?= e($meta['label']) ?>
        <?php if ($existing && !empty($existing[$meta['column']])): ?>
          <img class="doc-preview" src="<?= e(upload_url($existing[$meta['column']])) ?>" alt="" />
        <?php endif; ?>
      </span>
      <input type="file" name="<?= e($key) ?>" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" aria-label="<?= e($meta['label']) ?>" />
    </div>
  <?php endforeach; ?>
  <div class="form-actions">
    <a class="btn btn-outline" href="<?= e(BASE_URL) ?>/admin/drivers.php">Cancel</a>
    <button class="btn btn-primary" type="submit"><?= $existing ? 'Update Driver' : 'Save Driver' ?></button>
  </div>
</form>
<?php ui_close(); ?>
