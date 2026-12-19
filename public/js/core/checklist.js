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
    var selected = box.querySelectorAll('input[type="checkbox"]:checked');
    var label = box.querySelector('[data-checklist-count]');
    if (!label) {
      return;
    }
    if (box.hasAttribute('data-checklist-single')) {
      var item = selected.length ? selected[0].closest('[data-checklist-item]') : null;
      label.textContent = item ? 'Dipilih: ' + item.textContent.trim() : 'Belum ada yang dipilih';
      return;
    }
    label.textContent = selected.length === 0 ? 'Belum ada yang dipilih' : selected.length + ' dipilih';
  }

  function singleBoxes(box) {
    var group = box.getAttribute('data-checklist-group');
    if (!group) {
      return [box];
    }
    return Array.prototype.slice.call(document.querySelectorAll('[data-checklist][data-checklist-single][data-checklist-group="' + CSS.escape(group) + '"]'));
  }

  /** Terapkan aturan checklist single: satu pilihan per kotak dan nilai tidak boleh sama antar kotak satu grup. */
  function syncSingle(box) {
    var boxes = singleBoxes(box);
    var terpilih = boxes.map(function (b) {
      return Array.prototype.map.call(b.querySelectorAll('input[type="checkbox"]:checked'), function (c) {
        return c.value;
      });
    });

    boxes.forEach(function (b, index) {
      var checks = Array.prototype.slice.call(b.querySelectorAll('input[type="checkbox"]'));
      checks.forEach(function (check) {
        var lainDiBox = checks.some(function (other) {
          return other !== check && other.checked;
        });
        var diBoxLain = boxes.some(function (otherBox, otherIndex) {
          return otherIndex !== index && terpilih[otherIndex].indexOf(check.value) !== -1;
        });
        // Pilihan yang sedang tercentang tetap aktif agar bisa dicabut lebih dulu.
        check.disabled = !check.checked && (lainDiBox || diBoxLain);
        var item = check.closest('[data-checklist-item]');
        if (item) {
          item.classList.toggle('cursor-pointer', !check.disabled);
          item.classList.toggle('cursor-not-allowed', check.disabled);
          item.classList.toggle('bg-surface-container-low', check.disabled);
          if (check.disabled) {
            item.setAttribute('aria-disabled', 'true');
          } else {
            item.removeAttribute('aria-disabled');
          }
        }
      });
    });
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
    if (!box || !event.target.matches('input[type="checkbox"]')) {
      return;
    }
    if (box.hasAttribute('data-checklist-single')) {
      if (event.target.checked) {
        box.querySelectorAll('input[type="checkbox"]:checked').forEach(function (other) {
          if (other !== event.target) {
            other.checked = false;
          }
        });
      }
      syncSingle(box);
    }
    refresh(box);
  });

  document.addEventListener('DOMContentLoaded', function () {
    var groupSelesai = {};
    document.querySelectorAll('[data-checklist]').forEach(function (box) {
      refresh(box);
      if (box.hasAttribute('data-checklist-single')) {
        var group = box.getAttribute('data-checklist-group');
        if (!group) {
          syncSingle(box);
        } else if (!groupSelesai[group]) {
          groupSelesai[group] = true;
          syncSingle(box);
        }
      }
    });
  });
})();
