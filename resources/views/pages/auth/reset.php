<?php /** @var ?string $token @var string[] $errors */ ?>
<section class="wrap authbox">
  <h1 class="page__title">Choose a new password</h1>
  <?php if (!$token): ?>
    <div class="state"><h2>This link has expired</h2><p>Reset links are valid for one hour and can be used once.</p><a class="btn" href="<?= e(base_url('forgot-password')) ?>">Request a new link</a></div>
  <?php else: ?>
  <?php require dirname(__DIR__) . '/../components/errors.php'; ?>
  <form class="form" method="post" action="<?= e(base_url('reset-password/' . $token)) ?>">
    <?= csrf_field() ?>
    <div class="field"><label for="password">New password</label><input id="password" type="password" name="password" autocomplete="new-password" required minlength="10"></div>
    <div class="field"><label for="password2">Confirm new password</label><input id="password2" type="password" name="password2" autocomplete="new-password" required></div>
    <button class="btn" type="submit">Update password</button>
  </form>
  <?php endif; ?>
</section>
