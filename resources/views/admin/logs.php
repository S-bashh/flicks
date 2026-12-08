<?php /** @var array $result, $actions @var string $action, $user */ ?>
<h1 class="page__title">Activity log</h1>
<form class="filters" method="get" action="<?= e(base_url('admin/logs')) ?>">
  <div class="field"><label for="a">Action</label><select id="a" name="action"><option value="">All actions</option>
    <?php foreach ($actions as $a): ?><option<?= $action === $a ? ' selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="u">Username</label><input id="u" name="user" value="<?= e($user) ?>" maxlength="40"></div>
  <div class="field field--btn"><button class="btn" type="submit">Filter</button><a class="link" href="<?= e(base_url('admin/logs')) ?>">Reset</a></div>
</form>
<p class="count"><?= (int) $result['total'] ?> entries</p>
<?php if (!$result['items']): ?><div class="state"><h2>No log entries</h2><p>Sensitive actions are recorded here automatically.</p></div><?php else: ?>
<div class="tblwrap"><table class="tbl">
  <thead><tr><th>When (UTC)</th><th>Action</th><th>By</th><th>Target</th><th>Details</th><th>IP</th></tr></thead>
  <tbody><?php foreach ($result['items'] as $l): $ip = $l['ip_address'] !== null ? @inet_ntop($l['ip_address']) : null; ?>
    <tr><td class="nowrap"><?= e($l['created_at']) ?></td><td><code><?= e($l['action']) ?></code></td><td><?= e($l['username'] ?? 'guest/deleted') ?></td>
      <td><?= e(trim(($l['entity_type'] ?? '') . ($l['entity_id'] ? ' #' . $l['entity_id'] : ''))) ?></td>
      <td class="muted small"><?= e(str_cut((string) $l['details'], 160)) ?></td><td class="muted"><?= e($ip ?: '—') ?></td></tr>
  <?php endforeach; ?></tbody>
</table></div>
<?php require dirname(__DIR__) . '/components/pagination.php'; endif; ?>
