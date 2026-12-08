(function () {
  'use strict';

  var player = document.getElementById('watch-player');
  if (!player || typeof player.showModal !== 'function') { return; }

  var playerFrame = player.querySelector('[data-player-frame]');
  var picker = document.getElementById('episode-picker');
  var seasonSelect = picker && picker.querySelector('[data-series-season]');
  var episodeSelect = picker && picker.querySelector('[data-series-episode]');
  var stopPlayer = function () { playerFrame.textContent = ''; };

  var filterEpisodes = function () {
    if (!seasonSelect || !episodeSelect) { return; }
    var selectedSeason = seasonSelect.value;
    var firstAvailable = null;
    Array.prototype.forEach.call(episodeSelect.options, function (option) {
      var isAvailable = option.getAttribute('data-season') === selectedSeason;
      option.hidden = !isAvailable;
      option.disabled = !isAvailable;
      if (isAvailable && firstAvailable === null) { firstAvailable = option; }
    });
    if (firstAvailable) { episodeSelect.value = firstAvailable.value; }
  };

  if (seasonSelect && episodeSelect) {
    seasonSelect.addEventListener('change', filterEpisodes);
    filterEpisodes();
  }
  if (picker) {
    picker.querySelector('[data-picker-close]').addEventListener('click', function () { picker.close(); });
    picker.addEventListener('click', function (e) { if (e.target === picker) { picker.close(); } });
  }

  document.addEventListener('click', function (e) {
    var target = e.target;
    var chooseEpisode = target.closest && target.closest('[data-series-watch-open]');
    if (chooseEpisode) {
      if (picker && typeof picker.showModal === 'function') { picker.showModal(); }
      return;
    }

    var button = target.closest && target.closest('[data-player-open]');
    if (!button) { return; }

    var src = button.getAttribute('data-player-src') || '';
    if (button.hasAttribute('data-series-play')) {
      var seriesId = button.getAttribute('data-series-tmdb-id') || '';
      var seasonNumber = seasonSelect && seasonSelect.value;
      var episodeNumber = episodeSelect && episodeSelect.value;
      if (!/^\d+$/.test(seriesId) || !/^\d+$/.test(seasonNumber || '') || !/^\d+$/.test(episodeNumber || '')) {
        console.error('Invalid series episode selection.');
        return;
      }

      src = 'https://framextv.fun/embed/' + seriesId + '/' + seasonNumber + '/' + episodeNumber + '?controls=1';
      button.setAttribute('data-player-src', src);
      button.setAttribute('data-player-title', 'Play ' + (button.getAttribute('data-series-title') || 'TV series') + ' - Season ' + seasonNumber + ', Episode ' + episodeNumber);
      if (picker && picker.open) { picker.close(); }
    }

    if (!/^https:\/\/framextv\.fun\/embed\/\d+(?:\/\d+\/\d+)?\?controls=1$/.test(src)) {
      console.error('Invalid FrameX player URL.');
      return;
    }

    var frame = document.createElement('iframe');
    frame.src = src;
    frame.title = button.getAttribute('data-player-title') || 'Video player';
    frame.allow = 'autoplay; encrypted-media; picture-in-picture';
    frame.allowFullscreen = true;
    frame.referrerPolicy = 'strict-origin-when-cross-origin';
    playerFrame.appendChild(frame);
    player.showModal();
  });

  player.addEventListener('close', stopPlayer);
  player.querySelector('[data-player-close]').addEventListener('click', function () { player.close(); });
  player.addEventListener('click', function (e) { if (e.target === player) { player.close(); } });
})();
