/**
 * App.modal — modal bersama untuk <x-modal> (resources/views/components/modal.blade.php). DESIGN.md §3.
 * - fokus terkunci di dalam modal, Esc menutup, fokus kembali ke tombol pemicu
 * - menutup (Esc, latar, [data-modal-close]) meminta konfirmasi bila form sudah diubah
 */
(function () {
  'use strict';

  var App = (window.App = window.App || {});
  var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
  var state = new WeakMap();
  var stack = [];

  function focusables(modal) {
    return Array.prototype.filter.call(modal.querySelectorAll(FOCUSABLE), function (el) {
      return el.offsetParent !== null && el.tabIndex >= 0 && !el.classList.contains('select2-hidden-accessible');
    });
  }

  function top() {
    return stack[stack.length - 1];
  }

  /** Tandai form di modal belum diubah (dipanggil saat buka & setelah reset). */
  function markClean(modal) {
    var s = state.get(modal);
    if (s) {
      s.dirty = false;
    }
  }

  /** Buka modal. options: { title, trigger }. */
  function open(modal, options) {
    options = options || {};
    if (options.title) {
      modal.querySelector('[data-modal-title]').textContent = options.title;
    }

    state.set(modal, { dirty: false, trigger: options.trigger || document.activeElement });
    stack.push(modal);
    modal.hidden = false;
    modal.scrollLeft = 0;
    modal.scrollTop = 0;
    document.body.classList.add('ds-modal-open');

    // Nilai yang diubah terprogram sebelum modal dibuka (mis. pilihan otomatis) ikut tampil.
    if (window.App && App.select) {
      App.select.sync(modal);
    }

    var target = modal.querySelector('[autofocus]') || focusables(modal).filter(function (el) {
      return !el.matches('[data-modal-close]');
    })[0];
    // Jangan biarkan fokus menggeser overlay saat panel masih beranimasi dari luar layar.
    (target || modal.querySelector('[role="dialog"]')).focus({ preventScroll: true });
  }

  /** Tutup modal. options.force = true melewati konfirmasi. Promise<boolean>: true bila tertutup. */
  function close(modal, options) {
    var s = state.get(modal);
    var force = options && options.force;
    var ask = !force && s && s.dirty ? App.notify.confirmDiscard() : Promise.resolve(true);

    return ask.then(function (ok) {
      if (!ok) {
        return false;
      }
      if (window.App && App.select) {
        App.select.close(modal);
      }
      modal.hidden = true;
      stack = stack.filter(function (m) {
        return m !== modal;
      });
      if (stack.length === 0) {
        document.body.classList.remove('ds-modal-open');
      }
      if (s && s.trigger && s.trigger.focus) {
        s.trigger.focus();
      }
      return true;
    });
  }

  function markDirty(event) {
    var target = event.target;
    var modal = target && target.closest ? target.closest('[data-modal]') : null;
    var s = modal && state.get(modal);
    if (s) {
      s.dirty = true;
    }
  }

  document.addEventListener('input', markDirty);
  // Select2 memicu input/change lewat jQuery; listener DOM biasa tidak menerimanya.
  if (window.jQuery) {
    window.jQuery(document).on('input change', markDirty);
  }

  document.addEventListener('click', function (event) {
    var closer = event.target.closest('[data-modal-close]');
    if (closer) {
      close(closer.closest('[data-modal]'));
      return;
    }
    // Klik di latar (di luar dialog) menutup modal paling atas.
    var modal = top();
    if (modal && event.target === modal) {
      close(modal);
    }
  });

  document.addEventListener('keydown', function (event) {
    var modal = top();
    // Biarkan SweetAlert (konfirmasi) dan Select2 (dropdown terbuka) menangani tombolnya sendiri.
    if (!modal || document.querySelector('.swal2-container') || event.defaultPrevented) {
      return;
    }

    if (event.key === 'Escape') {
      event.preventDefault();
      close(modal);
      return;
    }

    if (event.key === 'Tab') {
      var items = focusables(modal);
      if (!items.length) {
        return;
      }
      var first = items[0];
      var last = items[items.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }
  });

  App.modal = { open: open, close: close, markClean: markClean };
})();
