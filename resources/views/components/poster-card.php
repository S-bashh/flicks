<?php /** @var array $item @var string $type (route segment: movies|tv-shows) */
$img = image_url($item['poster_path'] ?? null, 'w342');
$route = $item['route'] ?? $type;
$kind = $route === 'tv-shows' ? 'TV series' : 'Movie'; ?>
<a class="card" href="<?= e(base_url($route . '/' . $item['slug'])) ?>">
  <div class="card__poster" style="--h:<?= (crc32($item['slug']) % 360) ?>">
    <?php if ($img): ?>
      <img src="<?= e($img) ?>" alt="Poster for <?= e($item['title']) ?>" loading="lazy" width="342" height="513">
    <?php else: ?>
      <span class="card__initial" aria-hidden="true"><?= e(preg_match('/^./u', $item['title'], $mm) ? $mm[0] : '?') ?></span>
    <?php endif; ?>
    <?php if ((float) $item['rating'] > 0): ?><span class="card__rating"><span class="rating-star" aria-hidden="true">★</span> <?= e(number_format((float) $item['rating'], 1)) ?></span><?php endif; ?>
    <span class="card__play" aria-hidden="true"><span class="card__play-icon"><svg viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg></span></span>
  </div>
  <div class="card__info">
    <p class="card__title"><?= e($item['title']) ?></p>
    <div class="card__meta"><span><?= e((string) $item['release_year']) ?></span><span class="card__kind"><?= e($kind) ?></span></div>
  </div>
</a>
