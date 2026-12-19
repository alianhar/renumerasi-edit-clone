/**
 * Daftar centang berkotak cari untuk <x-form.checklist> (resources/views/components/form/checklist.blade.php).
 * Menyaring baris saat mengetik dan menampilkan jumlah yang dipilih. Tidak mengubah nilai yang dikirim:
 * data tetap diambil App.form dari checkbox bernama "nama[]".
 */
(function () {
  'use strict';

  var DEBOUNCE_MS = 100;
  var textCache = new WeakMap();
  var filterTimers = new WeakMap();

  function searchText(item) {
    var cached = textCache.get(item);
    if (cached === undefined) {
      cached = item.textContent.toLowerCase();
      textCache.set(item, cached);
    }
    return cached;
  }

  function refresh(box) {
    var count = box.querySelectorAll('input[type="checkbox"]:checked').length;
    var label = box.querySelector('[data-checklist-count]');
    if (label) {
      label.textContent = count === 0 ? 'Belum ada yang dipilih' : count + ' dipilih';
    }
  }

  function filter(box, query) {
    var q = query.trim().toLowerCase();
    var shown = 0;
    box.querySelectorAll('[data-checklist-item]').forEach(function (item) {
      var match = q === '' || searchText(item).indexOf(q) !== -1;
      item.hidden = !match;
      if (match) {
        shown++;
      }
    });
    var empty = box.querySelector('[data-checklist-empty]');
    if (empty) {
      empty.hidden = shown !== 0;
    }
  }

  document.addEventListener('input', function (event) {
    var box = event.target.closest('[data-checklist]');
    if (!box || !event.target.matches('[data-checklist-filter]')) {
      return;
    }
    var input = event.target;
    var prev = filterTimers.get(box);
    if (prev) {
      window.clearTimeout(prev);
    }
    filterTimers.set(box, window.setTimeout(function () {
      filterTimers.delete(box);
      filter(box, input.value);
    }, DEBOUNCE_MS));
  });

  document.addEventListener('change', function (event) {
    var box = event.target.closest('[data-checklist]');
    if (box && event.target.matches('input[type="checkbox"]')) {
      refresh(box);
    }
  });

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-checklist]').forEach(refresh);
  });
})();
