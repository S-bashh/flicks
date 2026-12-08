<?php /** @var array $genres */ ?>
<h1 class="page__title">Genres</h1>
<form class="form form--inline" method="post" action="<?= e(base_url('admin/genres')) ?>"><?= csrf_field() ?>
  <div class="field"><label for="gname">New genre</label><input id="gname" name="name" required maxlength="60"></div><button class="btn" type="submit">Add genre</button></form>
<?php if (!$genres): ?><div class="state"><h2>No genres yet</h2><p>Add one above.</p></div><?php else: ?>
<div class="tblwrap"><table class="tbl">
  <thead><tr><th>Name</th><th>Movies</th><th>TV</th><th><span class="sr">Actions</span></th></tr></thead>
  <tbody><?php foreach ($genres as $g): ?>
    <tr><td><form class="inl" method="post" action="<?= e(base_url('admin/genres/' . $g['id'])) ?>"><?= csrf_field() ?>
        <label class="sr" for="g<?= (int) $g['id'] ?>">Rename <?= e($g['name']) ?></label><input id="g<?= (int) $g['id'] ?>" name="name" value="<?= e($g['name']) ?>" maxlength="60" required>
        <button class="btn btn--ghost btn--sm" type="submit">Rename</button></form><span class="muted">/genre/<?= e($g['slug']) ?></span></td>
      <td><?= (int) $g['movies'] ?></td><td><?= (int) $g['shows'] ?></td>
      <td class="tbl__act"><form method="post" action="<?= e(base_url('admin/genres/' . $g['id'] . '/delete')) ?>" data-confirm="Delete the genre <?= e($g['name']) ?>?"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">Delete</button></form></td></tr>
  <?php endforeach; ?></tbody>
</table></div><?php endif; ?>
