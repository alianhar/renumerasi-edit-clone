/**
 * Halaman Daftar IKU: tabel (DataTables), filter, modal detail, hapus, dan salin dari tahun lain.
 * Tambah/ubah memakai halaman form terpisah (public/js/iku/iku-form.js).
 */
(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-iku-page]');
    if (!root) {
      return;
    }

    var esc = App.table.esc;
    var urls = root.dataset;
    var terkunci = urls.terkunci === '1';
    var fill = function (template, id) {
      return template.replace('__ID__', encodeURIComponent(id));
    };

    function badgeStatus(status) {
      return status === 'aktif'
        ? '<span class="ds-badge ds-badge-success">Aktif</span>'
        : '<span class="ds-badge ds-badge-neutral">Nonaktif</span>';
    }

    // Kolom angka: tampil berformat, urut/cari memakai nilai asli.
    function angkaKolom(formatter) {
      return function (data, type, row) {
        if (type === 'display') {
          return esc(formatter(data, row));
        }
        return data === null || data === undefined ? -1 : Number(data);
      };
    }

    var list = App.table.create('#tabel-iku', {
      url: urls.urlData,
      columns: [
        { data: 'kode_iku', responsivePriority: 1, className: 'font-mono whitespace-nowrap', render: App.table.text },
        { data: 'indikator', responsivePriority: 2, className: 'min-w-[18rem]', render: App.table.text },
        { data: 'kelompok', responsivePriority: 9, render: App.table.text },
        { data: 'satuan', responsivePriority: 8, render: App.table.text },
        { data: 'target', responsivePriority: 5, className: 'ds-num whitespace-nowrap', render: angkaKolom(function (v, row) { return App.format.nilai(v, row.satuan); }) },
        { data: 'realisasi', responsivePriority: 7, className: 'ds-num whitespace-nowrap', render: angkaKolom(function (v, row) { return App.format.nilai(v, row.satuan); }) },
        { data: 'capaian', responsivePriority: 4, className: 'ds-num whitespace-nowrap', render: angkaKolom(function (v) { return App.format.persen(v); }) },
        {
          data: 'status',
          responsivePriority: 6,
          render: function (status, type) {
            return type === 'display' ? badgeStatus(status) : status;
          }
        },
        {
          data: 'id',
          responsivePriority: 3,
          orderable: false,
          searchable: false,
          render: function (id) {
            return terkunci
              ? App.table.actions(id, ['view'])
              : App.table.actions(id, ['view', 'edit', 'delete'], { edit: fill(urls.urlEdit, id) });
          }
        }
      ]
    });

    // Filter kolom (di sisi klien): 2 = Kelompok, 7 = Status.
    function filterKolom(selectId, kolom) {
      $('#' + selectId).on('change', function () {
        var nilai = this.value;
        var pola = nilai === '' ? '' : '^' + nilai.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '$';
        list.table.column(kolom).search(pola, true, false).draw();
      });
    }
    filterKolom('filter-kelompok', 2);
    filterKolom('filter-status', 7);

    // ---------- Detail ----------
    var modalDetail = document.getElementById('modal-detail');
    var bodyDetail = modalDetail.querySelector('[data-detail-body]');
    var linkUbah = modalDetail.querySelector('[data-detail-edit]');

    function daftar(items) {
      if (!items || !items.length) {
        return '<p class="font-body text-body-md text-on-surface-variant">Belum diisi.</p>';
      }
      return '<ul class="list-disc pl-5 flex flex-col gap-1 font-body text-body-md text-on-surface">' +
        items.map(function (i) { return '<li>' + esc(i) + '</li>'; }).join('') + '</ul>';
    }

    function blokTeks(teks) {
      return teks
        ? '<p class="font-body text-body-md text-on-surface whitespace-pre-line">' + esc(teks) + '</p>'
        : '<p class="font-body text-body-md text-on-surface-variant">Belum diisi.</p>';
    }

    function bagian(judul, isi) {
      return '<section class="flex flex-col gap-2"><h3 class="font-title text-title-lg text-on-surface">' + esc(judul) + '</h3>' + isi + '</section>';
    }

    function fakta(label, nilai, tebal) {
      return '<div class="p-4 rounded-lg bg-surface-container-low border border-outline-variant flex flex-col gap-1">' +
        '<span class="font-label text-label-md text-on-surface-variant">' + esc(label) + '</span>' +
        '<span class="' + (tebal ? 'font-headline text-headline-md text-primary tabular-nums' : 'font-body text-body-md text-on-surface') + '">' + esc(nilai) + '</span></div>';
    }

    function renderDetail(d) {
      var html = '';
      html += '<div class="flex flex-col gap-3">' +
        '<div class="flex flex-wrap items-center gap-2"><span class="font-mono text-mono-md text-primary">' + esc(d.kode_iku) + '</span>' +
        badgeStatus(d.status) + '<span class="ds-badge ds-badge-primary">Tahun ' + esc(d.tahun) + '</span>' +
        (d.tahun_terkunci ? '<span class="ds-badge ds-badge-warning">Tahun terkunci</span>' : '') + '</div>' +
        '<h3 class="font-headline text-headline-md text-on-surface">' + esc(d.indikator) + '</h3></div>';

      html += '<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">' +
        fakta('Target', App.format.nilai(d.target, d.satuan), true) +
        fakta('Realisasi', App.format.nilai(d.realisasi, d.satuan), true) +
        fakta('Capaian', App.format.persen(d.capaian), true) + '</div>';

      html += '<p class="font-body text-body-sm text-on-surface-variant">' + esc(d.rumus_capaian) + '</p>';
      if (d.catatan_rumus) {
        html += '<p class="px-4 py-3 rounded-md bg-warning-container text-on-warning-container font-body text-body-md">' + esc(d.catatan_rumus) + '</p>';
      }

      html += '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">' +
        fakta('Kelompok indikator', d.kelompok) + fakta('Satuan', d.satuan) +
        fakta('Arah capaian', d.polaritas_label) + fakta('Periode pelaporan', d.periode_label) + '</div>';

      html += bagian('Sasaran / indikator induk KONKIN', blokTeks(d.sasaran));
      html += bagian('Deskripsi indikator', blokTeks(d.deskripsi));
      html += bagian('Formula perhitungan (dari SK)', blokTeks(d.formula_perhitungan));
      if (d.deskripsi_pembilang || d.deskripsi_penyebut) {
        html += bagian('Pembilang', blokTeks(d.deskripsi_pembilang)) + bagian('Penyebut', blokTeks(d.deskripsi_penyebut));
      }

      html += '<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">' +
        bagian('PIC 1 (Wakil Rektor)', daftar(d.pic[1])) +
        bagian('PIC 2 (Pimpinan Unit/Dekan/Biro)', daftar(d.pic[2])) +
        bagian('PIC 3 (Pelaksana Teknis)', daftar(d.pic[3])) + '</div>';

      html += '<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">' +
        bagian('Sumber sistem', daftar(d.sumber_sistem)) +
        bagian('Unit verifikator', daftar(d.verifikator)) +
        bagian('Dokumen bukti', daftar(d.dokumen_bukti)) + '</div>';

      html += '<p class="font-body text-body-md text-on-surface-variant">' +
        'Katalog kegiatan: <strong>' + esc(d.jumlah_katalog) + '</strong> · Unit kerja bertarget: <strong>' + esc(d.jumlah_unit) + '</strong></p>';

      if (d.catatan) {
        html += bagian('Catatan', blokTeks(d.catatan));
      }
      return html;
    }

    $(root).on('click', '[data-action="view"]', function () {
      var id = this.dataset.id;
      bodyDetail.innerHTML = '<p class="font-body text-body-md text-on-surface-variant">Memuat detail…</p>';
      linkUbah.hidden = true;
      App.modal.open(modalDetail, { title: 'Detail IKU', trigger: this });

      $.ajax({ url: fill(urls.urlShow, id), method: 'GET', dataType: 'json', globalError: false })
        .done(function (response) {
          var d = response.data;
          bodyDetail.innerHTML = renderDetail(d);
          if (!terkunci) {
            linkUbah.href = fill(urls.urlEdit, d.id);
            linkUbah.hidden = false;
          }
        })
        .fail(function (xhr) {
          bodyDetail.innerHTML = '<p class="px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert">' +
            esc(App.ajax.messageFrom(xhr, 'Detail IKU gagal dimuat.')) + '</p>';
        });
    });

    // ---------- Hapus ----------
    $(root).on('click', '[data-action="delete"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) {
        return;
      }
      App.notify.confirmDelete('IKU "' + row.kode_iku + '"').then(function (ok) {
        if (!ok) {
          return;
        }
        App.ajax.send(fill(urls.urlItem, row.id), 'DELETE')
          .done(function (response) {
            App.notify.success(response.message);
            list.reload();
          })
          .fail(function (xhr) {
            if (xhr.status === 422 || xhr.status === 404) {
              App.notify.error('Tidak dapat dihapus', App.ajax.messageFrom(xhr));
              list.reload();
            }
          });
      });
    });

    // ---------- Salin dari tahun lain ----------
    var modalSalin = document.getElementById('modal-salin');
    if (modalSalin) {
      var formSalin = modalSalin.querySelector('[data-form-salin]');

      $(root).on('click', '[data-action="salin"]', function () {
        App.form.reset(formSalin);
        App.modal.open(modalSalin, { trigger: this });
      });

      $(formSalin).on('submit', function (event) {
        event.preventDefault();
        App.form.submit(formSalin, { url: urls.urlSalin, method: 'POST' }).then(function (response) {
          return App.modal.close(modalSalin, { force: true }).then(function () {
            App.notify.success(response.message);
            list.reload();
          });
        });
      });
    }
  });
})(window.jQuery);
