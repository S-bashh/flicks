<?php /** @var ?string $type @var array $items */ ?>
<section class="wrap page account-page">
  <h1 class="page__title">My watchlist</h1>
  <?php $section = 'watchlist'; require dirname(__DIR__) . '/../components/account-nav.php'; ?>
  <nav class="tabs" aria-label="Filter watchlist">
    <a href="<?= e(base_url('account/watchlist')) ?>"<?= $type === null ? ' class="is-cur" aria-current="true"' : '' ?>>All</a>
    <a href="<?= e(base_url('account/watchlist?type=movie')) ?>"<?= $type === 'movie' ? ' class="is-cur" aria-current="true"' : '' ?>>Saved movies</a>
    <a href="<?= e(base_url('account/watchlist?type=tv_show')) ?>"<?= $type === 'tv_show' ? ' class="is-cur" aria-current="true"' : '' ?>>Saved TV shows</a>
  </nav>
  <?php if ($items): $type = 'movies'; require dirname(__DIR__) . '/../components/grid.php'; ?>
  <?php else: ?><div class="state"><h2>Nothing here yet</h2><p>Titles you save will appear here.</p><a class="btn" href="<?= e(base_url('movies')) ?>">Discover titles</a></div><?php endif; ?>
</section>
