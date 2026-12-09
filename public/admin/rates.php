<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/Rate.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$rates = new Rate();
$errors = [];
$posted = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('Invalid request. Please try again.', 'error');
        header('Location: ' . BASE_URL . '/admin/rates.php');
        exit();
    }
    $posted = is_array($_POST['rate'] ?? null) ? $_POST['rate'] : [];
    $postedSeats = is_array($_POST['seats'] ?? null) ? $_POST['seats'] : [];
    try {
        $errors = $rates->save($posted, $postedSeats);
        if ($errors === []) {
            setFlash('Rates saved. New bookings use these rates.', 'success');
            header('Location: ' . BASE_URL . '/admin/rates.php');
            exit();
        }
    } catch (Throwable $e) {
        error_log('Rate save failed: ' . $e->getMessage());
        setFlash('The rates could not be saved. Please try again.', 'error');
    }
}

$rows = $rates->all();

ui_open([
    'title' => 'Rates',
    'heading' => 'Fare rates',
    'active' => 'rates',
    'breadcrumb' => 'Transport Officer › Rates',
]);
?>
<form class="form-card" method="post" action="<?= e(BASE_URL) ?>/admin/rates.php">
  <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
  <h2>Rate per kilometre</h2>
  <p class="page-lead">A booking total is the driving distance multiplied by the rate for the vehicle type. The seat count is the most passengers that type can carry. A booking keeps the distance and rate from the day it was made.</p>
  <div class="table-card">
    <table class="data-table">
      <thead><tr><th>Vehicle type</th><th>Seats</th><th>Rupees per km</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $row): ?>
          <?php
            $type = (string) $row['vehicle_type'];
            $value = $posted !== null && array_key_exists($type, $posted)
                ? (string) $posted[$type]
                : rtrim(rtrim(number_format((float) $row['rate_per_km'], 2, '.', ''), '0'), '.');
            $seatValue = isset($postedSeats) && array_key_exists($type, $postedSeats)
                ? (string) $postedSeats[$type]
                : (string) (int) $row['seats'];
          ?>
          <tr>
            <td><?= e($type) ?></td>
            <td>
              <input class="form-control<?= isset($errors[$type . '_seats']) ? ' is-invalid' : '' ?>" id="seats-<?= e($type) ?>" name="seats[<?= e($type) ?>]" inputmode="numeric" required value="<?= e($seatValue) ?>" style="max-width:6rem;" />
              <?php if (isset($errors[$type . '_seats'])): ?><div class="form-error"><?= e($errors[$type . '_seats']) ?></div><?php endif; ?>
            </td>
            <td>
              <input class="form-control<?= isset($errors[$type]) ? ' is-invalid' : '' ?>" id="rate-<?= e($type) ?>" name="rate[<?= e($type) ?>]" inputmode="decimal" required value="<?= e($value) ?>" style="max-width:10rem;" />
              <?php if (isset($errors[$type])): ?><div class="form-error"><?= e($errors[$type]) ?></div><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="form-actions">
    <button class="btn btn-primary" type="submit">Save rates</button>
  </div>
</form>
<?php ui_close(); ?>
