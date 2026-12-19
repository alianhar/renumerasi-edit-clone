/**
 * App.formula — render rumus matematika <span class="math-tex">\(...\)</span>
 * (format simpan CKEditor math plugin) memakai KaTeX yang dimuat halaman.
 */
(function () {
  'use strict';

  var App = (window.App = window.App || {});

  function render(root) {
    if (!root || !window.katex) {
      return;
    }

    Array.prototype.forEach.call(root.querySelectorAll('.math-tex'), function (span) {
      if (span.getAttribute('data-math-rendered') === '1') {
        return;
      }
      var teks = (span.textContent || '').trim();
      var display = false;
      if (teks.indexOf('\\[') === 0 && teks.slice(-2) === '\\]') {
        display = true;
        teks = teks.slice(2, -2);
      } else if (teks.indexOf('\\(') === 0 && teks.slice(-2) === '\\)') {
        teks = teks.slice(2, -2);
      } else if (teks.indexOf('$$') === 0 && teks.slice(-2) === '$$') {
        display = true;
        teks = teks.slice(2, -2);
      } else if (teks.indexOf('$') === 0 && teks.slice(-1) === '$') {
        teks = teks.slice(1, -1);
      }

      try {
        window.katex.render(teks, span, { displayMode: display, throwOnError: false });
        span.setAttribute('data-math-rendered', '1');
      } catch (e) {
        // Biarkan teks rumus asli tetap tampil bila gagal dirender.
      }
    });
  }

  App.formula = { render: render };
})();
