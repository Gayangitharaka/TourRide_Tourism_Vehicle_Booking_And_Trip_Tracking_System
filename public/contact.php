<?php
require_once __DIR__ . '/../src/helpers/ui.php';

$sent = isset($_GET['sent']);
ui_public_open('Contact', 'contact');
?>
<main class="page-section">
  <h1>Contact</h1>
  <p class="lead">We are here for you, day and night.</p>
  <?php if ($sent): ?>
    <div class="alert alert-success" role="status">Message noted for this preview. A mailbox will be connected with the backend.</div>
  <?php endif; ?>
  <div class="info-grid">
    <form class="info-card" method="get" action="<?= e(BASE_URL) ?>/contact.php">
      <h2>Send a message</h2>
      <div class="form-group">
        <label class="form-label" for="name">Full Name</label>
        <input class="form-control" id="name" name="name" required />
      </div>
      <div class="form-group">
        <label class="form-label" for="email">Email</label>
        <input class="form-control" id="email" name="email" type="email" required />
      </div>
      <div class="form-group">
        <label class="form-label" for="message">Message</label>
        <textarea class="form-control" id="message" name="message" required></textarea>
      </div>
      <input type="hidden" name="sent" value="1" />
      <button class="btn btn-primary" type="submit">Send</button>
    </form>
    <aside class="info-card">
      <h2>TourRide desk</h2>
      <ul class="contact-list">
        <li><strong>Phone</strong><br>011 2 345 678</li>
        <li><strong>Email</strong><br>hello@tourride.lk</li>
        <li><strong>Hours</strong><br>24/7 trip support</li>
        <li><strong>Office</strong><br>Colombo 03, Sri Lanka</li>
      </ul>
    </aside>
  </div>
</main>
<?php ui_public_close(); ?>
