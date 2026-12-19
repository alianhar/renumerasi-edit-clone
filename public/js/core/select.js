/**
 * App.select — semua <select> tunggal otomatis memakai Select2 (CDN) agar bisa dicari langsung.
 * Tampilan seragam dengan .ds-input lewat public/css/core/select.css (DESIGN.md §2).
 *
 * Modul lain bisa memanggil:
 *  - App.select.init(scope)  untuk <select> yang baru dibuat belakangan;
 *  - App.select.sync(scope)  setelah mengubah nilai <select> secara terprogram;
 *  - App.select.focus(el)    untuk memindahkan fokus ke kotak pilihan Select2;
 *  - App.select.close(scope) sebelum modal ditutup.
 *
 * Placeholder (opsi pertama bernilai kosong) hanya disembunyikan dari daftar bila teksnya
 * "Pilih …" atau select bertanda required. Opsi "Semua …" pada filter tetap bisa dipilih ulang.
 */
(function ($) {
  'use strict';

  var App = (window.App = window.App || {});

  var BAHASA = {
    errorLoading: function () {
      return 'Data gagal dimuat.';
    },
    inputTooLong: function (args) {
      return 'Hapus ' + (args.input.length - args.maximum) + ' karakter.';
    },
    inputTooShort: function (args) {
      return 'Ketik ' + (args.minimum - args.input.length) + ' karakter lagi.';
    },
    loadingMore: function () {
      return 'Memuat lebih banyak…';
    },
    maximumSelected: function (args) {
      return 'Maksimal ' + args.maximum + ' pilihan.';
    },
    noResults: function () {
      return 'Tidak ada hasil yang cocok.';
    },
    searching: function () {
      return 'Mencari…';
    },
    removeAllItems: function () {
      return 'Hapus semua pilihan';
    },
    removeItem: function () {
      return 'Hapus pilihan';
    },
    search: function () {
      return 'Cari';
    }
  };

  function rootOf(scope) {
    return scope || document;
  }

  function labelOf(select) {
    if (!select.id) {
      return null;
    }
    return document.querySelector('label[for="' + CSS.escape(select.id) + '"]');
  }

  function labelText(label) {
    if (!label) {
      return '';
    }
    var copy = label.cloneNode(true);
    copy.querySelectorAll('.sr-only, [aria-hidden="true"]').forEach(function (el) {
      el.remove();
    });
    return copy.textContent.replace(/\s+/g, ' ').trim();
  }

  function selectionOf(select) {
    var container = select.nextElementSibling;
    if (!container || !container.classList.contains('select2-container')) {
      return null;
    }
    return container.querySelector('.select2-selection');
  }

  function applyState(select) {
    var $select = $(select);
    if (!$select.data('select2')) {
      return;
    }
    $select.trigger('change.select2');

    var selection = selectionOf(select);
    if (!selection) {
      return;
    }

    if (select.getAttribute('aria-invalid') === 'true') {
      selection.setAttribute('aria-invalid', 'true');
    } else {
      selection.removeAttribute('aria-invalid');
    }
    if (select.required) {
      selection.setAttribute('aria-required', 'true');
    }
    var described = select.getAttribute('aria-describedby');
    if (described) {
      selection.setAttribute('aria-describedby', described);
    }
  }

  function sync(scope) {
    var root = rootOf(scope);
    if (!root.querySelectorAll) {
      return;
    }
    Array.prototype.forEach.call(root.querySelectorAll('select.select2-hidden-accessible'), applyState);
  }

  function focus(el) {
    if (el && el.classList && el.classList.contains('select2-hidden-accessible')) {
      var selection = selectionOf(el);
      if (selection) {
        selection.focus();
        return;
      }
    }
    if (el && el.focus) {
      el.focus();
    }
  }

  function close(scope) {
    var root = rootOf(scope);
    if (!root.querySelectorAll) {
      return;
    }
    Array.prototype.forEach.call(root.querySelectorAll('select.select2-hidden-accessible'), function (select) {
      var instance = $(select).data('select2');
      if (instance && instance.isOpen()) {
        $(select).select2('close');
      }
    });
  }

  function enhance(select) {
    if (!select || select.tagName !== 'SELECT' || select.multiple) {
      return;
    }
    if (select.hasAttribute('data-no-select2') || select.closest('.dt-container')) {
      return;
    }
    if (select.classList.contains('select2-hidden-accessible') || $(select).data('select2')) {
      return;
    }
    if (!$.fn || !$.fn.select2) {
      return;
    }

    var label = labelOf(select);
    var name = labelText(label);
    var first = select.options.length ? select.options[0] : null;
    var firstText = first ? first.textContent.trim() : '';
    var placeholder = first && first.value === '' && (select.required || /^pilih\b/i.test(firstText))
      ? (select.dataset.placeholder || firstText)
      : null;

    var options = {
      width: '100%',
      language: BAHASA
    };
    if (placeholder) {
      options.placeholder = placeholder;
    }

    var modal = select.closest('[data-modal]');
    if (modal) {
      options.dropdownParent = $(modal);
    }

    $(select).select2(options);

    // Kelas lebar dari <select> (mis. min-w-64 pada filter) ikut ke kotak Select2.
    var $container = $(select).next('.select2-container');
    Array.prototype.forEach.call(select.classList, function (cls) {
      if (/^(min-w-|max-w-|w-)/.test(cls)) {
        $container.addClass(cls);
      }
    });

    var selection = selectionOf(select);
    if (selection && label) {
      label.id = label.id || select.id + '-label';
      var labelled = selection.getAttribute('aria-labelledby');
      selection.setAttribute('aria-labelledby', label.id + (labelled ? ' ' + labelled : ''));
    }
    applyState(select);

    var searchLabel = name ? 'Cari ' + name : 'Cari pilihan';
    var setSearch = function () {
      var instance = $(select).data('select2');
      if (!instance || !instance.$dropdown) {
        return;
      }
      instance.$dropdown.find('.select2-search__field').attr({
        placeholder: 'Cari…',
        'aria-label': searchLabel
      });
    };
    setSearch();
    $(select).on('select2:open', setSearch);
  }

  function init(scope) {
    var root = rootOf(scope);
    if (root.tagName === 'SELECT') {
      enhance(root);
      return;
    }
    if (!root.querySelectorAll) {
      return;
    }
    Array.prototype.forEach.call(root.querySelectorAll('select'), enhance);
  }

  $(function () {
    if (!$.fn || !$.fn.select2) {
      return;
    }
    init(document);

    // Klik label asli mengarah ke <select> tersembunyi; fokuskan kotak pilihan Select2.
    document.addEventListener('click', function (event) {
      var label = event.target.closest ? event.target.closest('label[for]') : null;
      if (!label) {
        return;
      }
      var target = label.control || document.getElementById(label.htmlFor);
      if (!target || target.tagName !== 'SELECT' || !target.classList.contains('select2-hidden-accessible')) {
        return;
      }
      var selection = selectionOf(target);
      if (selection) {
        event.preventDefault();
        selection.focus();
      }
    });
  });

  App.select = { init: init, sync: sync, focus: focus, close: close };
})(window.jQuery);
