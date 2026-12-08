<?php /** @var array $user @var string[] $errors @var array|null $form */ ?>
<section class="wrap page account-page authbox authbox--wide">
  <h1 class="page__title">Account settings</h1>
  <?php $section = 'settings'; require dirname(__DIR__) . '/../components/account-nav.php'; ?>
  <?php require dirname(__DIR__) . '/../components/errors.php'; ?>
  <form class="form" method="post" action="<?= e(base_url('account/settings')) ?>">
    <?= csrf_field() ?>
    <div class="field"><label for="username">Username</label><input id="username" name="username" value="<?= e($form['username'] ?? $user['username']) ?>" required minlength="3" maxlength="30" autocomplete="username"></div>
    <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="<?= e($form['email'] ?? $user['email']) ?>" required autocomplete="email"></div>
    <div class="field"><label for="cp">Current password</label><input id="cp" type="password" name="current_password" autocomplete="current-password" aria-describedby="cphelp"><small id="cphelp" class="muted">Only needed if you change your email address.</small></div>
    <button class="btn" type="submit">Save changes</button>
  </form>
</section>
