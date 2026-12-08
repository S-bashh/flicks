<?php /** @var string[] $errors @var array $old */ $contact = \App\Repositories\SettingsRepository::get('contact_email'); ?>
<section class="wrap authbox authbox--wide" style="padding-top:var(--s4)">
  <h1 class="page__title">Contact us</h1>
  <p class="muted">Questions, corrections or feedback are welcome.<?= $contact ? ' You can also email <a class="link link--inline" href="mailto:' . e($contact) . '">' . e($contact) . '</a>.' : '' ?></p>
  <?php require dirname(__DIR__) . '/../components/errors.php'; ?>
  <form class="form" method="post" action="<?= e(base_url('contact')) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="hp" aria-hidden="true"><label>Leave this field empty<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <div class="field"><label for="c-name">Your name</label><input id="c-name" name="name" value="<?= e($old['name'] ?? '') ?>" required maxlength="120" autocomplete="name"></div>
    <div class="field"><label for="c-email">Email</label><input id="c-email" type="email" name="email" value="<?= e($old['email'] ?? '') ?>" required maxlength="190" autocomplete="email"></div>
    <div class="field"><label for="c-subject">Subject</label><input id="c-subject" name="subject" value="<?= e($old['subject'] ?? '') ?>" required maxlength="160"></div>
    <div class="field"><label for="c-msg">Message</label><textarea id="c-msg" name="message" rows="6" required minlength="10" maxlength="5000"><?= e($old['message'] ?? '') ?></textarea></div>
    <div><button class="btn" type="submit">Send message</button></div>
  </form>
</section>
