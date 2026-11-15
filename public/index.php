<?php
require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/config/session.php';
require_once __DIR__ . '/../src/helpers/ui.php';

startSession();

if (isLoggedIn() && isset($_GET['to']) && $_GET['to'] === 'dashboard') {
    header('Location: ' . getDashboardUrl((string) getUserRole()));
    exit();
}

ui_public_open('Home', 'home');
?>
<section class="hero">
  <h1>Explore Sri Lanka<br>in <em>Comfort</em> &amp; <em>Convenience</em></h1>
  <p>Book your perfect ride and travel with confidence.</p>
</section>
<div class="search-wrap">
  <form class="search-card" action="<?= e(BASE_URL) ?>/vehicles.php" method="get">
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
        <?php for ($i = 1; $i <= 10; $i++): ?>
          <option value="<?= $i ?>"><?= $i ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <button class="btn btn-primary" type="submit">Search Vehicles</button>
  </form>
</div>
<section class="features">
  <article class="feature"><div class="feature-icon">01</div><h3>Wide Selection</h3><p>Vehicles for every journey</p></article>
  <article class="feature"><div class="feature-icon">02</div><h3>Easy Booking</h3><p>Book in a few clicks</p></article>
  <article class="feature"><div class="feature-icon">03</div><h3>Safe &amp; Secure</h3><p>Trusted drivers</p></article>
  <article class="feature"><div class="feature-icon">04</div><h3>24/7 Support</h3><p>We are here for you</p></article>
</section>
<?php ui_public_close(); ?>
