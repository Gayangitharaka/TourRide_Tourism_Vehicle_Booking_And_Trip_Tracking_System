<?php
require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/config/session.php';
require_once __DIR__ . '/../src/helpers/ui.php';

startSession();

$type = $_GET['type'] ?? 'All Types';
$passengers = $_GET['passengers'] ?? 'All';
$vehicles = array_values(array_filter(sample_catalog(), function (array $vehicle) use ($type, $passengers): bool {
    if ($type !== 'All Types' && strcasecmp($vehicle['type'], $type) !== 0) {
        return false;
    }
    if ($passengers !== 'All' && $passengers !== '' && (int) $vehicle['seats'] < (int) $passengers) {
        return false;
    }
    return true;
}));

$bookBase = (isLoggedIn() && getUserRole() === ROLE_CUSTOMER)
    ? BASE_URL . '/customer/book.php'
    : BASE_URL . '/login.php';

ui_public_open('Vehicles', 'vehicles');
?>
<main class="page-section">
  <h1>Available Vehicles</h1>
  <p class="lead"><?php if (!empty($_GET['destination'])): ?>Rides toward <?= e((string) $_GET['destination']) ?>. <?php endif; ?>Choose from our range of comfortable and reliable vehicles.</p>
  <form class="search-card" method="get" action="<?= e(BASE_URL) ?>/vehicles.php" style="box-shadow:none;border:1px solid var(--border);margin-bottom:1.4rem;">
    <div class="form-group">
      <label class="form-label" for="type">Vehicle Type</label>
      <select class="form-control" id="type" name="type">
        <?php foreach (['All Types', 'Sedan', 'SUV', 'Van'] as $option): ?>
          <option <?= $type === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="passengers">Passengers</label>
      <select class="form-control" id="passengers" name="passengers">
        <option value="All" <?= $passengers === 'All' ? 'selected' : '' ?>>All</option>
        <?php foreach ([1, 2, 4, 5, 8, 10] as $count): ?>
          <option value="<?= $count ?>" <?= (string) $passengers === (string) $count ? 'selected' : '' ?>><?= $count ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="date">Date</label>
      <input class="form-control" id="date" type="date" name="date" value="<?= e($_GET['date'] ?? '') ?>" />
    </div>
    <button class="btn btn-primary" type="submit">Search</button>
  </form>
  <?php ui_vehicle_cards($bookBase, $vehicles); ?>
</main>
<?php ui_public_close(); ?>
