<?php
require_once __DIR__ . '/../../src/middleware/auth.php';
require_once __DIR__ . '/../../src/helpers/ui.php';
require_once __DIR__ . '/../../src/models/ContactMessage.php';
ui_guard(ROLE_TRANSPORT_OFFICER);

$rows = (new ContactMessage())->all();

ui_open([
    'title' => 'Messages',
    'heading' => 'Messages',
    'active' => 'messages',
    'breadcrumb' => 'Transport Officer › Messages',
]);
?>
<div class="table-card">
  <table class="data-table">
    <thead><tr><th>Date</th><th>Name</th><th>Email</th><th>Message</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="4">No messages yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><?= e(date('d M Y H:i', strtotime((string) $row['created_at']))) ?></td>
          <td><?= e($row['full_name']) ?></td>
          <td><?= e($row['email']) ?></td>
          <td><?= e($row['message']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php ui_close(); ?>
