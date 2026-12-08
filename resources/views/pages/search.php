<?php /** @var string $q @var array|null $movies, $shows @var array $genres */ ?>
<section class="wrap page">
  <h1 class="page__title"><?= $q !== '' ? 'Results for “' . e($q) . '”' : 'Search' ?></h1>
  <?php if ($q === ''): ?>
    <div class="state"><h2>Find something to watch</h2><p>Search by title or alternative title, or browse by genre.</p>
      <div class="chips"><?php foreach ($genres as $g): ?><a class="chip" href="<?= e(base_url('genre/' . $g['slug'])) ?>"><?= e($g['name']) ?></a><?php endforeach; ?></div></div>
  <?php elseif (!$movies['items'] && !$shows['items']): ?>
    <div class="state"><h2>No results for “<?= e($q) ?>”</h2><p>Check the spelling, try fewer words, or browse a genre.</p>
      <div class="chips"><?php foreach ($genres as $g): ?><a class="chip" href="<?= e(base_url('genre/' . $g['slug'])) ?>"><?= e($g['name']) ?></a><?php endforeach; ?></div></div>
  <?php else: ?>
    <?php if ($movies['items']): ?><h2 class="sub">Movies (<?= (int) $movies['total'] ?>)</h2>
      <?php $items = $movies['items']; $type = 'movies'; require dirname(__DIR__) . '/components/grid.php'; ?><?php endif; ?>
    <?php if ($shows['items']): ?><h2 class="sub">TV Shows (<?= (int) $shows['total'] ?>)</h2>
      <?php $items = $shows['items']; $type = 'tv-shows'; require dirname(__DIR__) . '/components/grid.php'; ?><?php endif; ?>
  <?php endif; ?>
</section>
