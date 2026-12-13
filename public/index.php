<?php
require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/config/session.php';
require_once __DIR__ . '/../src/helpers/ui.php';
require_once __DIR__ . '/../src/models/Rate.php';

startSession();

if (isLoggedIn() && isset($_GET['to']) && $_GET['to'] === 'dashboard') {
    header('Location: ' . getDashboardUrl((string) getUserRole()));
    exit();
}

$img = BASE_URL . '/../assets/images/';
$bookBase = (isLoggedIn() && getUserRole() === ROLE_CUSTOMER)
    ? BASE_URL . '/customer/book.php'
    : BASE_URL . '/login.php';

$places = [
    ['file' => '2.jpg', 'title' => 'Sigiriya', 'note' => 'Rock fortress', 'class' => 'dest-tall'],
    ['file' => '9.jpg', 'title' => 'Kandy', 'note' => 'Temple of the Tooth', 'class' => ''],
    ['file' => '1.jpg', 'title' => 'Ella', 'note' => 'Nine Arch Bridge', 'class' => ''],
    ['file' => '4.jpg', 'title' => 'South coast', 'note' => 'Beach days', 'class' => 'dest-wide'],
    ['file' => '3.jpg', 'title' => 'Stilt coast', 'note' => 'Southern shoreline', 'class' => ''],
    ['file' => '7.jpg', 'title' => 'Wildlife', 'note' => 'River crossings', 'class' => ''],
    ['file' => '8.jpg', 'title' => 'Colombo', 'note' => 'City arrivals', 'class' => ''],
    ['file' => '11.jpg', 'title' => 'Dambulla', 'note' => 'Cave temples', 'class' => 'dest-full'],
];

ui_public_open('Home', 'home');
?>
<section class="home-hero" style="background-image:url('<?= e($img) ?>6.jpg')">
  <div class="home-hero-copy">
    <p class="home-kicker">Private rides across Sri Lanka</p>
    <h1>Explore Sri Lanka<br>in comfort &amp; convenience</h1>
    <p>Airport pickups, hill-country days, and coast roads with a driver who stays on the trip.</p>
  </div>
  <form class="search-card home-search" action="<?= e(BASE_URL) ?>/vehicles.php" method="get">
    <div class="form-group">
      <label class="form-label" for="pickup">Pickup Location</label>
      <select class="form-control" id="pickup" name="pickup">
        <option value="">Select location</option>
        <option>Bandaranaike International Airport</option>
        <option>Colombo</option>
        <option>Kandy</option>
        <option>Galle</option>
        <option>Ella</option>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="destination">Destination</label>
      <input class="form-control" id="destination" name="destination" placeholder="Enter destination" />
    </div>
    <div class="form-group">
      <label class="form-label" for="date">Date</label>
      <input class="form-control" id="date" name="date" type="date" />
    </div>
    <div class="form-group">
      <label class="form-label" for="passengers">Passengers</label>
      <select class="form-control" id="passengers" name="passengers">
        <?php foreach (ui_seat_choices() as $count): ?>
          <option value="<?= $count ?>"><?= $count ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn btn-primary" type="submit">Search Vehicles</button>
  </form>
</section>

<section class="home-trust">
  <article><strong>Wide selection</strong><span>Car, SUV, van, minibus, and bus</span></article>
  <article><strong>Easy booking</strong><span>Trip, payment, confirmation</span></article>
  <article><strong>Safe &amp; secure</strong><span>Licensed drivers</span></article>
  <article><strong>24/7 support</strong><span>From pickup to drop-off</span></article>
</section>

<section class="home-block">
  <div class="home-head">
    <h2>Places worth the drive</h2>
    <p>Pick a region. The vehicle list opens with that destination ready to book.</p>
  </div>
  <div class="dest-grid">
    <?php foreach ($places as $place): ?>
      <a class="dest-card <?= e($place['class']) ?>" href="<?= e(BASE_URL) ?>/vehicles.php?destination=<?= e($place['title']) ?>">
        <img src="<?= e($img . $place['file']) ?>" alt="<?= e($place['note'] . ', ' . $place['title']) ?>" />
        <span class="dest-label"><strong><?= e($place['title']) ?></strong><?= e($place['note']) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="home-split">
  <div>
    <p class="home-kicker home-kicker-dark">How a TourRide trip works</p>
    <h2>You choose the day. We handle the road.</h2>
    <ol class="home-steps">
      <li><strong>Set the trip</strong><span>Pickup, destination, date, and how many seats you need.</span></li>
      <li><strong>Choose the vehicle</strong><span>A car for the airport, an SUV for the hills, a van or bus for a group.</span></li>
      <li><strong>Follow the ride</strong><span>Live status from the start time until you arrive.</span></li>
    </ol>
    <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/vehicles.php">See available vehicles</a>
  </div>
  <figure class="home-figure">
    <img src="<?= e($img) ?>10.jpg" alt="Coast road between the shoreline and the sea" />
    <figcaption>Coast roads, hill climbs, and city arrivals in one booking.</figcaption>
  </figure>
</section>

<section class="home-block home-fleet">
  <div class="home-head">
    <h2>Vehicles for every journey</h2>
    <a href="<?= e(BASE_URL) ?>/vehicles.php">View all vehicles</a>
  </div>
  <?php ui_vehicle_cards($bookBase, (new Rate())->catalog()); ?>
</section>

<section class="home-cta" style="background-image:url('<?= e($img) ?>5.jpg')">
  <div>
    <h2>Harbour towns, temples, and the long way around.</h2>
    <p>Tell us where the day starts. A driver and vehicle are assigned to that booking.</p>
    <div class="home-cta-actions">
      <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/signup.php">Create an account</a>
      <a class="btn btn-outline home-cta-ghost" href="<?= e(BASE_URL) ?>/contact.php">Talk to TourRide</a>
    </div>
  </div>
</section>
<?php ui_public_close(); ?>
