<?php /** @var array $items */ ?>
<section class="wrap page account-page">
  <h1 class="page__title">Recently viewed</h1>
  <?php $section = 'recent'; require dirname(__DIR__) . '/../components/account-nav.php'; ?>
  <?php if ($items): $type = 'movies'; require dirname(__DIR__) . '/../components/grid.php'; ?>
  <?php else: ?><div class="state"><h2>No history yet</h2><p>Pages you open will show up here.</p><a class="btn" href="<?= e(base_url('movies')) ?>">Start exploring</a></div><?php endif; ?>
</section>
