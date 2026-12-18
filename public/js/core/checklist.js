/**
 * Daftar centang berkotak cari untuk <x-form.checklist> (resources/views/components/form/checklist.blade.php).
 * Menyaring baris saat mengetik dan menampilkan jumlah yang dipilih. Tidak mengubah nilai yang dikirim:
 * data tetap diambil App.form dari checkbox bernama "nama[]".
 */
(function () {
  'use strict';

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
      var match = q === '' || item.textContent.toLowerCase().indexOf(q) !== -1;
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
    if (box && event.target.matches('[data-checklist-filter]')) {
      filter(box, event.target.value);
    }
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
