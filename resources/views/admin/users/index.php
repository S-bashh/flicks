<?php /** @var array $result @var string $q, $status */ ?>
<h1 class="page__title">Users</h1>
<form class="filters" method="get" action="<?= e(base_url('admin/users')) ?>">
  <div class="field"><label for="q">Search username or email</label><input id="q" name="q" value="<?= e($q) ?>" maxlength="100"></div>
  <div class="field"><label for="st">Status</label><select id="st" name="status"><option value="">All</option>
    <?php foreach (['active', 'suspended', 'pending'] as $s): ?><option<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
  <div class="field field--btn"><button class="btn" type="submit">Filter</button><a class="link" href="<?= e(base_url('admin/users')) ?>">Reset</a></div>
</form>
<p class="count"><?= (int) $result['total'] ?> users</p>
<?php if (!$result['items']): ?><div class="state"><h2>No users found</h2><p>Adjust the filters.</p></div><?php else: ?>
<div class="tblwrap"><table class="tbl">
  <thead><tr><th>User</th><th>Status</th><th>Roles</th><th>Joined</th><th>Last sign-in</th><th><span class="sr">Actions</span></th></tr></thead>
  <tbody><?php foreach ($result['items'] as $u): ?>
    <tr><td><a href="<?= e(base_url('admin/users/' . $u['id'])) ?>"><strong><?= e($u['username']) ?></strong></a><br><span class="muted"><?= e($u['email']) ?></span></td>
      <td><span class="badge badge--<?= $u['status'] === 'active' ? 'published' : ($u['status'] === 'suspended' ? 'archived' : 'draft') ?>"><?= e($u['status']) ?></span></td>
      <td><?= e($u['roles'] ?? '—') ?></td><td><?= e(date('j M Y', strtotime($u['created_at']))) ?></td>
      <td><?= $u['last_login_at'] ? e(date('j M Y', strtotime($u['last_login_at'] . ' UTC'))) : '—' ?></td>
      <td class="tbl__act"><a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/users/' . $u['id'])) ?>">Manage</a></td></tr>
  <?php endforeach; ?></tbody>
</table></div>
<?php require dirname(__DIR__) . '/../components/pagination.php'; endif; ?>
