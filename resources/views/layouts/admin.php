<?php use App\Core\Auth; $nav = $nav ?? ''; $me = Auth::user();
$logoAsset = is_file(dirname(__DIR__, 3) . '/public/assets/images/flicks-logo.png') ? asset('images/flicks-logo.png') : null;
$items = [
  ['dashboard', 'admin', 'Dashboard', '*'],
  ['movies', 'admin/movies', 'Movies', 'content.manage'],
  ['tv', 'admin/tv-shows', 'TV shows', 'content.manage'],
  ['import', 'admin/import', 'Import (TMDB)', 'metadata.import'],
  ['genres', 'admin/genres', 'Genres', 'content.manage'],
  ['inbox', 'admin/inbox', 'Inbox', 'inbox.manage'],
  ['users', 'admin/users', 'Users', 'users.manage'],
  ['homepage', 'admin/homepage', 'Homepage', 'settings.manage'],
  ['settings', 'admin/settings', 'Settings', 'settings.manage'],
  ['logs', 'admin/logs', 'Activity log', 'logs.view'],
]; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'FLICKS Admin') ?></title>
<meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="#f4f4f0">
<?php if ($logoAsset): ?><link rel="icon" type="image/png" href="<?= e($logoAsset) ?>"><?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/flicks-ui.css')) ?>">
</head>
<body class="adm-body">
<a class="skip" href="#main">Skip to content</a>
<header class="adm-top">
  <a class="logo" href="<?= e(base_url('admin')) ?>"><?php if ($logoAsset): ?><img src="<?= e($logoAsset) ?>" alt=""><span class="logo__word">FLICKS</span><?php else: ?>FLI<span>CKS</span><?php endif; ?> <small>Admin</small></a>
  <div class="adm-top__r"><a href="<?= e(base_url()) ?>">View site</a><span class="muted"><?= e($me['username']) ?></span>
    <form method="post" action="<?= e(base_url('logout')) ?>"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">Sign out</button></form></div>
</header>
<div class="adm">
  <nav class="adm-nav" aria-label="Admin">
    <span class="adm-nav__label">Workspace</span>
    <div class="adm-nav__links">
      <?php foreach ($items as [$key, $href, $label, $perm]): if ($perm !== '*' && !Auth::can($perm)) { continue; } ?>
        <a href="<?= e(base_url($href)) ?>"<?= $nav === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </div>
  </nav>
  <main id="main" class="adm-main">
    <?php foreach (\App\Core\Session::pullFlash() as [$ft, $fm]): ?><div class="flash flash--<?= e($ft) ?>" role="<?= $ft === 'error' ? 'alert' : 'status' ?>"><?= e($fm) ?></div><?php endforeach; ?>
    <?= $content ?>
  </main>
</div>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
