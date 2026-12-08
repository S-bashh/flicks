<?php /** @var string[] $errors */ ?>
<section class="wrap page account-page authbox authbox--wide">
  <h1 class="page__title">Delete account</h1>
  <?php $section = 'delete'; require dirname(__DIR__) . '/../components/account-nav.php'; ?>
  <?php require dirname(__DIR__) . '/../components/errors.php'; ?>
  <p>This permanently deletes your account, watchlist, viewing history and search history. It cannot be undone.</p>
  <form class="form" method="post" action="<?= e(base_url('account/delete')) ?>">
    <?= csrf_field() ?>
    <div class="field"><label for="dp">Password</label><input id="dp" type="password" name="password" autocomplete="current-password" required></div>
    <div class="field"><label for="dc">Type DELETE to confirm</label><input id="dc" name="confirm" autocomplete="off" required></div>
    <button class="btn btn--danger" type="submit">Permanently delete my account</button>
  </form>
</section>
