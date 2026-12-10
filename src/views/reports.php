<?php
/** Transport officer report. The page prepares $tab, $tabs, $from, $to, $cards, $barTitle, $bars, $columns, $tableRows, $empty, and $self. */
$cell = static function (mixed $value): string {
    if (is_array($value) && isset($value['status'])) {
        return ui_status((string) $value['status']);
    }
    if (is_array($value) && isset($value['href'])) {
        return '<a href="' . e((string) $value['href']) . '">' . e((string) $value['text']) . '</a>';
    }

    return e((string) $value);
};
?>
<form class="filter-bar" method="get" style="grid-template-columns: 1fr 1fr auto;">
  <input type="hidden" name="tab" value="<?= e($tab) ?>" />
  <div class="form-group">
    <label class="form-label" for="from">From</label>
    <input class="form-control" id="from" type="date" name="from" value="<?= e($from) ?>" />
  </div>
  <div class="form-group">
    <label class="form-label" for="to">To</label>
    <input class="form-control" id="to" type="date" name="to" value="<?= e($to) ?>" />
  </div>
  <button class="btn btn-primary" type="submit">Apply</button>
</form>
<nav class="tabs" aria-label="Report">
  <?php foreach ($tabs as $key => $label): ?>
    <a class="<?= $tab === $key ? 'is-active' : '' ?>" href="<?= e($self) ?>?tab=<?= e($key) ?>&amp;from=<?= e($from) ?>&amp;to=<?= e($to) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
<div class="stat-grid">
  <?php foreach ($cards as [$label, $value, $icon, $tone]): ?>
    <div class="stat-card">
      <div class="stat-icon stat-icon-<?= e($tone) ?>"><?= ui_icon($icon) ?></div>
      <div><div class="stat-value"><?= e((string) $value) ?></div><div class="stat-label"><?= e($label) ?></div></div>
    </div>
  <?php endforeach; ?>
</div>
<div class="report-grid">
  <section class="panel" style="padding:1.25rem;">
    <h2><?= e($barTitle) ?></h2>
    <?php if ($bars === []): ?>
      <p class="page-lead"><?= e($empty) ?></p>
    <?php else: ?>
      <div class="bars">
        <?php foreach ($bars as $bar): ?>
          <div class="bar-row">
            <span><?= e($bar['label']) ?></span>
            <div class="bar-track"><span class="bar-fill" style="width:<?= (int) $bar['width'] ?>%"></span></div>
            <strong><?= (int) $bar['count'] ?></strong>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
  <section class="table-card">
    <table class="data-table">
      <thead>
        <tr>
          <?php foreach ($columns as $column): ?>
            <th><?= e($column) ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php if ($tableRows === []): ?>
          <tr><td colspan="<?= count($columns) ?>" class="empty-state"><?= e($empty) ?></td></tr>
        <?php endif; ?>
        <?php foreach ($tableRows as $row): ?>
          <tr>
            <?php foreach ($row as $value): ?>
              <td><?= $cell($value) ?></td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</div>
