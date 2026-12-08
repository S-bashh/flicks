<?php /** @var string $section */ $navItems = ['index' => ['account', 'Overview'], 'watchlist' => ['account/watchlist', 'Watchlist'], 'recent' => ['account/recent', 'Recently viewed'], 'settings' => ['account/settings', 'Settings'], 'password' => ['account/password', 'Password'], 'delete' => ['account/delete', 'Delete account']]; ?>
<nav class="tabs" aria-label="Account">
  <?php foreach ($navItems as $k => [$href, $label]): ?><a href="<?= e(base_url($href)) ?>"<?= $section === $k ? ' aria-current="page" class="is-cur"' : '' ?>><?= e($label) ?></a><?php endforeach; ?>
</nav>
<form class="signout" method="post" action="<?= e(base_url('logout')) ?>"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">Sign out</button></form>
