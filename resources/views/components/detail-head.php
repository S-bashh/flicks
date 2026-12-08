<?php /** @var array|bool|null $saved @var string $saveType @var array $item (title, poster_path, synopsis, rating, trailer_youtube_id, country, language) @var array $genres @var string $metaLine */
$po = image_url($item['poster_path'] ?? null, 'w500'); $yt = youtube_id($item['trailer_youtube_id'] ?? null); $tmdbId = (int) ($item['tmdb_id'] ?? 0); ?>
<header class="detail-hero">
  <div class="detail-hero__poster">
    <?php if ($po): ?><img src="<?= e($po) ?>" alt="Poster for <?= e($item['title']) ?>" width="500" height="750"><?php else: ?><span class="card__initial" aria-hidden="true"><?= e(preg_match('/^./u', $item['title'], $mm) ? $mm[0] : '?') ?></span><?php endif; ?>
  </div>
  <div class="detail-hero__text">
    <p class="eyebrow"><span class="eyebrow__dot" aria-hidden="true"></span><?= $saveType === 'movie' ? 'Film' : 'Series' ?></p>
    <h1><?= e($item['title']) ?></h1>
    <?php if (!empty($item['original_title']) && $item['original_title'] !== $item['title']): ?><p class="detail-hero__original">Original title · <?= e($item['original_title']) ?></p><?php endif; ?>
    <div class="detail__meta">
      <?php if ($metaLine !== ''): ?><span><?= e($metaLine) ?></span><?php endif; ?>
      <?php if ((float) $item['rating'] > 0): ?><span class="rating-pill"><span class="rating-star" aria-hidden="true">★</span> <?= e(number_format((float) $item['rating'], 1)) ?><span class="sr"> out of 10</span></span><?php endif; ?>
    </div>
    <?php if ($genres): ?><div class="chips"><?php foreach ($genres as $g): ?><a class="chip" href="<?= e(base_url('genre/' . $g['slug'])) ?>"><?= e($g['name']) ?></a><?php endforeach; ?></div><?php endif; ?>
  </div>
  <section class="detail-hero__overview" aria-labelledby="detail-overview">
    <h2 id="detail-overview">Overview</h2>
    <p data-overview-copy><?= e($item['synopsis'] ?: 'No synopsis available yet.') ?></p>
    <button class="detail-overview-toggle" type="button" data-overview-toggle aria-expanded="false" hidden>Read More</button>
  </section>
  <div class="actions detail__actions">
  <?php if ($saveType === 'movie' && $tmdbId > 0): ?><button class="btn" type="button" data-player-open data-player-src="<?= e('https://framextv.fun/embed/' . $tmdbId . '?controls=1') ?>" data-player-title="<?= e('Play ' . $item['title']) ?>"><svg class="btn__icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>Play</button><?php endif; ?>
  <?php if ($saveType === 'tv_show' && $tmdbId > 0 && !empty($episodeOptions)): ?><button class="btn" type="button" data-series-watch-open><svg class="btn__icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>Play</button><?php endif; ?>
  <?php if ($yt): ?><button class="btn btn--outline-glass" type="button" data-trailer="<?= e($yt) ?>"><svg class="btn__icon btn__icon--outline" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h16v12H4zM4 8l1-5 15 3-1 5M8 5l2 4m3-3 2 4m3-3 2 4"/></svg>Trailer</button><?php endif; ?>
  <div class="download-cta">
    <button class="btn btn--outline-glass" type="button" disabled><svg class="btn__icon btn__icon--outline" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v11m0 0 4-4m-4 4-4-4M5 17v3h14v-3"/></svg>Download</button>
    <small class="download-cta__note">Coming Soon!</small>
  </div>
  <?php if ($saved !== null): ?>
    <form method="post" action="<?= e(base_url('watchlist/toggle')) ?>" data-watch>
      <?= csrf_field() ?><input type="hidden" name="type" value="<?= e($saveType) ?>"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
      <button class="btn btn--ghost btn--sm watchlist-icon-btn<?= $saved ? ' is-saved' : '' ?>" type="submit" aria-label="<?= $saved ? 'Remove from watchlist' : 'Add to watchlist' ?>" title="<?= $saved ? 'Remove from watchlist' : 'Add to watchlist' ?>" aria-pressed="<?= $saved ? 'true' : 'false' ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg>
      </button>
    </form>
  <?php else: ?><a class="btn btn--ghost btn--sm watchlist-icon-btn" href="<?= e(login_url()) ?>" aria-label="Sign in to add to watchlist" title="Add to watchlist"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg></a><?php endif; ?>
  </div>
</header>
<?php if ($tmdbId > 0): ?>
<dialog class="modal" id="watch-player" aria-label="Play <?= e($item['title']) ?>">
  <button class="modal__x" type="button" data-player-close aria-label="Close player">×</button>
  <div class="modal__frame" data-player-frame></div>
</dialog>
<?php endif; ?>
<?php if ($saveType === 'tv_show' && $tmdbId > 0 && !empty($episodeOptions)): ?>
<?php
$episodeSeasons = [];
foreach ($episodeOptions as $episodeOption) {
    $episodeSeasons[(int) $episodeOption['season_number']] = true;
}
$selectedSeason = isset($current['season_number']) && isset($episodeSeasons[(int) $current['season_number']])
    ? (int) $current['season_number']
    : (int) $episodeOptions[0]['season_number'];
?>
<dialog class="modal modal--picker" id="episode-picker" aria-labelledby="episode-picker-title">
  <button class="modal__x" type="button" data-picker-close aria-label="Close episode selector">×</button>
  <div class="episode-picker__content">
    <p class="eyebrow">Series playback</p>
    <h2 id="episode-picker-title">Choose an episode</h2>
    <p class="episode-picker__intro">Select a season and episode to start watching.</p>
    <div class="episode-picker__fields">
      <label class="field" for="series-season">
        <span>Season</span>
        <select id="series-season" data-series-season>
          <?php foreach ($seasons as $season): ?>
            <?php $seasonNumber = (int) $season['season_number']; if (!isset($episodeSeasons[$seasonNumber])) { continue; } ?>
            <option value="<?= $seasonNumber ?>"<?= $seasonNumber === $selectedSeason ? ' selected' : '' ?>>Season <?= $seasonNumber ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field" for="series-episode">
        <span>Episode</span>
        <select id="series-episode" data-series-episode>
          <?php foreach ($episodeOptions as $episodeOption): ?>
            <option value="<?= (int) $episodeOption['episode_number'] ?>" data-season="<?= (int) $episodeOption['season_number'] ?>"<?= (int) $episodeOption['season_number'] === $selectedSeason ? '' : ' hidden disabled' ?>>Episode <?= (int) $episodeOption['episode_number'] ?> · <?= e($episodeOption['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <button class="btn episode-picker__play" type="button" data-player-open data-series-play data-series-tmdb-id="<?= $tmdbId ?>" data-series-title="<?= e($item['title']) ?>">Play episode</button>
  </div>
</dialog>
<?php endif; ?>
<?php if ($yt): ?>
<dialog class="modal" id="trailer" aria-label="Trailer for <?= e($item['title']) ?>">
  <button class="modal__x" type="button" data-close aria-label="Close trailer">×</button>
  <div class="modal__frame"></div>
</dialog>
<?php endif; ?>
