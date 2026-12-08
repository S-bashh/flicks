<?php /** @var string $type, $q, $collection, $collectionLabel @var array $collectionOptions, $results, $imported, $newItems @var ?string $error @var bool $enabled */ ?>
<h1 class="page__title">Import from TMDB</h1>
<?php if (!$enabled): ?>
  <div class="state"><h2>TMDB is not configured</h2>
    <p>Add your TMDB API key to the <code>.env</code> file (<code>TMDB_API_KEY=…</code> or <code>TMDB_READ_TOKEN=…</code>), then reload this page. The key stays on the server and is never shown in the browser.</p>
    <p class="actions" style="justify-content:center"><a class="btn" href="<?= e(base_url('admin/movies/new')) ?>">Add a movie manually</a><a class="btn btn--ghost" href="<?= e(base_url('admin/tv-shows/new')) ?>">Add a TV show manually</a></div>
<?php else: ?>
<form class="filters" method="get" action="<?= e(base_url('admin/import')) ?>">
  <div class="field"><label for="type">Type</label><select id="type" name="type"><option value="movie"<?= $type === 'movie' ? ' selected' : '' ?>>Movie</option><option value="tv"<?= $type === 'tv' ? ' selected' : '' ?>>TV show</option></select></div>
  <div class="field" style="grid-column:span 2"><label for="q">Search by title</label><input id="q" name="q" value="<?= e($q) ?>" maxlength="100" minlength="2" placeholder="e.g. Interstellar"></div>
  <div class="field field--btn"><button class="btn" type="submit">Search TMDB</button></div>
</form>
<form class="filters" method="get" action="<?= e(base_url('admin/import')) ?>">
  <div class="field" style="grid-column:span 3"><label for="collection">Browse a TMDB list</label>
    <select id="collection" name="collection" required>
      <option value="">Choose a list…</option>
      <?php foreach ($collectionOptions as $value => $label): ?><option value="<?= e($value) ?>"<?= $collection === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="field field--btn"><button class="btn" type="submit">Browse list</button></div>
</form>
<?php if ($error): ?>
  <div class="flash flash--error" role="alert"><?= e($error) ?></div>
  <p class="muted">You can always <a class="link link--inline" href="<?= e(base_url($type === 'tv' ? 'admin/tv-shows/new' : 'admin/movies/new')) ?>">enter the details manually</a>.</p>
<?php elseif ($results !== null && !$results): ?>
  <div class="state"><h2><?= $collectionLabel ? e($collectionLabel) . ' has no results' : 'No results for “' . e($q) . '”' ?></h2><p>Try another TMDB list or search term.</p></div>
<?php elseif ($results): ?>
  <?php $batchItems = $collection !== '' && $type === 'tv' ? $results : $newItems; ?>
  <h2><?= e($collectionLabel ?? ('Search results for “' . $q . '”')) ?></h2>
  <p class="muted small"><?= count($results) ?> results · <?= count($newItems) ?> new. <?= $collection !== '' ? 'Showing TMDB page 1 (up to 20 titles). ' : '' ?>Imports are published immediately; duplicates are skipped. TV seasons and episodes are imported automatically.</p>
  <form method="post" action="<?= e(base_url('admin/import/bulk/' . $type)) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="q" value="<?= e($q) ?>">
    <input type="hidden" name="collection" value="<?= e($collection) ?>">
    <?php if ($collection !== ''): ?>
      <?php foreach ($batchItems as $x): ?><input type="hidden" name="ids[]" value="<?= (int) $x['id'] ?>"><?php endforeach; ?>
      <?php if ($batchItems): ?>
        <?php if ($type === 'tv'): ?>
          <div class="actions"><button class="btn" type="submit"><?= $newItems ? 'Import ' . count($newItems) . ' new show(s) and sync seasons/episodes' : 'Sync seasons/episodes for all ' . count($results) . ' shows' ?></button></div>
        <?php else: ?>
          <div class="actions"><button class="btn" type="submit">Import all <?= count($newItems) ?> new titles</button></div>
        <?php endif; ?>
      <?php else: ?><p class="empty">All titles in this TMDB list are already in your catalogue.</p><?php endif; ?>
    <?php else: ?>
      <div class="actions">
        <button class="btn" type="submit">Publish selected titles</button>
      </div>
      <p class="muted small">Select up to 20 titles. TV seasons and episodes are included automatically.</p>
    <?php endif; ?>
    <ul class="imp">
    <?php foreach ($results as $x): $name = $x['title'] ?? $x['name'] ?? '(untitled)'; $date = $x['release_date'] ?? $x['first_air_date'] ?? ''; $img = image_url(is_string($x['poster_path'] ?? null) ? $x['poster_path'] : null, 'w92'); ?>
      <li class="imp__row">
        <div class="imp__poster"><?php if ($img): ?><img src="<?= e($img) ?>" alt="" width="46" height="69" loading="lazy"><?php endif; ?></div>
        <div class="imp__body"><strong><?= e((string) $name) ?></strong> <span class="muted"><?= e(substr((string) $date, 0, 4)) ?><?= isset($x['vote_average']) && $x['vote_average'] > 0 ? ' · ★ ' . e(number_format((float) $x['vote_average'], 1)) : '' ?></span>
          <p class="muted small"><?= e(str_cut((string) ($x['overview'] ?? ''), 180)) ?></p></div>
        <div class="imp__act actions">
          <?php if (isset($imported[$x['id']])): ?>
            <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/' . ($type === 'tv' ? 'tv-shows' : 'movies') . '/' . $imported[$x['id']] . '/edit')) ?>">Already imported</a>
            <?php if ($type === 'tv'): ?><button class="btn btn--sm" type="submit" formmethod="post" formaction="<?= e(base_url('admin/import/tv/' . (int) $x['id'])) ?>">Sync seasons</button><?php endif; ?>
          <?php elseif ($collection === ''): ?>
            <label class="check"><input type="checkbox" name="ids[]" value="<?= (int) $x['id'] ?>"><span class="sr">Select <?= e((string) $name) ?></span></label>
            <button class="btn btn--sm" type="submit" formmethod="post" formaction="<?= e(base_url('admin/import/' . $type . '/' . (int) $x['id'])) ?>">Import</button>
          <?php else: ?>
            <span class="muted small">Ready to import</span>
          <?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
    </ul>
    <?php if ($collection === '' && $newItems): ?><div class="actions"><button class="btn" type="submit">Publish selected titles</button></div><?php endif; ?>
  </form>
<?php else: ?>
  <p class="muted">Search by title, or browse a TMDB list and publish all new results at once.</p>
<?php endif; ?>
<p class="muted small">Metadata and images provided by TMDB. This product uses the TMDB API but is not endorsed or certified by TMDB.</p>
<?php endif; ?>
