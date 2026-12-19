/**
 * App.form — form AJAX bersama (DESIGN.md §3.3): isi/kosongkan form, error 422 per field,
 * kunci tombol saat menyimpan, tangani 409 (data sudah diubah pengguna lain).
 */
(function () {
  'use strict';

  var App = (window.App = window.App || {});

  function fields(form) {
    return Array.prototype.filter.call(form.elements, function (el) {
      return el.name;
    });
  }

  function byName(form, attr, name) {
    return form.querySelector('[' + attr + '="' + CSS.escape(name) + '"]');
  }

  function syncSelects(form) {
    if (App.select) {
      App.select.sync(form);
    }
  }

  function focusField(el) {
    if (App.select && App.select.focus) {
      App.select.focus(el);
    } else if (el && el.focus) {
      el.focus();
    }
  }

  function clearErrors(form) {
    form.querySelectorAll('[aria-invalid="true"]').forEach(function (el) {
      el.removeAttribute('aria-invalid');
    });
    form.querySelectorAll('[data-error-for]').forEach(function (el) {
      el.textContent = '';
      el.hidden = true;
    });
    var general = form.querySelector('[data-form-error]');
    if (general) {
      general.textContent = '';
      general.classList.add('hidden');
    }
    syncSelects(form);
  }

  /** Kosongkan form untuk mode tambah. */
  function reset(form) {
    form.reset();
    fields(form).forEach(function (el) {
      if (el.type === 'hidden') {
        el.value = '';
      }
    });
    clearErrors(form);
    var modal = form.closest('[data-modal]');
    if (modal) {
      App.modal.markClean(modal);
    }
  }

  /** Isi form dari objek data baris (kunci = atribut name). */
  function fill(form, data) {
    fields(form).forEach(function (el) {
      if (!(el.name in data)) {
        return;
      }
      var value = data[el.name];
      if (el.type === 'checkbox') {
        el.checked = Boolean(value);
      } else if (el.type === 'radio') {
        el.checked = String(el.value) === String(value);
      } else if (el.hasAttribute('data-numeric')) {
        el.value = App.format.fromRaw(value);
      } else {
        el.value = value === null || value === undefined ? '' : value;
      }
    });
    syncSelects(form);
  }

  function fieldFor(form, base) {
    return form.querySelector('[name="' + CSS.escape(base) + '"]') || form.querySelector('[name="' + CSS.escape(base + '[]') + '"]');
  }

  function showErrors(form, errors) {
    errors = errors || {};
    var first = null;
    var shown = {};

    Object.keys(errors).forEach(function (name) {
      var base = name.split('.')[0];
      var input = fieldFor(form, base);
      var slot = byName(form, 'data-error-for', base);
      if (shown[base]) {
        return;
      }
      shown[base] = true;

      if (input) {
        input.setAttribute('aria-invalid', 'true');
        first = first || input;
      }
      if (slot) {
        slot.textContent = errors[name][0];
        slot.hidden = false;
      }
    });

    // Error yang tidak punya field di form ditampilkan di atas form.
    var tanpaField = Object.keys(errors).filter(function (name) {
      return !fieldFor(form, name.split('.')[0]);
    });
    var general = form.querySelector('[data-form-error]');
    if (general && tanpaField.length) {
      general.textContent = errors[tanpaField[0]][0];
      general.classList.remove('hidden');
    }

    syncSelects(form);
    if (first) {
      focusField(first);
    }
  }

  /** Nama tanpa "[]" di belakang; null bila bukan field larik. */
  function arrayName(name) {
    return name.slice(-2) === '[]' ? name.slice(0, -2) : null;
  }

  function values(form) {
    var data = {};
    fields(form).forEach(function (el) {
      if (el.disabled) {
        return; // seperti form biasa: kolom nonaktif tidak ikut dikirim
      }
      var list = arrayName(el.name);

      if (list) {
        // name="x[]": kumpulkan ke larik (checkbox yang dicentang, atau isian teks yang tidak kosong).
        data[list] = data[list] || [];
        if (el.type === 'checkbox' || el.type === 'radio') {
          if (el.checked) {
            data[list].push(el.value);
          }
        } else if (el.value.trim() !== '') {
          data[list].push(el.value.trim());
        }
      } else if (el.type === 'checkbox') {
        data[el.name] = el.checked;
      } else if (el.type === 'radio') {
        if (el.checked) {
          data[el.name] = el.value;
        }
      } else if (el.hasAttribute('data-numeric')) {
        data[el.name] = App.format.parseInput(el.value);
      } else {
        data[el.name] = el.value;
      }
    });
    return data;
  }

  /**
   * Kirim form sebagai JSON. Promise: resolve dengan respons sukses; reject dengan xhr bila gagal
   * (422 dan 409 sudah ditampilkan di sini, galat lain oleh handler global App.ajax).
   * options: { url, method }.
   */
  function submit(form, options) {
    var button = form.querySelector('[type="submit"]');
    var label = button && button.querySelector('[data-button-label]');
    var originalLabel = label ? label.textContent : '';

    clearErrors(form);
    if (button) {
      button.disabled = true;
      button.setAttribute('aria-busy', 'true');
      if (label) {
        label.textContent = button.dataset.loadingText || 'Menyimpan…';
      }
    }

    return new Promise(function (resolve, reject) {
      App.ajax.send(options.url, options.method || 'POST', values(form))
        .done(resolve)
        .fail(function (xhr) {
          if (xhr.status === 422) {
            showErrors(form, xhr.responseJSON && xhr.responseJSON.errors);
          } else if (xhr.status === 409) {
            App.notify.error('Data sudah berubah', App.ajax.messageFrom(xhr));
          } else if (xhr.status === 404) {
            App.notify.error('Data tidak ditemukan', App.ajax.messageFrom(xhr));
          }
          reject(xhr);
        })
        .always(function () {
          if (button) {
            button.disabled = false;
            button.removeAttribute('aria-busy');
            if (label) {
              label.textContent = originalLabel;
            }
          }
        });
    });
  }

  App.form = { reset: reset, fill: fill, submit: submit, showErrors: showErrors, clearErrors: clearErrors };
})();
