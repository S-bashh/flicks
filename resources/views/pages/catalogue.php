<?php /** @var array $query, $result; @var string $label, $route */ ?>
<section class="wrap page">
  <div class="page-head">
    <div><p class="eyebrow">Explore the catalogue</p><h1 class="page__title"><?= e($label) ?></h1></div>
    <span class="results-count" aria-live="polite"><?= (int) $result['total'] ?> <?= $result['total'] === 1 ? 'title' : 'titles' ?></span>
  </div>
  <?php if ($result['items']): ?>
    <?php $items = $result['items']; $type = $route; require dirname(__DIR__) . '/components/grid.php'; ?>
    <?php require dirname(__DIR__) . '/components/pagination.php'; ?>
  <?php else: ?>
    <div class="state">
      <?php if ($query): ?><h2>No titles match this view</h2><p>Try browsing the full catalogue instead.</p><a class="btn" href="<?= e(base_url($route)) ?>">Clear filters</a>
      <?php else: ?><h2>No titles to show yet</h2><p>New titles are added regularly.</p><?php endif; ?>
    </div>
  <?php endif; ?>
</section>
