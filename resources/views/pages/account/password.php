<?php /** @var string[] $errors @var bool $forced */ ?>
<section class="wrap page account-page authbox authbox--wide">
  <h1 class="page__title"><?= $forced ? 'Set a new password' : 'Change password' ?></h1>
  <?php if ($forced): ?>
  <p class="muted">This account uses a temporary password. Choose a new one to continue.</p>
  <?php else: $section = 'password'; require dirname(__DIR__) . '/../components/account-nav.php'; endif; ?>
  <?php require dirname(__DIR__) . '/../components/errors.php'; ?>
  <form class="form" method="post" action="<?= e(base_url('account/password')) ?>">
    <?= csrf_field() ?>
    <div class="field"><label for="cp">Current password</label><input id="cp" type="password" name="current_password" autocomplete="current-password" required></div>
    <div class="field"><label for="np">New password</label><input id="np" type="password" name="password" autocomplete="new-password" required minlength="10"></div>
    <div class="field"><label for="np2">Confirm new password</label><input id="np2" type="password" name="password2" autocomplete="new-password" required></div>
    <button class="btn" type="submit">Update password</button>
  </form>
  <?php if ($forced): ?><form method="post" action="<?= e(base_url('logout')) ?>"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">Sign out instead</button></form><?php endif; ?>
</section>
