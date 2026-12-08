<?php /** @var array $heroSlides @var array $blocks */
$jsonld = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'FLICKS', 'url' => site_url(), 'potentialAction' => ['@type' => 'SearchAction', 'target' => site_url('search') . '?q={search_term_string}', 'query-input' => 'required name=search_term_string']]; ?>
<?php if ($heroSlides): ?>
<?php $initialHero = $heroSlides[0]; $initialHeroImage = image_url(($initialHero['backdrop_path'] ?? null) ?: ($initialHero['poster_path'] ?? null), 'w1280'); ?>
<section class="hero hero--carousel" data-hero-carousel aria-label="Trending movies and TV shows" aria-roledescription="carousel">
  <?php if ($initialHeroImage): ?><img class="hero__ambient" data-hero-ambient src="<?= e($initialHeroImage) ?>" alt="" aria-hidden="true" fetchpriority="high"><?php endif; ?>
  <div class="hero__slides">
    <?php foreach ($heroSlides as $index => $hero): $heroImg = image_url($hero['backdrop_path'] ?? null, 'w1280'); $heroAmbientImage = $heroImg ?: image_url($hero['poster_path'] ?? null, 'w1280'); ?>
    <article class="hero__slide<?= $index === 0 ? ' is-active' : '' ?>" id="hero-slide-<?= $index ?>" data-hero-slide data-hero-ambient-src="<?= e($heroAmbientImage ?: '') ?>" style="--h:<?= crc32($hero['slug']) % 360 ?>" aria-label="<?= e(($index + 1) . ' of ' . count($heroSlides) . ': ' . $hero['title']) ?>" aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>"<?= $index === 0 ? '' : ' inert' ?>>
      <?php if ($heroImg): ?><img class="hero__img" src="<?= e($heroImg) ?>" alt="" <?= $index === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>><?php endif; ?>
      <div class="wrap hero__in">
        <p class="eyebrow"><span class="eyebrow__dot" aria-hidden="true"></span><?= e($hero['hero_label'] ?? 'Trending now') ?></p>
        <h1><?= e($hero['title']) ?></h1>
        <div class="hero__meta">
          <?php if ($hero['year']): ?><span><?= e((string) $hero['year']) ?></span><?php endif; ?>
          <?php if ($hero['runtime_minutes']): ?><span><?= e(format_runtime((int) $hero['runtime_minutes'])) ?></span><?php endif; ?>
          <?php if ((float) $hero['rating'] > 0): ?><span class="rating-pill"><span class="rating-star" aria-hidden="true">★</span> <?= e(number_format((float) $hero['rating'], 1)) ?></span><?php endif; ?>
        </div>
        <p class="hero__syn"><?= e($hero['synopsis']) ?></p>
        <div class="actions">
          <a class="btn" href="<?= e(base_url($hero['route'] . '/' . $hero['slug'])) ?>">View details <span aria-hidden="true">↗</span></a>
          <a class="btn btn--ghost" href="<?= e(base_url('movies')) ?>">Browse catalogue</a>
        </div>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php if (count($heroSlides) > 1): ?>
  <div class="hero__controls">
    <div class="hero__dots" role="group" aria-label="Choose a title">
      <?php foreach ($heroSlides as $index => $hero): ?>
      <button class="hero__dot<?= $index === 0 ? ' is-active' : '' ?>" type="button" data-hero-goto="<?= $index ?>" aria-label="<?= e('Show ' . $hero['title']) ?>" aria-controls="hero-slide-<?= $index ?>"<?= $index === 0 ? ' aria-current="true"' : '' ?>></button>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</section>
<?php else: ?>
<section class="hero"><div class="wrap hero__in">
  <p class="eyebrow"><span class="eyebrow__dot" aria-hidden="true"></span>Your next watch starts here</p>
  <h1>Discover movies &amp; TV</h1>
  <p class="hero__syn"><?= e((string) \App\Repositories\SettingsRepository::get('site_tagline')) ?></p>
  <div class="actions"><a class="btn" href="<?= e(base_url('movies')) ?>">Explore movies <span aria-hidden="true">↗</span></a><a class="btn btn--ghost" href="<?= e(base_url('tv-shows')) ?>">Explore TV</a></div>
</div></section>
<?php endif; ?>
<?php foreach ($blocks as $b): ?>
  <?php if ($b['key'] === 'genres'): ?>
  <section class="row"><div class="wrap"><h2><?= e($b['title']) ?></h2>
    <div class="chips"><?php foreach ($b['genres'] as $g): ?><a class="chip" href="<?= e(base_url('genre/' . $g['slug'])) ?>"><?= e($g['name']) ?></a><?php endforeach; ?></div></div></section>
  <?php else: $heading = $b['title']; $items = $b['items']; $type = $b['route']; require dirname(__DIR__) . '/components/row.php'; endif; ?>
<?php endforeach; ?>
<?php if (!$blocks): ?><div class="wrap page"><div class="state"><h2>Nothing to show yet</h2><p>All homepage sections are switched off.</p></div></div><?php endif; ?>
