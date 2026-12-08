(function () {
  'use strict';

  // ---- Header hide-on-scroll ----
  var header = document.querySelector('.nav');
  if (header) {
    var lastY = window.scrollY || window.pageYOffset;
    var downwardDistance = 0;
    var ticking = false;
    var revealHeader = function () { header.classList.remove('nav--hidden'); };

    header.addEventListener('focusin', revealHeader);
    window.addEventListener('scroll', function () {
      if (ticking) { return; }
      ticking = true;
      window.requestAnimationFrame(function () {
        var currentY = window.scrollY || window.pageYOffset;
        var delta = currentY - lastY;
        lastY = currentY;

        if (currentY <= 32 || header.contains(document.activeElement)) {
          revealHeader();
          downwardDistance = 0;
          ticking = false;
          return;
        }

        if (delta > 0) {
          downwardDistance += delta;
          if (downwardDistance >= 10) {
            header.classList.add('nav--hidden');
            downwardDistance = 0;
          }
        } else if (delta < 0) {
          downwardDistance = 0;
          revealHeader();
        }
        ticking = false;
      });
    }, { passive: true });
  }

  // ---- Live search suggestions ----
  var form = document.querySelector('form[data-suggest]');
  if (form) {
    var input = form.querySelector('input[name="q"]');
    var list = form.querySelector('.suggest');
    var endpoint = form.getAttribute('data-suggest');
    var timer = null, ctrl = null;

    var close = function () { list.hidden = true; list.textContent = ''; input.setAttribute('aria-expanded', 'false'); };
    var skeleton = function () {
      list.textContent = '';
      for (var i = 0; i < 3; i++) { var li = document.createElement('li'); li.className = 'skeleton'; list.appendChild(li); }
      list.hidden = false;
    };
    var render = function (rows) {
      list.textContent = '';
      if (!rows.length) { close(); return; }
      rows.forEach(function (r) {
        var li = document.createElement('li'); li.setAttribute('role', 'option');
        var a = document.createElement('a'); a.href = r.url;
        var t = document.createElement('span'); t.textContent = r.title + (r.year ? ' (' + r.year + ')' : '');
        var k = document.createElement('small'); k.textContent = r.kind;
        a.appendChild(t); a.appendChild(k); li.appendChild(a); list.appendChild(li);
      });
      list.hidden = false; input.setAttribute('aria-expanded', 'true');
    };

    input.addEventListener('input', function () {
      clearTimeout(timer);
      var q = input.value.trim();
      if (q.length < 2) { close(); return; }
      timer = setTimeout(function () {
        if (ctrl) ctrl.abort();
        ctrl = new AbortController();
        skeleton();
        fetch(endpoint + '?q=' + encodeURIComponent(q), { signal: ctrl.signal, headers: { Accept: 'application/json' } })
          .then(function (r) { if (!r.ok) throw new Error('bad'); return r.json(); })
          .then(render)
          .catch(function (e) { if (e.name !== 'AbortError') close(); });
      }, 200);
    });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') close();
      if (e.key === 'ArrowDown') { var a = list.querySelector('a'); if (a) { e.preventDefault(); a.focus(); } }
    });
    list.addEventListener('keydown', function (e) {
      var cur = document.activeElement;
      if (e.key === 'Escape') { close(); input.focus(); }
      if (e.key === 'ArrowDown' && cur.parentElement.nextElementSibling) { e.preventDefault(); cur.parentElement.nextElementSibling.firstChild.focus(); }
      if (e.key === 'ArrowUp') { e.preventDefault(); var p = cur.parentElement.previousElementSibling; (p ? p.firstChild : input).focus(); }
    });
    document.addEventListener('click', function (e) { if (!form.contains(e.target)) close(); });
  }

  // ---- Trailer dialog (iframe is only created on open) ----
  var openBtn = document.querySelector('[data-trailer]');
  var dlg = document.getElementById('trailer');
  if (openBtn && dlg && typeof dlg.showModal === 'function') {
    var frame = dlg.querySelector('.modal__frame');
    var stop = function () { frame.textContent = ''; };
    openBtn.addEventListener('click', function () {
      var f = document.createElement('iframe');
      f.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(openBtn.getAttribute('data-trailer')) + '?autoplay=1&rel=0';
      f.title = 'Trailer'; f.allow = 'autoplay; encrypted-media; picture-in-picture'; f.allowFullscreen = true;
      frame.appendChild(f); dlg.showModal();
    });
    dlg.addEventListener('close', stop);
    dlg.querySelector('[data-close]').addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
  } else if (openBtn) {
    openBtn.addEventListener('click', function () { window.open('https://www.youtube.com/watch?v=' + encodeURIComponent(openBtn.getAttribute('data-trailer')), '_blank', 'noopener'); });
  }

  // ---- Watchlist toggle (falls back to a normal form post) ----
  var wf = document.querySelector('form[data-watch]');
  if (wf && window.fetch) {
    var wb = wf.querySelector('button');
    wf.addEventListener('submit', function (e) {
      e.preventDefault();
      wb.disabled = true;
      fetch(wf.action, { method: 'POST', body: new FormData(wf), headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) throw new Error('bad'); return r.json(); })
        .then(function (d) {
          var label = d.saved ? 'Remove from watchlist' : 'Add to watchlist';
          wb.classList.toggle('is-saved', !!d.saved);
          wb.setAttribute('aria-label', label);
          wb.setAttribute('title', label);
          wb.setAttribute('aria-pressed', d.saved ? 'true' : 'false');
        })
        .catch(function () { wf.submit(); })
        .then(function () { wb.disabled = false; });
    });
  }

  // ---- Mobile synopsis expansion ----
  document.querySelectorAll('.detail-hero__overview').forEach(function (section) {
    var copy = section.querySelector('[data-overview-copy]');
    var toggle = section.querySelector('[data-overview-toggle]');
    if (!copy || !toggle) { return; }

    section.classList.add('is-collapsed');
    var collapsedHeight = copy.getBoundingClientRect().height;
    section.classList.remove('is-collapsed');
    if (copy.getBoundingClientRect().height <= collapsedHeight + 1) { return; }
    section.classList.add('is-collapsed');
    toggle.hidden = false;
    toggle.addEventListener('click', function () {
      var expanded = section.classList.toggle('is-expanded');
      section.classList.toggle('is-collapsed', !expanded);
      toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
      toggle.textContent = expanded ? 'Read Less' : 'Read More';
    });
  });

  // ---- Confirm destructive admin actions ----
  document.addEventListener('submit', function (e) {
    var m = e.target.getAttribute && e.target.getAttribute('data-confirm');
    if (m && !window.confirm(m)) { e.preventDefault(); }
  });

})();
