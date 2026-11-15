<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
ui_guard(ROLE_CUSTOMER);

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

ui_open([
    'title' => 'Available Vehicles',
    'heading' => 'Available Vehicles',
    'active' => 'vehicles',
    'breadcrumb' => 'Customer › Vehicles',
]);
?>
<p class="page-lead">Choose from our range of comfortable and reliable vehicles.</p>
<form class="filter-bar" method="get">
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
    <input class="form-control" type="date" id="date" name="date" value="<?= e($_GET['date'] ?? '') ?>" />
  </div>
  <button class="btn btn-primary" type="submit">Search</button>
</form>
<?php ui_vehicle_cards(BASE_URL . '/customer/book.php', $vehicles); ?>
<?php ui_close(); ?>
