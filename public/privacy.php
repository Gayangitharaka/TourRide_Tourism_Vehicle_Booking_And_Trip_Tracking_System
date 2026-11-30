<?php
require_once __DIR__ . '/../src/helpers/ui.php';
ui_public_open('Privacy');
?>
<main class="page-section legal">
  <h1>Privacy Policy</h1>
  <p>TourRide stores the name, email, phone number, and role needed to run a booking. Driver records may include a licence number and identity documents once that module is connected.</p>
  <p>Live location is shown to the customer of an active trip and to the transport officer managing that trip.</p>
  <p>Card details are entered on the PayHere sandbox page. TourRide stores the payment result and PayHere's payment reference, not the card number.</p>
  <p><a href="<?= e(BASE_URL) ?>/signup.php">Back to registration</a></p>
</main>
<?php ui_public_close(); ?>
