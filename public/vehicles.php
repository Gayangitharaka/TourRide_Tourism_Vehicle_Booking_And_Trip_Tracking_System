<?php
require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/config/session.php';
require_once __DIR__ . '/../src/helpers/ui.php';
require_once __DIR__ . '/../src/models/Rate.php';

startSession();

$type = (string) ($_GET['type'] ?? 'All Types');
if ($type !== 'All Types' && !in_array($type, Vehicle::TYPES, true)) {
    $type = 'All Types';
}
$passengers = (string) ($_GET['passengers'] ?? 'All');
$minSeats = ctype_digit($passengers) ? (int) $passengers : 0;
$vehicles = array_values(array_filter((new Rate())->catalog(), static function (array $vehicle) use ($type, $minSeats): bool {
    if ($type !== 'All Types' && $vehicle['type'] !== $type) {
        return false;
    }
    if ($minSeats > 0 && (int) $vehicle['seats'] < $minSeats) {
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
        <?php foreach (array_merge(['All Types'], Vehicle::TYPES) as $option): ?>
          <option <?= $type === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="passengers">Passengers</label>
      <select class="form-control" id="passengers" name="passengers">
        <option value="All" <?= $passengers === 'All' ? 'selected' : '' ?>>All</option>
        <?php foreach (ui_seat_choices() as $count): ?>
          <option value="<?= $count ?>" <?= $passengers === (string) $count ? 'selected' : '' ?>><?= $count ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="date">Date</label>
      <input class="form-control" id="date" type="date" name="date" value="<?= e($_GET['date'] ?? '') ?>" />
    </div>
    <?php if (!empty($_GET['pickup'])): ?>
      <input type="hidden" name="pickup" value="<?= e((string) $_GET['pickup']) ?>" />
    <?php endif; ?>
    <?php if (!empty($_GET['destination'])): ?>
      <input type="hidden" name="destination" value="<?= e((string) $_GET['destination']) ?>" />
    <?php endif; ?>
    <button class="btn btn-primary" type="submit">Search</button>
  </form>
  <?php ui_vehicle_cards($bookBase, $vehicles); ?>
</main>
<?php ui_public_close(); ?>
