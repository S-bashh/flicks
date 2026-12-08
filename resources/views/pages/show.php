<?php /** @var array $show, $genres, $cast, $seasons, $current, $episodesBySeason, $related */
$item = $show;
$metaLine = implode(' · ', array_filter([$show['first_air_year'], count($seasons) ? count($seasons) . (count($seasons) === 1 ? ' season' : ' seasons') : null, $show['country'], $show['language']]));
$jsonld = array_filter([
  '@context' => 'https://schema.org', '@type' => 'TVSeries', 'name' => $show['title'], 'description' => $show['synopsis'],
  'startDate' => $show['first_air_date'], 'image' => image_url($show['poster_path'], 'w500'),
  'genre' => array_column($genres, 'name'), 'numberOfSeasons' => count($seasons) ?: null,
]);
$node = $jsonld; unset($node['@context']);
$jsonld = ['@context' => 'https://schema.org', '@graph' => [$node, ['@type' => 'BreadcrumbList', 'itemListElement' => [
  ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => site_url()],
  ['@type' => 'ListItem', 'position' => 2, 'name' => 'TV shows', 'item' => site_url('tv-shows')],
  ['@type' => 'ListItem', 'position' => 3, 'name' => $show['title'], 'item' => site_url('tv-shows/' . $show['slug'])]]]]];
$detailBackdrop = image_url($show['backdrop_path'] ?? null, 'w1280');
$detailPoster = image_url($show['poster_path'] ?? null, 'w500');
$detailAmbientBackground = $detailBackdrop ?: $detailPoster;
$detailMobileBackground = $detailPoster ?: $detailBackdrop;
?>
<section class="detail-stage" style="--h:<?= crc32($show['slug']) % 360 ?>">
  <?php if ($detailAmbientBackground): ?><img class="detail-stage__backdrop" src="<?= e($detailAmbientBackground) ?>" alt="" aria-hidden="true" fetchpriority="high"><?php endif; ?>
  <?php if ($detailMobileBackground): ?><img class="detail-stage__poster-bg" src="<?= e($detailMobileBackground) ?>" alt="" aria-hidden="true"><?php endif; ?>
  <?php if ($detailAmbientBackground): ?><img class="detail-stage__artwork" src="<?= e($detailAmbientBackground) ?>" alt="" aria-hidden="true"><?php endif; ?>
  <div class="wrap detail-page">
    <?php require dirname(__DIR__) . '/components/detail-head.php'; ?>
    <article class="detail-card">
      <div class="detail-card__content">
        <dl class="facts">
          <?php if ($show['first_air_date']): ?><div><dt>First aired</dt><dd><?= e(date('j M Y', strtotime($show['first_air_date']))) ?></dd></div><?php endif; ?>
          <div><dt>Seasons</dt><dd><?= count($seasons) ?></dd></div>
          <?php if ($show['country']): ?><div><dt>Country</dt><dd><?= e($show['country']) ?></dd></div><?php endif; ?>
          <?php if ($show['language']): ?><div><dt>Language</dt><dd><?= e($show['language']) ?></dd></div><?php endif; ?>
          <?php if ($show['series_info']): ?><div><dt>Series information</dt><dd><?= e($show['series_info']) ?></dd></div><?php endif; ?>
        </dl>
        <?php if ($cast): ?>
        <section class="detail-section">
          <div class="section-head"><div><p class="eyebrow">On screen</p><h2>Cast</h2></div><span class="section-count"><?= count($cast) ?> credited</span></div>
          <?php require dirname(__DIR__) . '/components/cast-table.php'; ?>
        </section>
        <?php endif; ?>
        <section class="detail-section" id="episodes">
          <div class="section-head"><div><p class="eyebrow">Series guide</p><h2>Seasons &amp; episodes</h2></div><span class="section-count"><?= count($seasons) ?> <?= count($seasons) === 1 ? 'season' : 'seasons' ?></span></div>
          <?php if (!$seasons): ?>
            <p class="empty">Episode information has not been added yet.</p>
          <?php else: ?>
            <div class="season-list" aria-label="Seasons">
              <?php foreach ($seasons as $se): $seasonEpisodes = $episodesBySeason[(int) $se['id']] ?? []; ?>
              <details class="season-accordion" name="series-seasons">
                <summary><span class="season-accordion__title">Season <?= (int) $se['season_number'] ?></span><span class="season-accordion__count"><?= count($seasonEpisodes) ?> <?= count($seasonEpisodes) === 1 ? 'episode' : 'episodes' ?></span></summary>
                <div class="season-accordion__content">
                  <?php if ($se['overview']): ?><p class="muted season-overview"><?= e($se['overview']) ?></p><?php endif; ?>
                  <?php if (!$seasonEpisodes): ?><p class="empty">No episodes have been added to this season yet.</p><?php else: ?>
                  <ol class="eps">
                    <?php foreach ($seasonEpisodes as $ep): ?>
                    <li class="ep">
                      <div class="ep__head"><span class="ep__no"><?= (int) $ep['episode_number'] ?></span>
                        <div><h3><?= e($ep['title']) ?></h3>
                          <p class="muted"><?= e(implode(' · ', array_filter([$ep['air_date'] ? date('j M Y', strtotime($ep['air_date'])) : null, $ep['runtime_minutes'] ? $ep['runtime_minutes'] . ' min' : null]))) ?></p></div>
                      </div>
                      <?php if ($ep['overview']): ?><p><?= e($ep['overview']) ?></p><?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                  </ol>
                  <?php endif; ?>
                </div>
              </details>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      </div>
    </article>
  </div>
</section>
<?php if ($related) { $heading = 'More like this'; $items = $related; $type = 'tv-shows'; require dirname(__DIR__) . '/components/row.php'; } ?>
