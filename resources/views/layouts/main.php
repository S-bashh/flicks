<!doctype html>
<html lang="en">
<head>
<?php $logoAsset = is_file(dirname(__DIR__, 3) . '/public/assets/images/flicks-logo.png') ? asset('images/flicks-logo.png') : null; ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'FLICKS') ?></title>
<meta name="description" content="<?= e($description ?? 'Discover movies and TV shows on FLICKS.') ?>">
<meta name="theme-color" content="#f4f4f0">
<?php if ($logoAsset): ?><link rel="icon" type="image/png" href="<?= e($logoAsset) ?>"><?php endif; ?>
<?php if (!empty($robots)): ?><meta name="robots" content="<?= e($robots) ?>"><?php endif; ?>
<?php if (!empty($canonical)): $canonical = str_starts_with($canonical, '/') ? site_url($canonical) : $canonical; ?><link rel="canonical" href="<?= e($canonical) ?>"><?php endif; ?>
<meta property="og:site_name" content="FLICKS">
<meta property="og:title" content="<?= e($title ?? 'FLICKS') ?>">
<meta property="og:description" content="<?= e($description ?? '') ?>">
<meta property="og:type" content="website">
<?php if (!empty($canonical)): ?><meta property="og:url" content="<?= e($canonical) ?>"><?php endif; ?>
<?php if (!empty($ogImage)): $ogImage = str_starts_with($ogImage, '/') ? site_url($ogImage) : $ogImage; ?><meta property="og:image" content="<?= e($ogImage) ?>"><meta name="twitter:card" content="summary_large_image"><?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/flicks-ui.css')) ?>">
<?php if (!empty($jsonld)): ?><script type="application/ld+json"><?= json_encode($jsonld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script><?php endif; ?>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip" href="#main">Skip to content</a>
<header class="nav">
  <div class="wrap nav__in">
    <a class="logo" href="<?= e(base_url()) ?>" aria-label="FLICKS home"><?php if ($logoAsset): ?><img src="<?= e($logoAsset) ?>" alt=""><span class="logo__word">FLICKS</span><?php else: ?>FLI<span>CKS</span><?php endif; ?></a>
    <nav class="nav__links" aria-label="Primary">
      <a href="<?= e(base_url('movies')) ?>"<?= nav_active('/movies') ?>>Movies</a>
      <a href="<?= e(base_url('tv-shows')) ?>"<?= nav_active('/tv-shows') ?>>TV Shows</a>
    </nav>
    <form class="search" action="<?= e(base_url('search')) ?>" method="get" role="search" data-suggest="<?= e(base_url('search/suggest')) ?>">
      <label class="sr" for="q">Search movies and TV shows</label>
      <input id="q" name="q" type="search" placeholder="Search shows" autocomplete="off" maxlength="100" value="<?= e($q ?? '') ?>" aria-controls="suggest" aria-expanded="false">
      <ul class="suggest" id="suggest" role="listbox" aria-label="Suggestions" hidden></ul>
    </form>
    <div class="nav__actions">
      <?php if (\App\Core\Auth::isStaff()): ?><a class="nav__admin" href="<?= e(base_url('admin')) ?>">Admin</a><?php endif; ?>
      <?php if (\App\Core\Auth::check()): ?>
        <a class="nav__acct" href="<?= e(base_url('account')) ?>"<?= nav_active('/account') ?>><?= e(\App\Core\Auth::user()['username']) ?></a>
      <?php else: ?>
        <a class="btn btn--sm nav__signin" href="<?= e(login_url()) ?>">Sign in</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<?php foreach (\App\Core\Session::pullFlash() as [$ft, $fm]): ?>
<div class="wrap"><div class="flash flash--<?= e($ft) ?>" role="<?= $ft === 'error' ? 'alert' : 'status' ?>"><?= e($fm) ?></div></div>
<?php endforeach; ?>
<main id="main"><?= $content ?></main>
<footer class="foot">
  <div class="wrap foot__grid">
    <div class="foot__brand">
      <a class="logo" href="<?= e(base_url()) ?>" aria-label="FLICKS home"><?php if ($logoAsset): ?><img src="<?= e($logoAsset) ?>" alt=""><span class="logo__word">FLICKS</span><?php else: ?>FLI<span>CKS</span><?php endif; ?></a>
      <p><?= e((string) \App\Repositories\SettingsRepository::get('site_tagline')) ?></p>
    </div>
    <div class="foot__contact">
      <p class="foot__label">Contact</p>
      <nav class="foot__nav" aria-label="Contact">
        <a href="mailto:basheermuhammad2685@gmail.com">basheermuhammad2685@gmail.com</a>
        <a href="https://github.com/S-bashh" target="_blank" rel="noopener noreferrer">GitHub profile</a>
      </nav>
    </div>
    <div class="foot__support">
      <p class="foot__label">Support Us</p>
      <nav class="foot__support-links" aria-label="Support FLICKS">
        <a href="https://buymeacoffee.com/s_bash" target="_blank" rel="noopener noreferrer">Buy Me a Coffee</a>
        <a href="https://support.github.com/" target="_blank" rel="noopener noreferrer">GitHub Support</a>
      </nav>
    </div>
    <div class="foot__note">
      <p class="foot__label">About</p>
      <?php if (\App\Services\Tmdb\TmdbClient::enabled()): ?><p class="small">Some metadata and images are provided by TMDB. FLICKS uses the TMDB API but is not endorsed or certified by TMDB.</p><?php endif; ?>
      <p class="small">FLICKS does not host video files. Trailers and playback load from third-party services when opened.</p>
    </div>
    <div class="foot__bottom"><span>&copy; <?= date('Y') ?> FLICKS</span><span>Made for movie nights.</span></div>
  </div>
</footer>
<nav class="tabbar" aria-label="Mobile">
  <a href="<?= e(base_url()) ?>"<?= nav_active('/') ?>>Home</a>
  <a href="<?= e(base_url('movies')) ?>"<?= nav_active('/movies') ?>>Movies</a>
  <a href="<?= e(base_url('tv-shows')) ?>"<?= nav_active('/tv-shows') ?>>TV</a>
  <a href="<?= e(base_url('search')) ?>"<?= nav_active('/search') ?>>Search</a>
  <?php if (\App\Core\Auth::check()): ?><a href="<?= e(base_url('account')) ?>"<?= nav_active('/account') ?>>Account</a>
  <?php else: ?><a href="<?= e(login_url()) ?>"<?= nav_active('/login') ?>>Sign in</a><?php endif; ?>
</nav>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/home-carousel.js')) ?>" defer></script>
<script src="<?= e(asset('js/framex-player.js')) ?>" defer></script>
</body>
</html>
