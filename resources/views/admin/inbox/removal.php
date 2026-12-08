<?php /** @var array $req @var ?array $title_link */ ?>
<div class="adm-head"><h1 class="page__title"><?= e($req['reference']) ?></h1><a class="btn btn--ghost" href="<?= e(base_url('admin/inbox?tab=removal')) ?>">All requests</a></div>
<dl class="facts">
  <div><dt>Status</dt><dd><?= e($req['status']) ?></dd></div>
  <div><dt>From</dt><dd><?= e($req['requester_name']) ?><?= $req['organization'] ? ' (' . e($req['organization']) . ')' : '' ?></dd></div>
  <div><dt>Email</dt><dd><a class="link link--inline" href="mailto:<?= e($req['requester_email']) ?>"><?= e($req['requester_email']) ?></a></dd></div>
  <div><dt>Signature</dt><dd><?= e($req['signature']) ?></dd></div>
  <div><dt>Received</dt><dd><?= e(date('j M Y H:i', strtotime($req['created_at']))) ?></dd></div>
  <div><dt>Last handled by</dt><dd><?= e($req['handler'] ?? '—') ?></dd></div>
</dl>
<section class="panel"><h2>Page concerned</h2>
  <p style="word-break:break-all"><?= e($req['target_url']) ?></p>
  <?php if ($title_link): ?><p>Matches <strong><?= e($title_link['title']) ?></strong>. <a class="btn btn--sm" href="<?= e(base_url($title_link['admin'])) ?>">Open in admin to disable the download sources</a></p>
  <?php else: ?><p class="muted">This address does not match a movie or TV show page. Check it manually.</p><?php endif; ?>
</section>
<section class="panel"><h2>Request</h2><p style="white-space:pre-wrap"><?= e($req['details']) ?></p></section>
<section class="panel"><h2>Handling</h2>
  <form class="form" method="post" action="<?= e(base_url('admin/inbox/removal/' . $req['id'])) ?>"><?= csrf_field() ?>
    <div class="field"><label for="st">Status</label><select id="st" name="status"><?php foreach (['open', 'reviewing', 'resolved', 'rejected'] as $s): ?><option<?= $req['status'] === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="nt">Notes (included in the email when resolved or rejected)</label><textarea id="nt" name="notes" rows="4" maxlength="3000"><?= e((string) $req['admin_notes']) ?></textarea></div>
    <div><button class="btn" type="submit">Save</button></div>
  </form>
</section>
