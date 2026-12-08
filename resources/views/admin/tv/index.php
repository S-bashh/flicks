<?php /** @var array $result @var string $q, $status */ ?>
<div class="adm-head"><h1 class="page__title">TV shows</h1><div class="actions"><?php if (\App\Core\Auth::can('metadata.import')): ?><a class="btn btn--ghost" href="<?= e(base_url('admin/import?type=tv')) ?>">Import from TMDB</a><?php endif; ?><a class="btn" href="<?= e(base_url('admin/tv-shows/new')) ?>">Add TV show</a></div></div>
<form class="filters" method="get" action="<?= e(base_url('admin/tv-shows')) ?>">
  <div class="field"><label for="q">Search title</label><input id="q" name="q" value="<?= e($q) ?>" maxlength="100"></div>
  <div class="field"><label for="st">Status</label><select id="st" name="status"><option value="">All</option>
    <?php foreach (['draft', 'published', 'archived'] as $s): ?><option<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
  <div class="field field--btn"><button class="btn" type="submit">Filter</button><a class="link" href="<?= e(base_url('admin/tv-shows')) ?>">Reset</a></div>
</form>
<p class="count"><?= (int) $result['total'] ?> TV shows</p>
<?php if (!$result['items']): ?>
  <div class="state"><h2>No TV shows found</h2><p>Add your first series or adjust the filters.</p><a class="btn" href="<?= e(base_url('admin/tv-shows/new')) ?>">Add TV show</a></div>
<?php else: ?>
<div class="tblwrap"><table class="tbl">
  <thead><tr><th>Title</th><th>Year</th><th>Status</th><th>Seasons</th><th>Episodes</th><th>Clicks</th><th><span class="sr">Actions</span></th></tr></thead>
  <tbody><?php foreach ($result['items'] as $m): ?>
    <tr><td><a href="<?= e(base_url('admin/tv-shows/' . $m['id'] . '/edit')) ?>"><strong><?= e($m['title']) ?></strong></a><br><span class="muted">/tv-shows/<?= e($m['slug']) ?></span></td>
      <td><?= e((string) $m['year']) ?></td><td><span class="badge badge--<?= e($m['status']) ?>"><?= e($m['status']) ?></span></td>
      <td><?= (int) $m['season_count'] ?></td><td><?= (int) $m['episode_count'] ?></td><td><?= (int) $m['clicks'] ?></td>
      <td class="tbl__act"><a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/tv-shows/' . $m['id'] . '/edit')) ?>">Edit</a>
        <?php if ($m['status'] === 'published'): ?><a class="btn btn--ghost btn--sm" href="<?= e(base_url('tv-shows/' . $m['slug'])) ?>">View</a><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody>
</table></div>
<?php require dirname(__DIR__) . '/../components/pagination.php'; endif; ?>
