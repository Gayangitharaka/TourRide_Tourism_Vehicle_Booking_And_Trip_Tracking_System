<?php
require_once __DIR__ . '/../src/helpers/ui.php';
require_once __DIR__ . '/../src/helpers/validation.php';
require_once __DIR__ . '/../src/models/ContactMessage.php';

startSession();
$errors = [];
$old = [
    'name' => '',
    'email' => '',
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        $errors['general'] = 'Invalid request. Please try again.';
    }
    $old = [
        'name' => trim((string) ($_POST['name'] ?? '')),
        'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
        'message' => trim((string) ($_POST['message'] ?? '')),
    ];
    if (strlen($old['name']) < 2 || strlen($old['name']) > 100) {
        $errors['name'] = 'Enter your name.';
    }
    if (!validateEmail($old['email'])) {
        $errors['email'] = 'Enter a valid email address.';
    }
    $length = strlen($old['message']);
    if ($length < 10 || $length > 2000) {
        $errors['message'] = 'Enter a message between 10 and 2000 characters.';
    }
    if ($errors === []) {
        try {
            (new ContactMessage())->save($old['name'], $old['email'], $old['message']);
            setFlash('Your message was sent to TourRide.', 'success');
            header('Location: ' . BASE_URL . '/contact.php');
            exit();
        } catch (Throwable $e) {
            error_log('Contact message save failed: ' . $e->getMessage());
            $errors['general'] = 'The message could not be sent. Please try again.';
        }
    }
}

$flash = getFlash();
ui_public_open('Contact', 'contact');
?>
<main class="page-section">
  <h1>Contact</h1>
  <p class="lead">We are here for you, day and night.</p>
  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
  <?php endif; ?>
  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['general']) ?></div>
  <?php endif; ?>
  <div class="info-grid">
    <form class="info-card" method="post" action="<?= e(BASE_URL) ?>/contact.php">
      <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>" />
      <h2>Send a message</h2>
      <div class="form-group">
        <label class="form-label" for="name">Full Name</label>
        <input class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" id="name" name="name" value="<?= e($old['name']) ?>" required />
        <?php if (isset($errors['name'])): ?><div class="form-error"><?= e($errors['name']) ?></div><?php endif; ?>
      </div>
      <div class="form-group">
        <label class="form-label" for="email">Email</label>
        <input class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" id="email" name="email" type="email" value="<?= e($old['email']) ?>" required />
        <?php if (isset($errors['email'])): ?><div class="form-error"><?= e($errors['email']) ?></div><?php endif; ?>
      </div>
      <div class="form-group">
        <label class="form-label" for="message">Message</label>
        <textarea class="form-control<?= isset($errors['message']) ? ' is-invalid' : '' ?>" id="message" name="message" required><?= e($old['message']) ?></textarea>
        <?php if (isset($errors['message'])): ?><div class="form-error"><?= e($errors['message']) ?></div><?php endif; ?>
      </div>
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
