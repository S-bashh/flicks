<?php /** @var string[] $errors @var array $old @var bool $open */ ?>
<section class="wrap authbox">
  <h1 class="page__title">Create your account</h1>
  <?php if (!$open): ?>
    <div class="state"><h2>Registration is closed</h2><p>New accounts are not being accepted right now.</p><a class="btn" href="<?= e(base_url('login')) ?>">Sign in</a></div>
  <?php else: ?>
  <?php require dirname(__DIR__) . '/../components/errors.php'; ?>
  <form class="form" method="post" action="<?= e(base_url('register')) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="field"><label for="username">Username</label><input id="username" name="username" value="<?= e($old['username'] ?? '') ?>" autocomplete="username" required minlength="3" maxlength="30"></div>
    <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="email" required></div>
    <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" autocomplete="new-password" required minlength="10" aria-describedby="pwhelp"><small id="pwhelp" class="muted">At least 10 characters, with a letter and a number or symbol.</small></div>
    <div class="field"><label for="password2">Confirm password</label><input id="password2" type="password" name="password2" autocomplete="new-password" required></div>
    <button class="btn" type="submit">Create account</button>
  </form>
  <p class="muted">Already registered? <a class="link link--inline" href="<?= e(base_url('login')) ?>">Sign in</a></p>
  <?php endif; ?>
</section>
