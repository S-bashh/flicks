<?php /** @var string[] $errors @var string $old @var bool $showResend @var string $returnTo */ ?>
<section class="wrap authbox">
  <h1 class="page__title">Sign in</h1>
  <?php require dirname(__DIR__) . '/../components/errors.php'; ?>
  <?php if ($googleEnabled || $appleEnabled): ?>
  <div class="oauth-signin" aria-label="Social sign-in options">
    <?php if ($googleEnabled): ?>
    <a class="oauth-btn oauth-btn--google" href="<?= e(base_url('oauth/google?return_to=' . rawurlencode($returnTo))) ?>">
      <svg class="oauth-btn__icon" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.5l6.7-6.7C35.6 2.5 30.2 0 24 0 14.6 0 6.5 5.4 2.6 13.3l7.8 6.1C12.3 13.7 17.6 9.5 24 9.5z"/><path fill="#4285F4" d="M46.1 24.5c0-1.6-.1-3.2-.4-4.7H24v9h12.4c-.5 2.9-2.2 5.4-4.8 7.1l7.5 5.8c4.4-4.1 7-10.1 7-17.2z"/><path fill="#FBBC05" d="M10.4 28.7c-.6-1.5-.9-3.1-.9-4.7s.3-3.2.9-4.7l-7.8-6.1C.9 16.7 0 20.2 0 24s.9 7.3 2.6 10.8l7.8-6.1z"/><path fill="#34A853" d="M24 48c6.2 0 11.4-2 15.2-5.3l-7.5-5.8c-2.1 1.4-4.7 2.2-7.7 2.2-6.4 0-11.7-4.2-13.6-10l-7.8 6.1C6.5 43 14.6 48 24 48z"/></svg>
      Continue with Google
    </a>
    <?php endif; ?>
    <?php if ($appleEnabled): ?>
    <a class="oauth-btn oauth-btn--apple" href="<?= e(base_url('oauth/apple?return_to=' . rawurlencode($returnTo))) ?>">
      <svg class="oauth-btn__icon oauth-btn__icon--apple" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M16.7 12.8c0-2.2 1.8-3.3 1.9-3.4a4.2 4.2 0 0 0-3.3-1.8c-1.4-.2-2.7.8-3.4.8-.7 0-1.8-.8-3-.8a4.5 4.5 0 0 0-3.8 2.3c-1.6 2.8-.4 6.9 1.2 9.1.8 1.1 1.7 2.3 2.9 2.2 1.1 0 1.6-.7 3-.7 1.4 0 1.8.7 3 .7 1.2 0 2-.9 2.8-2.1.9-1.2 1.2-2.4 1.2-2.5-.1 0-2.5-1-2.5-3.8ZM14.5 6.2c.6-.8 1-1.9.9-3-.9 0-2.1.6-2.8 1.4-.6.7-1.1 1.8-1 2.9 1.1.1 2.2-.5 2.9-1.3Z"/></svg>
      Continue with Apple
    </a>
    <?php endif; ?>
  </div>
  <div class="oauth-divider"><span>or sign in with email</span></div>
  <?php endif; ?>
  <form class="form" method="post" action="<?= e(base_url('login')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
    <div class="field"><label for="identifier">Username or email</label><input id="identifier" name="identifier" value="<?= e($old) ?>" autocomplete="username" required maxlength="190"></div>
    <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" autocomplete="current-password" required></div>
    <button class="btn" type="submit">Sign in</button>
  </form>
  <?php if ($showResend): ?>
  <form class="form form--inline" method="post" action="<?= e(base_url('resend-verification')) ?>">
    <?= csrf_field() ?>
    <div class="field"><label for="remail">Email for a new confirmation link</label><input id="remail" type="email" name="email" required></div>
    <button class="btn btn--ghost" type="submit">Resend link</button>
  </form>
  <?php endif; ?>
  <p class="muted"><a class="link link--inline" href="<?= e(base_url('forgot-password')) ?>">Forgot your password?</a> · <a class="link link--inline" href="<?= e(base_url('register')) ?>">Create an account</a></p>
</section>
