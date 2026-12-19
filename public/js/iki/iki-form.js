/**
 * Halaman Form Tambah/Ubah IKI:
 * - 2 tab tegas saat Tambah: "Klaster IKI Baru" (IKI-N) vs "Sub IKI (A / B / C)" (wajib pilih klaster induk -> IKI-2C)
 * - Pilihan Klaster Induk otomatis tersaring sesuai kategori (Dosen/Tendik)
 * - Format angka, penjaga perubahan belum disimpan, dan submit AJAX.
 */
(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var form = document.querySelector('[data-form-iki]');
    if (!form) {
      return;
    }

    var previewKode = form.querySelector('[data-kode-preview]');
    var selectAktor = form.querySelector('#aktor');
    var selectInduk = form.querySelector('#parent_iki_id');
    var wrapInduk = form.querySelector('[data-wrap-induk]');
    var tabJenisWrap = form.querySelector('[data-tab-jenis-wrap]');
    var bagianIku = form.querySelector('[data-bagian-iku]');
    var infoSub = form.querySelector('[data-info-sub]');
    var jenisAktif = 'klaster';
    var berubah = false;
    var mengirim = false;

    var semuaOpsiInduk = selectInduk
      ? Array.prototype.slice.call(selectInduk.options).slice(1).map(function (o) {
        return {
          value: o.value,
          text: o.textContent.trim(),
          aktor: o.dataset.aktor || '',
          nextKode: o.dataset.nextKode || '',
          plafon: o.dataset.plafon || '0',
          sisa: o.dataset.sisa || '0'
        };
      })
      : [];

    function saringOpsiInduk() {
      if (!selectInduk || !selectAktor) {
        return;
      }
      var aktor = selectAktor.value;

      selectInduk.innerHTML = '';
      var placeholder = document.createElement('option');
      placeholder.value = '';
      placeholder.textContent = 'Pilih klaster…';
      selectInduk.appendChild(placeholder);

      semuaOpsiInduk.forEach(function (item) {
        if (item.aktor !== aktor) {
          return;
        }
        var opt = document.createElement('option');
        opt.value = item.value;
        opt.textContent = item.text;
        opt.dataset.nextKode = item.nextKode;
        opt.dataset.plafon = item.plafon;
        opt.dataset.sisa = item.sisa;
        selectInduk.appendChild(opt);
      });

      selectInduk.value = '';
      $(selectInduk).trigger('change.select2');

      // Tendik tidak memakai Sub IKI: sembunyikan tab Sub IKI dan pastikan kembali ke mode klaster.
      var bolehSub = aktor === 'dosen';
      if (tabJenisWrap) {
        tabJenisWrap.hidden = !bolehSub;
      }
      if (!bolehSub && jenisAktif !== 'klaster') {
        jenisAktif = 'klaster';
        form.querySelectorAll('[data-tab-jenis]').forEach(function (btn) {
          var aktif = btn.dataset.tabJenis === 'klaster';
          btn.setAttribute('aria-selected', aktif ? 'true' : 'false');
          btn.classList.toggle('bg-primary', aktif);
          btn.classList.toggle('text-on-primary', aktif);
          btn.classList.toggle('text-on-surface', !aktif);
          btn.classList.toggle('hover:bg-surface-container', !aktif);
        });
      }

      perbaruiTampilan();
    }

    function perbaruiTampilan() {
      if (form.dataset.mode === 'edit') {
        return;
      }

      var adalahSub = jenisAktif === 'sub';
      var aktor = selectAktor ? selectAktor.value : 'dosen';
      var kodeKlasterBaru = aktor === 'tendik' ? (form.dataset.kodeTendik || 'IKI-1') : (form.dataset.kodeDosen || 'IKI-1');

      if (wrapInduk) {
        wrapInduk.hidden = !adalahSub;
      }
      if (selectInduk) {
        selectInduk.disabled = !adalahSub;
        selectInduk.required = adalahSub;
      }
      if (bagianIku) {
        bagianIku.hidden = adalahSub;
      }

      var terpilih = adalahSub && selectInduk ? selectInduk.options[selectInduk.selectedIndex] : null;
      var indukDipilih = Boolean(terpilih && terpilih.value);

      if (previewKode) {
        previewKode.value = adalahSub
          ? (indukDipilih ? (terpilih.dataset.nextKode || '') : 'Pilih klaster induk dulu')
          : kodeKlasterBaru;
      }

      if (infoSub) {
        if (adalahSub && indukDipilih) {
          infoSub.textContent = 'Akan disimpan sebagai Sub IKI ' + (terpilih.dataset.nextKode || '') +
            ' di bawah ' + terpilih.textContent + '. Sisa kuota bobot klaster: ' +
            App.format.angka(terpilih.dataset.sisa, 2) + '% dari plafon ' +
            App.format.angka(terpilih.dataset.plafon, 0) + '%.';
          infoSub.hidden = false;
        } else {
          infoSub.hidden = true;
        }
      }
    }

    if (form.dataset.mode !== 'edit') {
      saringOpsiInduk();

      $(form).on('click', '[data-tab-jenis]', function () {
        var target = this.dataset.tabJenis;
        if (target === jenisAktif) {
          return;
        }
        jenisAktif = target;
        form.querySelectorAll('[data-tab-jenis]').forEach(function (btn) {
          var aktif = btn.dataset.tabJenis === jenisAktif;
          btn.setAttribute('aria-selected', aktif ? 'true' : 'false');
          btn.classList.toggle('bg-primary', aktif);
          btn.classList.toggle('text-on-primary', aktif);
          btn.classList.toggle('text-on-surface', !aktif);
          btn.classList.toggle('hover:bg-surface-container', !aktif);
        });
        perbaruiTampilan();
      });

      if (selectAktor) {
        $(selectAktor).on('change', saringOpsiInduk);
      }
      if (selectInduk) {
        $(selectInduk).on('change', perbaruiTampilan);
      }
    }

    form.querySelectorAll('[data-numeric]').forEach(function (el) {
      if (el.dataset.raw) {
        el.value = App.format.fromRaw(el.dataset.raw);
      }
    });

    $(form).on('blur', '[data-numeric]', function () {
      var baku = App.format.parseInput(this.value);
      if (baku !== '' && !isNaN(Number(baku))) {
        this.value = App.format.fromRaw(baku);
      }
    });

    // Auto-fill Skor (%) dari Nilai maks per tingkat; tetap bisa diubah manual.
    function skorBerbedaDariMax(skorVal, maxVal) {
      var skorBaku = App.format.parseInput(skorVal);
      if (skorBaku === '') {
        return false;
      }
      var maxBaku = App.format.parseInput(maxVal);
      if (maxBaku === '') {
        return true;
      }
      if (!isNaN(Number(skorBaku)) && !isNaN(Number(maxBaku))) {
        return Number(skorBaku) !== Number(maxBaku);
      }
      return skorBaku !== maxBaku;
    }

    [1, 2, 3].forEach(function (n) {
      var maxEl = form.querySelector('[name="nilai_pengukuran_' + n + '_max"]');
      var skorEl = form.querySelector('[name="skor_pengukuran_' + n + '"]');
      if (!maxEl || !skorEl) {
        return;
      }

      if (form.dataset.mode === 'edit' && skorBerbedaDariMax(skorEl.value, maxEl.value)) {
        skorEl.dataset.manual = '1';
      }

      $(maxEl).on('input', function () {
        if (skorEl.dataset.manual !== '1') {
          skorEl.value = maxEl.value;
        }
      });

      $(maxEl).on('blur', function () {
        if (skorEl.dataset.manual !== '1') {
          var baku = App.format.parseInput(maxEl.value);
          skorEl.value = (baku !== '' && !isNaN(Number(baku)))
            ? App.format.fromRaw(baku)
            : maxEl.value;
        }
      });

      $(skorEl).on('input', function () {
        if (this.value.trim() !== '') {
          this.dataset.manual = '1';
        } else {
          delete this.dataset.manual;
        }
      });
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
      if (form.dataset.mode !== 'edit' && jenisAktif === 'sub' && selectInduk && !selectInduk.value) {
        App.form.showErrors(form, { parent_iki_id: ['Pilih klaster induk terlebih dahulu untuk menambahkan Sub IKI.'] });
        return;
      }
      App.form.submit(form, { url: form.dataset.url, method: form.dataset.method }).then(function (response) {
        mengirim = true;
        window.location.href = response.data.redirect;
      });
    });
  });
})(window.jQuery);
