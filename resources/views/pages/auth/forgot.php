<?php /** @var bool $mail */ ?>
<?php $canRequestReset = $mail || config('app.debug'); ?>
<section class="wrap authbox">
  <h1 class="page__title">Forgot your password?</h1>
  <?php if ($mail): ?>
  <p class="muted">Enter your email address and we will send you a reset link.</p>
  <?php elseif (config('app.debug')): ?>
  <div class="flash flash--warning">Development mode: no SMTP is configured, so reset links are written to <code>storage/logs/mail.log</code>.</div>
  <?php else: ?>
  <div class="flash flash--warning">Password reset is unavailable because this site cannot send email. Please contact the site administrator for help.</div>
  <?php endif; ?>
  <?php if ($canRequestReset): ?>
  <form class="form" method="post" action="<?= e(base_url('forgot-password')) ?>">
    <?= csrf_field() ?>
    <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" autocomplete="email" required></div>
    <button class="btn" type="submit">Send reset link</button>
  </form>
  <?php endif; ?>
  <p class="muted"><a class="link link--inline" href="<?= e(base_url('login')) ?>">Back to sign in</a></p>
</section>
