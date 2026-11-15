<?php
require_once __DIR__ . '/../src/helpers/ui.php';
ui_public_open('Terms');
?>
<main class="page-section legal">
  <h1>Terms &amp; Conditions</h1>
  <p>TourRide provides vehicle booking and trip tracking for tourism travel in Sri Lanka. Creating an account means the details you submit are accurate and the booking is for lawful travel.</p>
  <p>Fares shown in the booking flow are preview amounts. Card payment on this site is a sandbox and does not charge a real card.</p>
  <p>Drivers and officers use the service only for assigned TourRide work. Trip locations are shared with the customer on that booking.</p>
  <p><a href="<?= e(BASE_URL) ?>/signup.php">Back to registration</a></p>
</main>
<?php ui_public_close(); ?>
