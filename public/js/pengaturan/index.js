/**
 * Halaman Pengaturan Umum: pratinjau langsung, unggah logo (FormData), validasi 422 per field, lalu muat ulang.
 */
(function ($) {
  'use strict';

  $(function () {
    var App = window.App || {};
    var root = document.querySelector('[data-pengaturan-page]');
    if (!root) {
      return;
    }

    var form = root.querySelector('[data-pengaturan-form]');
    if (!form) {
      return;
    }

    var inputNama = form.elements.nama_aplikasi;
    var inputInstansi = form.elements.nama_instansi;
    var inputDeskripsi = form.elements.deskripsi_singkat;
    var inputLogo = form.querySelector('#logo');
    var hapusLogo = form.querySelector('[data-hapus-logo]');
    var previewNama = root.querySelectorAll('[data-preview-nama-teks]');
    var previewInstansi = root.querySelectorAll('[data-preview-instansi-teks]');
    var previewDeskripsi = root.querySelector('[data-preview-deskripsi-teks]');
    var previewLogo = root.querySelectorAll('[data-preview-logo]');
    var previewFallback = root.querySelectorAll('[data-preview-logo-fallback]');

    var logoAwal = previewLogo.length ? previewLogo[0].getAttribute('src') : '';
    var logoBaru = '';

    function setTeks(elemen, teks) {
      Array.prototype.forEach.call(elemen, function (el) {
        el.textContent = teks;
      });
    }

    function perbaruiLogo() {
      var sumber = '';
      if (logoBaru) {
        sumber = logoBaru;
      } else if (hapusLogo && hapusLogo.checked) {
        sumber = '';
      } else {
        sumber = logoAwal;
      }

      Array.prototype.forEach.call(previewLogo, function (img) {
        if (sumber) {
          img.src = sumber;
          img.hidden = false;
        } else {
          img.removeAttribute('src');
          img.hidden = true;
        }
      });
      Array.prototype.forEach.call(previewFallback, function (el) {
        el.hidden = Boolean(sumber);
      });
    }

    function perbaruiTeks() {
      setTeks(previewNama, (inputNama.value || '').trim() || 'Nama Aplikasi');
      setTeks(previewInstansi, (inputInstansi.value || '').trim() || 'Nama Instansi');
      if (previewDeskripsi) {
        previewDeskripsi.textContent = (inputDeskripsi.value || '').trim() || 'Deskripsi singkat aplikasi akan tampil di sini.';
      }
    }

    $(form).on('input change', 'input, textarea', function () {
      if (this === inputLogo) {
        return;
      }
      perbaruiTeks();
      perbaruiLogo();
    });

    if (inputLogo) {
      inputLogo.addEventListener('change', function () {
        var file = inputLogo.files && inputLogo.files[0];
        logoBaru = '';
        if (file && /^image\//.test(file.type)) {
          var pembaca = new FileReader();
          pembaca.onload = function () {
            logoBaru = typeof pembaca.result === 'string' ? pembaca.result : '';
            perbaruiLogo();
          };
          pembaca.readAsDataURL(file);
        } else {
          perbaruiLogo();
        }
      });
    }

    if (hapusLogo) {
      hapusLogo.addEventListener('change', perbaruiLogo);
    }

    form.addEventListener('reset', function () {
      window.setTimeout(function () {
        logoBaru = '';
        perbaruiTeks();
        perbaruiLogo();
      }, 0);
    });

    $(form).on('submit', function (event) {
      event.preventDefault();

      var tombol = form.querySelector('[type="submit"]');
      var label = tombol && tombol.querySelector('[data-button-label]');
      var labelAwal = label ? label.textContent : '';
      var data = new FormData(form);
      data.append('_method', 'PUT');

      if (App.form) {
        App.form.clearErrors(form);
      }
      if (tombol) {
        tombol.disabled = true;
        tombol.setAttribute('aria-busy', 'true');
      }
      if (label) {
        label.textContent = tombol.dataset.loadingText || 'Menyimpan…';
      }

      $.ajax({
        url: root.dataset.urlUpdate,
        method: 'POST',
        data: data,
        processData: false,
        contentType: false,
        dataType: 'json'
      })
        .done(function () {
          window.location.reload();
        })
        .fail(function (xhr) {
          if (xhr.status === 422 && App.form) {
            App.form.showErrors(form, (xhr.responseJSON && xhr.responseJSON.errors) || {});
          }
        })
        .always(function () {
          if (tombol) {
            tombol.disabled = false;
            tombol.removeAttribute('aria-busy');
          }
          if (label) {
            label.textContent = labelAwal;
          }
        });
    });

    perbaruiTeks();
    perbaruiLogo();
  });
})(window.jQuery);
