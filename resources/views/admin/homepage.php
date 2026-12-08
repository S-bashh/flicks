<?php /** @var array $sections, $featured, $candidates */ ?>
<h1 class="page__title">Homepage</h1>
<section class="panel"><h2>Sections</h2>
  <p class="muted">Choose which rows appear, their order (lowest first) and their titles.</p>
  <form method="post" action="<?= e(base_url('admin/homepage/sections')) ?>"><?= csrf_field() ?>
    <div class="tblwrap"><table class="tbl">
      <thead><tr><th>Show</th><th>Title</th><th>Order</th><th>Type</th></tr></thead>
      <tbody><?php foreach ($sections as $s): $i = (int) $s['id']; ?>
        <tr><td><input type="checkbox" name="s[<?= $i ?>][enabled]" value="1" aria-label="Show <?= e($s['title']) ?>"<?= $s['is_enabled'] ? ' checked' : '' ?>></td>
          <td><input class="cell" name="s[<?= $i ?>][title]" value="<?= e($s['title']) ?>" maxlength="60" required aria-label="Title for <?= e($s['section_key']) ?>"></td>
          <td><input class="cell cell--n" name="s[<?= $i ?>][order]" type="number" value="<?= (int) $s['sort_order'] ?>" aria-label="Order for <?= e($s['title']) ?>"></td>
          <td><code><?= e($s['section_key']) ?></code></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
    <p><button class="btn" type="submit">Save sections</button></p>
  </form>
</section>

<section class="panel"><h2>Featured hero</h2>
  <p class="muted">The homepage hero shows the first active, published entry in this list.</p>
  <?php if (!$featured): ?><p class="empty">Nothing featured. The hero will show the site tagline.</p><?php endif; ?>
  <?php foreach ($featured as $f): ?>
  <div class="lk <?= $f['is_active'] ? '' : 'lk--off' ?>">
    <form class="inl" method="post" action="<?= e(base_url('admin/homepage/featured/' . $f['id'] . '/update')) ?>"><?= csrf_field() ?>
      <strong><?= e($f['title'] ?? '(deleted title)') ?></strong> <span class="muted"><?= $f['content_type'] === 'movie' ? 'Movie' : 'TV' ?></span>
      <?php if (($f['status'] ?? '') !== 'published'): ?><span class="badge badge--draft">not published — skipped</span><?php endif; ?>
      <label class="sr" for="fo<?= (int) $f['id'] ?>">Order</label><input id="fo<?= (int) $f['id'] ?>" class="cell cell--n" name="order" type="number" value="<?= (int) $f['sort_order'] ?>">
      <label class="check"><input type="checkbox" name="active" value="1"<?= $f['is_active'] ? ' checked' : '' ?>> Active</label>
      <button class="btn btn--ghost btn--sm" type="submit">Save</button>
    </form>
    <form method="post" action="<?= e(base_url('admin/homepage/featured/' . $f['id'] . '/delete')) ?>" data-confirm="Remove from the hero?"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">Remove</button></form>
  </div>
  <?php endforeach; ?>
  <h3>Add to hero</h3>
  <?php if (!$candidates): ?><p class="empty">Publish a movie or TV show first.</p><?php else: ?>
  <form class="inl" method="post" action="<?= e(base_url('admin/homepage/featured')) ?>"><?= csrf_field() ?>
    <label class="sr" for="ft">Title</label>
    <select id="ft" name="title" class="cell" required><option value="">Choose a published title…</option>
      <?php foreach ($candidates as $c): ?><option value="<?= e($c['type'] . ':' . $c['id']) ?>"><?= e($c['title']) ?> (<?= $c['type'] === 'movie' ? 'movie' : 'TV' ?>)</option><?php endforeach; ?></select>
    <button class="btn btn--sm" type="submit">Add</button></form>
  <?php endif; ?>
</section>
