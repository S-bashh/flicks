<?php /** @var array|null $hidden @var string|null $heading, $submitLabel, $cancelUrl, $importPanel, $formAction @var ?array $show @var array $form, $genres, $seasons, $episodes, $links @var ?array $current @var string[] $errors */
$editing = $show !== null; $v = static fn (string $k) => $form[$k] ?? '';
$action = $formAction ?? ($editing ? 'admin/tv-shows/' . $show['id'] : 'admin/tv-shows'); $allLinks = $links; ?>
<div class="adm-head"><h1 class="page__title"><?= e($heading ?? ($editing ? 'Edit TV show' : 'Add TV show')) ?></h1>
  <?php if ($editing && $show['status'] === 'published'): ?><a class="btn btn--ghost" href="<?= e(base_url('tv-shows/' . $show['slug'])) ?>">View on site</a><?php endif; ?></div>
<?php require dirname(__DIR__) . '/../components/errors.php'; ?>
<form class="form formgrid" method="post" action="<?= e(base_url($action)) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <?php foreach (($hidden ?? []) as $hk => $hv): ?><input type="hidden" name="<?= e($hk) ?>" value="<?= e($hv) ?>"><?php endforeach; ?>
  <?php if (!empty($importPanel)) { require $importPanel; } ?>
  <div class="field span2"><label for="title">Title *</label><input id="title" name="title" value="<?= e($v('title')) ?>" required maxlength="255"></div>
  <div class="field"><label for="original_title">Original title</label><input id="original_title" name="original_title" value="<?= e($v('original_title')) ?>" maxlength="255"></div>
  <div class="field"><label for="alt_titles">Alternative titles</label><input id="alt_titles" name="alt_titles" value="<?= e($v('alt_titles')) ?>" maxlength="500"></div>
  <div class="field"><label for="slug">URL slug</label><input id="slug" name="slug" value="<?= e($v('slug')) ?>" maxlength="150" aria-describedby="slug-h"><small id="slug-h" class="muted">Leave blank to generate from the title.</small></div>
  <div class="field"><label for="status">Status</label><select id="status" name="status"><?php foreach (['draft' => 'Draft (hidden)', 'published' => 'Published', 'archived' => 'Archived (hidden)'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $v('status') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="field span2"><label for="synopsis">Synopsis</label><textarea id="synopsis" name="synopsis" rows="4" maxlength="5000"><?= e($v('synopsis')) ?></textarea></div>
  <div class="field"><label for="first_air_date">First air date</label><input id="first_air_date" type="date" name="first_air_date" value="<?= e($v('first_air_date')) ?>"></div>
  <div class="field"><label for="country">Country</label><input id="country" name="country" value="<?= e($v('country')) ?>" maxlength="80"></div>
  <div class="field"><label for="language">Language</label><input id="language" name="language" value="<?= e($v('language')) ?>" maxlength="40"></div>
  <div class="field"><label for="rating">Rating (0–10)</label><input id="rating" type="number" step="0.1" min="0" max="10" name="rating" value="<?= e((string) $v('rating')) ?>"></div>
  <div class="field"><label for="popularity">Popularity score</label><input id="popularity" type="number" step="0.001" min="0" max="100000" name="popularity" value="<?= e((string) $v('popularity')) ?>"></div>
  <div class="field"><label for="trailer">Trailer (YouTube link or ID)</label><input id="trailer" name="trailer" value="<?= e($v('trailer')) ?>" maxlength="200"></div>
  <div class="field span2"><label for="series_info">Series information</label><input id="series_info" name="series_info" value="<?= e($v('series_info')) ?>" maxlength="500" placeholder="Network, status, episode format…"></div>
  <?php require dirname(__DIR__) . '/../components/admin-media-fields.php'; ?>
  <div class="span2 actions"><button class="btn" type="submit"><?= e($submitLabel ?? ($editing ? 'Save changes' : 'Create TV show')) ?></button><a class="link" href="<?= e(base_url($cancelUrl ?? 'admin/tv-shows')) ?>">Cancel</a></div>
</form>

<?php if ($editing): ?>
<section class="panel" id="episodes">
  <h2>Seasons &amp; episodes</h2>
  <?php if ($seasons): ?>
  <nav class="tabs" aria-label="Seasons">
    <?php foreach ($seasons as $se): ?><a href="<?= e(base_url('admin/tv-shows/' . $show['id'] . '/edit?season=' . $se['season_number'] . '#episodes')) ?>"<?= $current && $se['id'] === $current['id'] ? ' class="is-cur" aria-current="true"' : '' ?>><?= (int) $se['season_number'] === 0 ? 'Specials' : 'Season ' . (int) $se['season_number'] ?> <span class="muted">(<?= (int) $se['episode_count'] ?>)</span></a><?php endforeach; ?>
  </nav>
  <?php else: ?><p class="empty">No seasons yet. Add the first one below.</p><?php endif; ?>

  <details class="lk__edit"<?= $seasons ? '' : ' open' ?>><summary>Add a season</summary>
    <form class="form formgrid" method="post" action="<?= e(base_url('admin/tv-shows/' . $show['id'] . '/seasons')) ?>"><?= csrf_field() ?>
      <div class="field"><label for="ns-n">Season number *</label><input id="ns-n" name="season_number" type="number" min="0" max="200" required value="<?= count($seasons) + 1 ?>"></div>
      <div class="field"><label for="ns-t">Title</label><input id="ns-t" name="title" maxlength="160"></div>
      <div class="field"><label for="ns-d">Air date</label><input id="ns-d" name="air_date" type="date"></div>
      <div class="field span2"><label for="ns-o">Overview</label><textarea id="ns-o" name="overview" rows="2" maxlength="3000"></textarea></div>
      <div class="span2"><button class="btn btn--sm" type="submit">Add season</button></div>
    </form>
  </details>

  <?php if ($current): ?>
  <div class="season">
    <div class="adm-head"><h3><?= (int) $current['season_number'] === 0 ? 'Specials' : 'Season ' . (int) $current['season_number'] ?><?= $current['title'] ? ' — ' . e($current['title']) : '' ?></h3>
      <form method="post" action="<?= e(base_url('admin/seasons/' . $current['id'] . '/delete')) ?>" data-confirm="Delete this season, all its episodes and their download sources?"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">Delete season</button></form></div>
    <details class="lk__edit"><summary>Edit season details</summary>
      <form class="form formgrid" method="post" action="<?= e(base_url('admin/seasons/' . $current['id'] . '/update')) ?>"><?= csrf_field() ?>
        <div class="field"><label for="es-n">Season number *</label><input id="es-n" name="season_number" type="number" min="0" max="200" required value="<?= (int) $current['season_number'] ?>"></div>
        <div class="field"><label for="es-t">Title</label><input id="es-t" name="title" maxlength="160" value="<?= e((string) $current['title']) ?>"></div>
        <div class="field"><label for="es-d">Air date</label><input id="es-d" name="air_date" type="date" value="<?= e((string) $current['air_date']) ?>"></div>
        <div class="field span2"><label for="es-o">Overview</label><textarea id="es-o" name="overview" rows="2" maxlength="3000"><?= e((string) $current['overview']) ?></textarea></div>
        <div class="span2"><button class="btn btn--sm" type="submit">Save season</button></div>
      </form>
    </details>

    <?php if (!$episodes): ?><p class="empty">No episodes in this season yet.</p><?php endif; ?>
    <?php foreach ($episodes as $ep): ?>
    <article class="epadm">
      <div class="epadm__head"><span class="ep__no"><?= (int) $ep['episode_number'] ?></span>
        <div><strong><?= e($ep['title']) ?></strong><br><span class="muted"><?= e(implode(' · ', array_filter([$ep['air_date'], $ep['runtime_minutes'] ? $ep['runtime_minutes'] . ' min' : null]))) ?></span></div>
        <form method="post" action="<?= e(base_url('admin/episodes/' . $ep['id'] . '/delete')) ?>" data-confirm="Delete this episode and its download sources?"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">Delete</button></form></div>
      <details class="lk__edit"><summary>Edit episode</summary>
        <form class="form formgrid" method="post" action="<?= e(base_url('admin/episodes/' . $ep['id'] . '/update')) ?>"><?= csrf_field() ?>
          <div class="field"><label for="ee<?= (int) $ep['id'] ?>-n">Episode number *</label><input id="ee<?= (int) $ep['id'] ?>-n" name="episode_number" type="number" min="1" max="9999" required value="<?= (int) $ep['episode_number'] ?>"></div>
          <div class="field"><label for="ee<?= (int) $ep['id'] ?>-t">Title *</label><input id="ee<?= (int) $ep['id'] ?>-t" name="title" required maxlength="255" value="<?= e($ep['title']) ?>"></div>
          <div class="field"><label for="ee<?= (int) $ep['id'] ?>-d">Air date</label><input id="ee<?= (int) $ep['id'] ?>-d" name="air_date" type="date" value="<?= e((string) $ep['air_date']) ?>"></div>
          <div class="field"><label for="ee<?= (int) $ep['id'] ?>-r">Runtime (min)</label><input id="ee<?= (int) $ep['id'] ?>-r" name="runtime_minutes" type="number" min="1" max="1000" value="<?= e((string) $ep['runtime_minutes']) ?>"></div>
          <div class="field span2"><label for="ee<?= (int) $ep['id'] ?>-o">Description</label><textarea id="ee<?= (int) $ep['id'] ?>-o" name="overview" rows="2" maxlength="3000"><?= e((string) $ep['overview']) ?></textarea></div>
          <div class="span2"><button class="btn btn--sm" type="submit">Save episode</button></div>
        </form>
      </details>
      <?php $links = $allLinks[$ep['id']] ?? []; $linkType = 'episode'; $parentId = (int) $ep['id']; $anchor = 'links-ep' . $ep['id']; $compact = true; require dirname(__DIR__) . '/../components/admin-links.php'; ?>
    </article>
    <?php endforeach; $anchor = null; $compact = false; ?>

    <details class="lk__edit"<?= $episodes ? '' : ' open' ?>><summary>Add an episode</summary>
      <form class="form formgrid" method="post" action="<?= e(base_url('admin/seasons/' . $current['id'] . '/episodes')) ?>"><?= csrf_field() ?>
        <div class="field"><label for="ne-n">Episode number *</label><input id="ne-n" name="episode_number" type="number" min="1" max="9999" required value="<?= count($episodes) + 1 ?>"></div>
        <div class="field"><label for="ne-t">Title *</label><input id="ne-t" name="title" required maxlength="255"></div>
        <div class="field"><label for="ne-d">Air date</label><input id="ne-d" name="air_date" type="date"></div>
        <div class="field"><label for="ne-r">Runtime (min)</label><input id="ne-r" name="runtime_minutes" type="number" min="1" max="1000"></div>
        <div class="field span2"><label for="ne-o">Description</label><textarea id="ne-o" name="overview" rows="2" maxlength="3000"></textarea></div>
        <div class="span2"><button class="btn btn--sm" type="submit">Add episode</button></div>
      </form>
    </details>
  </div>
  <?php endif; ?>
</section>

<section class="panel danger"><h2>Delete TV show</h2><p class="muted">Removes the show, all seasons, episodes, download sources and uploaded images. This cannot be undone.</p>
  <form method="post" action="<?= e(base_url('admin/tv-shows/' . $show['id'] . '/delete')) ?>" data-confirm="Delete this TV show with all seasons and episodes?"><?= csrf_field() ?><button class="btn btn--danger" type="submit">Delete TV show</button></form></section>
<?php endif; ?>
