<?php /** @var array $user, $counts, $saved, $recent, $searches */ ?>
<section class="wrap page account-page">
  <h1 class="page__title">Hi, <?= e($user['username']) ?></h1>
  <?php $section = 'index'; require dirname(__DIR__) . '/../components/account-nav.php'; ?>
  <?php if ($user['email_verified_at'] === null): ?><div class="flash flash--warning">Your email address is not confirmed yet. Check your inbox for the link.</div><?php endif; ?>
  <dl class="facts">
    <div><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
    <div><dt>Member since</dt><dd><?= e(date('j M Y', strtotime($user['created_at']))) ?></dd></div>
    <div><dt>Saved movies</dt><dd><a class="link link--inline" href="<?= e(base_url('account/watchlist?type=movie')) ?>"><?= (int) $counts['movie'] ?></a></dd></div>
    <div><dt>Saved TV shows</dt><dd><a class="link link--inline" href="<?= e(base_url('account/watchlist?type=tv_show')) ?>"><?= (int) $counts['tv_show'] ?></a></dd></div>
  </dl>
  <h2 class="sub">Your watchlist</h2>
  <?php if ($saved): $items = $saved; $type = 'movies'; require dirname(__DIR__) . '/../components/grid.php'; ?>
    <p><a class="link link--inline" href="<?= e(base_url('account/watchlist')) ?>">View full watchlist</a></p>
  <?php else: ?><div class="state"><h2>Nothing saved yet</h2><p>Use “Add to watchlist” on any movie or TV show page.</p><a class="btn" href="<?= e(base_url('movies')) ?>">Browse movies</a></div><?php endif; ?>
  <?php if ($recent): ?><h2 class="sub">Recently viewed</h2><?php $items = $recent; $type = 'movies'; require dirname(__DIR__) . '/../components/grid.php'; ?><?php endif; ?>
  <?php if ($searches): ?>
    <h2 class="sub">Recent searches</h2>
    <div class="chips"><?php foreach ($searches as $q): ?><a class="chip" href="<?= e(base_url('search?q=' . rawurlencode($q))) ?>"><?= e($q) ?></a><?php endforeach; ?></div>
    <form method="post" action="<?= e(base_url('account/history/clear')) ?>"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">Clear search history</button></form>
  <?php endif; ?>
</section>
