<?php /** @var array|null $hidden @var string|null $heading, $submitLabel, $cancelUrl, $importPanel, $formAction @var ?array $movie @var array $form, $genres, $links @var string[] $errors */
$editing = $movie !== null; $v = static fn (string $k) => $form[$k] ?? '';
$action = $formAction ?? ($editing ? 'admin/movies/' . $movie['id'] : 'admin/movies'); ?>
<div class="adm-head"><h1 class="page__title"><?= e($heading ?? ($editing ? 'Edit movie' : 'Add movie')) ?></h1>
  <?php if ($editing && $movie['status'] === 'published'): ?><a class="btn btn--ghost" href="<?= e(base_url('movies/' . $movie['slug'])) ?>">View on site</a><?php endif; ?></div>
<?php require dirname(__DIR__) . '/../components/errors.php'; ?>
<form class="form formgrid" method="post" action="<?= e(base_url($action)) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <?php foreach (($hidden ?? []) as $hk => $hv): ?><input type="hidden" name="<?= e($hk) ?>" value="<?= e($hv) ?>"><?php endforeach; ?>
  <?php if (!empty($importPanel)) { require $importPanel; } ?>
  <div class="field span2"><label for="title">Title *</label><input id="title" name="title" value="<?= e($v('title')) ?>" required maxlength="255"></div>
  <div class="field"><label for="original_title">Original title</label><input id="original_title" name="original_title" value="<?= e($v('original_title')) ?>" maxlength="255"></div>
  <div class="field"><label for="alt_titles">Alternative titles</label><input id="alt_titles" name="alt_titles" value="<?= e($v('alt_titles')) ?>" maxlength="500" aria-describedby="alt-h"><small id="alt-h" class="muted">Searchable. Separate with commas.</small></div>
  <div class="field"><label for="slug">URL slug</label><input id="slug" name="slug" value="<?= e($v('slug')) ?>" maxlength="150" aria-describedby="slug-h"><small id="slug-h" class="muted">Leave blank to generate from the title.</small></div>
  <div class="field"><label for="status">Status</label><select id="status" name="status"><?php foreach (['draft' => 'Draft (hidden)', 'published' => 'Published', 'archived' => 'Archived (hidden)'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $v('status') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="field span2"><label for="synopsis">Synopsis</label><textarea id="synopsis" name="synopsis" rows="4" maxlength="5000"><?= e($v('synopsis')) ?></textarea></div>
  <div class="field"><label for="release_date">Release date</label><input id="release_date" type="date" name="release_date" value="<?= e($v('release_date')) ?>"></div>
  <div class="field"><label for="runtime_minutes">Runtime (minutes)</label><input id="runtime_minutes" type="number" name="runtime_minutes" min="1" max="1000" value="<?= e((string) $v('runtime_minutes')) ?>"></div>
  <div class="field"><label for="country">Country</label><input id="country" name="country" value="<?= e($v('country')) ?>" maxlength="80"></div>
  <div class="field"><label for="language">Language</label><input id="language" name="language" value="<?= e($v('language')) ?>" maxlength="40"></div>
  <div class="field"><label for="rating">Rating (0–10)</label><input id="rating" type="number" step="0.1" min="0" max="10" name="rating" value="<?= e((string) $v('rating')) ?>"></div>
  <div class="field"><label for="popularity">Popularity score</label><input id="popularity" type="number" step="0.001" min="0" max="100000" name="popularity" value="<?= e((string) $v('popularity')) ?>"></div>
  <div class="field"><label for="director">Director</label><input id="director" name="director" value="<?= e($v('director')) ?>" maxlength="160"></div>
  <div class="field"><label for="trailer">Trailer (YouTube link or ID)</label><input id="trailer" name="trailer" value="<?= e($v('trailer')) ?>" maxlength="200"></div>
  <div class="field span2"><label for="production_info">Production information</label><input id="production_info" name="production_info" value="<?= e($v('production_info')) ?>" maxlength="500"></div>
  <?php require dirname(__DIR__) . '/../components/admin-media-fields.php'; ?>
  <div class="span2 actions"><button class="btn" type="submit"><?= e($submitLabel ?? ($editing ? 'Save changes' : 'Create movie')) ?></button><a class="link" href="<?= e(base_url($cancelUrl ?? 'admin/movies')) ?>">Cancel</a></div>
</form>

<?php if ($editing): ?>
  <?php $linkType = 'movie'; $parentId = (int) $movie['id']; require dirname(__DIR__) . '/../components/admin-links.php'; ?>
  <section class="panel danger"><h2>Delete movie</h2><p class="muted">Removes the movie, its genres, cast links, download sources and uploaded images. This cannot be undone.</p>
    <form method="post" action="<?= e(base_url('admin/movies/' . $movie['id'] . '/delete')) ?>" data-confirm="Delete this movie and all its download sources?"><?= csrf_field() ?><button class="btn btn--danger" type="submit">Delete movie</button></form></section>
<?php endif; ?>
