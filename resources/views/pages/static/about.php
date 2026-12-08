<?php $contact = \App\Repositories\SettingsRepository::get('contact_email'); ?>
<article class="wrap prose">
  <h1 class="page__title">About FLICKS</h1>
  <p>FLICKS is a place to discover movies and TV series: browse by genre, year and rating, read about a title, watch trailers, and keep a personal watchlist. Some titles also have an embedded player, opened only when you press Play.</p>
  <h2>What we do, and what we don't</h2>
  <p>FLICKS <strong>does not host any video files</strong>. Some titles use an embedded FrameX TV player, which loads only when you press Play. Playback is provided by FrameX TV, not hosted by FLICKS.</p>
  <h2>Where the information comes from</h2>
  <p>Descriptions, cast lists, ratings, posters and backdrops come from our editors and, where enabled, from <a href="https://www.themoviedb.org/" rel="noopener">The Movie Database (TMDB)</a>. This product uses the TMDB API but is not endorsed or certified by TMDB. Trailers are played from YouTube only after you press Trailer.</p>
  <h2>Your account</h2>
  <p>You can browse without an account. Registering lets you save titles to a watchlist and see what you viewed recently. You can change your details, or delete your account and its data, at any time from your <a href="<?= e(base_url('account')) ?>">account page</a>.</p>
  <h2>Get in touch</h2>
  <p>Questions, corrections or feedback? Use the <a href="<?= e(base_url('contact')) ?>">contact form</a><?= $contact ? ' or write to ' . e($contact) : '' ?>.</p>
</article>
