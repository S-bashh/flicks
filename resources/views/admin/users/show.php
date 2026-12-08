<?php use App\Core\Auth; /** @var array $u, $roles @var int[] $userRoleIds @var bool $self */ ?>
<div class="adm-head"><h1 class="page__title"><?= e($u['username']) ?></h1><a class="btn btn--ghost" href="<?= e(base_url('admin/users')) ?>">All users</a></div>
<dl class="facts">
  <div><dt>Email</dt><dd><?= e($u['email']) ?><?= $u['email_verified_at'] ? '' : ' <span class="muted">(unconfirmed)</span>' ?></dd></div>
  <div><dt>Status</dt><dd><?= e($u['status']) ?></dd></div>
  <div><dt>Joined</dt><dd><?= e(date('j M Y', strtotime($u['created_at']))) ?></dd></div>
  <div><dt>Last sign-in</dt><dd><?= $u['last_login_at'] ? e(date('j M Y H:i', strtotime($u['last_login_at'] . ' UTC'))) . ' UTC' : '—' ?></dd></div>
  <div><dt>Password change required</dt><dd><?= (int) $u['must_change_password'] ? 'Yes' : 'No' ?></dd></div>
</dl>
<?php if ($self): ?><div class="flash flash--info">This is your own account. Status, roles and deletion cannot be changed here.</div><?php endif; ?>

<section class="panel"><h2>Access</h2>
  <div class="actions">
    <?php if (!$self): ?>
      <?php if ($u['status'] === 'suspended' || $u['status'] === 'pending'): ?>
        <form method="post" action="<?= e(base_url('admin/users/' . $u['id'] . '/status')) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="active"><button class="btn" type="submit">Activate account</button></form>
      <?php endif; ?>
      <?php if ($u['status'] !== 'suspended'): ?>
        <form method="post" action="<?= e(base_url('admin/users/' . $u['id'] . '/status')) ?>" data-confirm="Suspend this account? They will be signed out."><?= csrf_field() ?><input type="hidden" name="status" value="suspended"><button class="btn btn--ghost" type="submit">Suspend</button></form>
      <?php endif; ?>
      <form method="post" action="<?= e(base_url('admin/users/' . $u['id'] . '/force-password')) ?>"><?= csrf_field() ?><button class="btn btn--ghost" type="submit">Require password change</button></form>
    <?php endif; ?>
  </div>
</section>

<section class="panel"><h2>Roles</h2>
  <?php if (!Auth::can('roles.assign')): ?>
    <p class="muted">Your role cannot assign roles. Current roles: <?= $userRoleIds ? e(implode(', ', array_column(array_filter($roles, static fn ($r) => in_array((int) $r['id'], $userRoleIds, true)), 'label'))) : 'none' ?>.</p>
  <?php elseif ($self): ?>
    <p class="muted">You cannot change your own roles.</p>
  <?php else: ?>
    <form class="form" method="post" action="<?= e(base_url('admin/users/' . $u['id'] . '/roles')) ?>"><?= csrf_field() ?>
      <fieldset class="field checks"><legend>Administrative roles</legend>
        <?php foreach ($roles as $r): ?><label class="check"><input type="checkbox" name="roles[]" value="<?= (int) $r['id'] ?>"<?= in_array((int) $r['id'], $userRoleIds, true) ? ' checked' : '' ?>> <?= e($r['label']) ?></label><?php endforeach; ?>
      </fieldset>
      <p class="muted">No role = a regular visitor account. Only a Super Administrator can grant or remove administrator roles.</p>
      <div><button class="btn" type="submit">Save roles</button></div>
    </form>
  <?php endif; ?>
</section>

<?php if (!$self): ?>
<section class="panel danger"><h2>Delete account</h2><p class="muted">Permanently removes the account, watchlist, history and search history. Activity-log entries are kept without the user link.</p>
  <form method="post" action="<?= e(base_url('admin/users/' . $u['id'] . '/delete')) ?>" data-confirm="Permanently delete this account?"><?= csrf_field() ?><button class="btn btn--danger" type="submit">Delete account</button></form></section>
<?php endif; ?>
