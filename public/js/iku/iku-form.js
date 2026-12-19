/**
 * Halaman form IKU (tambah & ubah): memformat angka, mengirim form lewat AJAX, dan menjaga agar
 * isian yang belum disimpan tidak hilang tanpa sengaja. Pilihan PIC/sumber/verifikator ditangani
 * public/js/core/checklist.js; daftar dokumen bukti oleh public/js/core/repeater.js.
 */
(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var form = document.querySelector('[data-form-iku]');
    if (!form) {
      return;
    }

    var berubah = false;
    var mengirim = false;

    // Tampilkan nama kelompok indikator secara otomatis berdasarkan sasaran yang dipilih.
    var selectSasaran = form.querySelector('#sasaran_indikator_id');
    var previewKelompok = form.querySelector('[data-kelompok-preview]');
    var previewKelompokNama = form.querySelector('[data-kelompok-preview-nama]');
    if (selectSasaran && previewKelompok && previewKelompokNama) {
      var perbaruiKelompok = function () {
        var terpilih = selectSasaran.options[selectSasaran.selectedIndex];
        var namaKelompok = terpilih ? (terpilih.dataset.kelompokNama || '') : '';
        previewKelompokNama.textContent = namaKelompok;
        previewKelompok.hidden = !namaKelompok;
      };

      perbaruiKelompok();
      $(selectSasaran).on('change', perbaruiKelompok);
    }

    // Nilai mentah dari server ("200269125000.0000") -> tampilan berformat ("200.269.125.000").
    form.querySelectorAll('[data-numeric]').forEach(function (el) {
      if (el.dataset.raw) {
        el.value = App.format.fromRaw(el.dataset.raw);
      }
    });

    // Rapikan angka saat kolom ditinggalkan, supaya pengguna melihat bagaimana isiannya dibaca.
    $(form).on('blur', '[data-numeric]', function () {
      var baku = App.format.parseInput(this.value);
      if (baku !== '' && !isNaN(Number(baku))) {
        this.value = App.format.fromRaw(baku);
      }
    });

    $(form).on('input change', function () {
      berubah = true;
    });

    window.addEventListener('beforeunload', function (event) {
      if (berubah && !mengirim) {
        event.preventDefault();
        event.returnValue = '';
      }
    });

    $(form).on('submit', function (event) {
      event.preventDefault();

      App.form.submit(form, { url: form.dataset.url, method: form.dataset.method }).then(function (response) {
        mengirim = true;
        window.location.href = response.data.redirect;
      });
      // 422 ditampilkan per field oleh App.form; 409/422 tahun terkunci ditampilkan sebagai peringatan.
    });
  });
})(window.jQuery);
