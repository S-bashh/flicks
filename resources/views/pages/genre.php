<?php /** @var array $genre, $movies, $shows */ ?>
<section class="wrap page">
  <h1 class="page__title"><?= e($genre['name']) ?></h1>
  <?php if (!$movies['items'] && !$shows['items']): ?>
    <div class="state"><h2>Nothing in <?= e($genre['name']) ?> yet</h2><p>New titles are added regularly.</p><a class="btn" href="<?= e(base_url()) ?>">Back to home</a></div>
  <?php endif; ?>
  <?php if ($movies['items']): ?>
    <h2 class="sub">Movies</h2>
    <?php $items = $movies['items']; $type = 'movies'; require dirname(__DIR__) . '/components/grid.php'; ?>
    <?php if ($movies['total'] > count($movies['items'])): ?><p><a class="link" href="<?= e(base_url('movies?genre=' . $genre['slug'])) ?>">View all <?= (int) $movies['total'] ?> movies</a></p><?php endif; ?>
  <?php endif; ?>
  <?php if ($shows['items']): ?>
    <h2 class="sub">TV Shows</h2>
    <?php $items = $shows['items']; $type = 'tv-shows'; require dirname(__DIR__) . '/components/grid.php'; ?>
    <?php if ($shows['total'] > count($shows['items'])): ?><p><a class="link" href="<?= e(base_url('tv-shows?genre=' . $genre['slug'])) ?>">View all <?= (int) $shows['total'] ?> TV shows</a></p><?php endif; ?>
  <?php endif; ?>
</section>
