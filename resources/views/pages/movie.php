<?php /** @var array $movie, $genres, $cast, $related */
$item = $movie;
$metaLine = implode(' · ', array_filter([$movie['release_year'], format_runtime((int) $movie['runtime_minutes']), $movie['country'], $movie['language']]));
$jsonld = array_filter([
  '@context' => 'https://schema.org', '@type' => 'Movie', 'name' => $movie['title'], 'description' => $movie['synopsis'],
  'datePublished' => $movie['release_date'], 'image' => image_url($movie['poster_path'], 'w500'),
  'genre' => array_column($genres, 'name'), 'director' => $movie['director'] ? ['@type' => 'Person', 'name' => $movie['director']] : null,
]);
$node = $jsonld; unset($node['@context']);
$jsonld = ['@context' => 'https://schema.org', '@graph' => [$node, ['@type' => 'BreadcrumbList', 'itemListElement' => [
  ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => site_url()],
  ['@type' => 'ListItem', 'position' => 2, 'name' => 'Movies', 'item' => site_url('movies')],
  ['@type' => 'ListItem', 'position' => 3, 'name' => $movie['title'], 'item' => site_url('movies/' . $movie['slug'])]]]]];
$detailBackdrop = image_url($movie['backdrop_path'] ?? null, 'w1280');
$detailPoster = image_url($movie['poster_path'] ?? null, 'w500');
$detailAmbientBackground = $detailBackdrop ?: $detailPoster;
$detailMobileBackground = $detailPoster ?: $detailBackdrop;
?>
<section class="detail-stage" style="--h:<?= crc32($movie['slug']) % 360 ?>">
  <?php if ($detailAmbientBackground): ?><img class="detail-stage__backdrop" src="<?= e($detailAmbientBackground) ?>" alt="" aria-hidden="true" fetchpriority="high"><?php endif; ?>
  <?php if ($detailMobileBackground): ?><img class="detail-stage__poster-bg" src="<?= e($detailMobileBackground) ?>" alt="" aria-hidden="true"><?php endif; ?>
  <?php if ($detailAmbientBackground): ?><img class="detail-stage__artwork" src="<?= e($detailAmbientBackground) ?>" alt="" aria-hidden="true"><?php endif; ?>
  <div class="wrap detail-page">
    <?php require dirname(__DIR__) . '/components/detail-head.php'; ?>
    <article class="detail-card">
      <div class="detail-card__content">
        <dl class="facts">
          <?php if ($movie['release_date']): ?><div><dt>Release date</dt><dd><?= e(date('j M Y', strtotime($movie['release_date']))) ?></dd></div><?php endif; ?>
          <?php if ($movie['director']): ?><div><dt>Director</dt><dd><?= e($movie['director']) ?></dd></div><?php endif; ?>
          <?php if ($movie['country']): ?><div><dt>Country</dt><dd><?= e($movie['country']) ?></dd></div><?php endif; ?>
          <?php if ($movie['language']): ?><div><dt>Language</dt><dd><?= e($movie['language']) ?></dd></div><?php endif; ?>
          <?php if ($movie['production_info']): ?><div><dt>Production</dt><dd><?= e($movie['production_info']) ?></dd></div><?php endif; ?>
        </dl>
        <?php if ($cast): ?>
        <section class="detail-section">
          <div class="section-head"><div><p class="eyebrow">On screen</p><h2>Cast</h2></div><span class="section-count"><?= count($cast) ?> credited</span></div>
          <?php require dirname(__DIR__) . '/components/cast-table.php'; ?>
        </section>
        <?php endif; ?>
      </div>
    </article>
  </div>
</section>
<?php if ($related) { $heading = 'More like this'; $items = $related; $type = 'movies'; require dirname(__DIR__) . '/components/row.php'; } ?>
