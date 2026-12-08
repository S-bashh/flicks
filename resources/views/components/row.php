<?php /** @var string $heading @var array $items @var string $type */ ?>
<section class="row">
  <div class="row__heading"><h2><?= e($heading) ?></h2></div>
  <?php if ($items): ?>
    <div class="row__viewport">
      <div class="row__track">
        <?php foreach ($items as $item) { require __DIR__ . '/poster-card.php'; } ?>
      </div>
    </div>
  <?php else: ?>
    <div class="wrap"><p class="empty">Nothing here yet. New titles are added regularly.</p></div>
  <?php endif; ?>
</section>
