<?php
require_once __DIR__ . '/../src/helpers/ui.php';
ui_public_open('About', 'about');
?>
<main class="page-section">
  <h1>About TourRide</h1>
  <p class="lead">Tourism vehicle booking and trip tracking across Sri Lanka.</p>
  <div class="info-grid">
    <article class="info-card">
      <h2>The journey</h2>
      <p>TourRide connects travellers with a managed fleet, licensed drivers, and live trip updates from pickup to drop-off.</p>
      <p>Customers book airport transfers, day tours, and multi-day tours. Transport officers assign vehicles and drivers. Maintenance officers keep every vehicle ready for the road.</p>
    </article>
    <article class="info-card">
      <h2>How a trip moves</h2>
      <ol class="contact-list">
        <li>Search a vehicle and send the trip details.</li>
        <li>Confirm the fare in the sandbox payment step.</li>
        <li>Follow the driver from trip start to arrival.</li>
        <li>Officers track bookings, fleet status, and service dates.</li>
      </ol>
    </article>
  </div>
</main>
<?php ui_public_close(); ?>
