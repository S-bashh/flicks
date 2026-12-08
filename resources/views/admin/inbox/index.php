<?php /** @var string $tab, $status @var array $result, $counts */ ?>
<h1 class="page__title">Inbox</h1>
<nav class="tabs" aria-label="Inbox">
  <a href="<?= e(base_url('admin/inbox?tab=removal')) ?>"<?= $tab === 'removal' ? ' class="is-cur" aria-current="true"' : '' ?>>Removal requests <span class="muted">(<?= (int) $counts['removals'] ?> open)</span></a>
  <a href="<?= e(base_url('admin/inbox?tab=messages')) ?>"<?= $tab === 'messages' ? ' class="is-cur" aria-current="true"' : '' ?>>Messages <span class="muted">(<?= (int) $counts['messages'] ?> new)</span></a>
</nav>
<form class="filters" method="get" action="<?= e(base_url('admin/inbox')) ?>"><input type="hidden" name="tab" value="<?= e($tab) ?>">
  <div class="field"><label for="st">Status</label><select id="st" name="status"><option value="">All</option>
    <?php foreach (($tab === 'removal' ? ['open', 'reviewing', 'resolved', 'rejected'] : ['new', 'read', 'archived']) as $s): ?><option<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
  <div class="field field--btn"><button class="btn" type="submit">Filter</button></div>
</form>
<p class="count"><?= (int) $result['total'] ?> <?= $tab === 'removal' ? 'requests' : 'messages' ?></p>
<?php if (!$result['items']): ?><div class="state"><h2>Nothing here</h2><p><?= $tab === 'removal' ? 'No content-removal requests match.' : 'No messages match.' ?></p></div>
<?php elseif ($tab === 'removal'): ?>
<div class="tblwrap"><table class="tbl">
  <thead><tr><th>Reference</th><th>From</th><th>Page</th><th>Status</th><th>Received</th><th><span class="sr">Open</span></th></tr></thead>
  <tbody><?php foreach ($result['items'] as $x): ?>
    <tr><td><strong><?= e($x['reference']) ?></strong></td><td><?= e($x['requester_name']) ?></td><td class="small"><?= e(str_cut($x['target_url'], 60)) ?></td>
      <td><span class="badge badge--<?= $x['status'] === 'open' ? 'draft' : ($x['status'] === 'resolved' ? 'published' : 'archived') ?>"><?= e($x['status']) ?></span></td>
      <td class="nowrap"><?= e(date('j M Y H:i', strtotime($x['created_at']))) ?></td>
      <td class="tbl__act"><a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/inbox/removal/' . $x['id'])) ?>">Review</a></td></tr>
  <?php endforeach; ?></tbody>
</table></div>
<?php else: ?>
  <?php foreach ($result['items'] as $m): ?>
  <details class="lk<?= $m['status'] === 'archived' ? ' lk--off' : '' ?>"<?= $m['status'] === 'new' ? ' open' : '' ?>>
    <summary><strong><?= e($m['subject']) ?></strong> <span class="muted">— <?= e($m['name']) ?> &lt;<?= e($m['email']) ?>&gt; · <?= e(date('j M Y H:i', strtotime($m['created_at']))) ?></span> <span class="badge badge--<?= $m['status'] === 'new' ? 'draft' : 'archived' ?>"><?= e($m['status']) ?></span></summary>
    <p style="white-space:pre-wrap"><?= e($m['message']) ?></p>
    <div class="actions">
      <a class="btn btn--sm" href="mailto:<?= e($m['email']) ?>?subject=<?= e(rawurlencode('Re: ' . $m['subject'])) ?>">Reply by email</a>
      <?php foreach (['read' => 'Mark read', 'archived' => 'Archive', 'new' => 'Mark new'] as $s => $label): if ($s === $m['status']) { continue; } ?>
        <form method="post" action="<?= e(base_url('admin/inbox/messages/' . $m['id'] . '/status')) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="<?= e($s) ?>"><button class="btn btn--ghost btn--sm" type="submit"><?= e($label) ?></button></form>
      <?php endforeach; ?>
      <form method="post" action="<?= e(base_url('admin/inbox/messages/' . $m['id'] . '/delete')) ?>" data-confirm="Delete this message permanently?"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">Delete</button></form>
    </div>
  </details>
  <?php endforeach; ?>
<?php endif; ?>
<?php if ($result['items']) { require dirname(__DIR__) . '/../components/pagination.php'; } ?>
