<?php /** @var array $values @var string[] $errors */ ?>
<h1 class="page__title">Settings</h1>
<?php require dirname(__DIR__) . '/components/errors.php'; ?>
<form class="form" method="post" action="<?= e(base_url('admin/settings')) ?>" style="max-width:640px">
  <?= csrf_field() ?>
  <div class="field"><label for="site_tagline">Site tagline</label><input id="site_tagline" name="site_tagline" maxlength="160" value="<?= e((string) $values['site_tagline']) ?>"><small class="muted">Shown in the footer and when no hero is featured.</small></div>
  <div class="field"><label for="contact_email">Contact email</label><input id="contact_email" type="email" name="contact_email" maxlength="190" value="<?= e((string) $values['contact_email']) ?>"><small class="muted">Shown in the footer. Leave empty to hide it.</small></div>
  <label class="check"><input type="checkbox" name="allow_registration" value="1"<?= $values['allow_registration'] === '1' ? ' checked' : '' ?>> Allow new visitors to register</label>
  <label class="check"><input type="checkbox" name="search_history_enabled" value="1"<?= $values['search_history_enabled'] === '1' ? ' checked' : '' ?>> Keep search history for signed-in users</label>
  <div class="field"><label for="link_domain_allowlist">Approved download domains</label>
    <textarea id="link_domain_allowlist" name="link_domain_allowlist" rows="3" maxlength="2000" placeholder="example.com, files.example.org"><?= e((string) $values['link_domain_allowlist']) ?></textarea>
    <small class="muted">When set, administrators can only add links on these domains (and their subdomains). Leave empty to allow any public http(s) site.</small></div>
  <div><button class="btn" type="submit">Save settings</button></div>
</form>
