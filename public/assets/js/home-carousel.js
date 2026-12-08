(function () {
  'use strict';

  var carousel = document.querySelector('[data-hero-carousel]');
  if (!carousel) { return; }

  var slides = Array.prototype.slice.call(carousel.querySelectorAll('[data-hero-slide]'));
  var dots = Array.prototype.slice.call(carousel.querySelectorAll('[data-hero-goto]'));
  var ambient = carousel.querySelector('[data-hero-ambient]');
  if (slides.length < 2) { return; }

  var current = 0;
  var timer = null;
  var focused = false;
  var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var show = function (index) {
    current = (index + slides.length) % slides.length;
    var ambientSrc = slides[current].getAttribute('data-hero-ambient-src');
    if (ambient && ambientSrc && ambient.getAttribute('src') !== ambientSrc) {
      ambient.setAttribute('src', ambientSrc);
    }
    slides.forEach(function (slide, i) {
      var active = i === current;
      slide.classList.toggle('is-active', active);
      slide.setAttribute('aria-hidden', active ? 'false' : 'true');
      slide.inert = !active;
    });
    dots.forEach(function (dot, i) {
      var active = i === current;
      dot.classList.toggle('is-active', active);
      if (active) { dot.setAttribute('aria-current', 'true'); }
      else { dot.removeAttribute('aria-current'); }
    });
  };
  var stop = function () {
    if (timer !== null) { window.clearInterval(timer); timer = null; }
  };
  var start = function () {
    stop();
    if (reducedMotion || document.hidden || focused) { return; }
    timer = window.setInterval(function () { show(current + 1); }, 7000);
  };
  dots.forEach(function (dot) {
    dot.addEventListener('click', function () {
      show(parseInt(dot.getAttribute('data-hero-goto'), 10));
      start();
    });
  });

  carousel.addEventListener('focusin', function () { focused = true; stop(); });
  carousel.addEventListener('focusout', function (event) {
    if (!event.relatedTarget || !carousel.contains(event.relatedTarget)) { focused = false; start(); }
  });
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) { stop(); } else { start(); }
  });
  show(0);
  start();
})();
