(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-remun-rubrik-page]');
    if (!root) {
      return;
    }

    var aktor = 'dosen';
    var requestId = 0;
    var list = root.querySelector('[data-rubrik-list]');
    var state = root.querySelector('[data-rubrik-state]');
    var dataTablePredikat = null;
    var dataTableTarif = App.table.create('#tabel-grade-tarif-remunerasi', {
      url: root.dataset.urlTarif,
      columns: [
        { data: 'nama_jabatan', responsivePriority: 1, render: App.table.text },
        { data: 'grade', responsivePriority: 2, className: 'dt-body-center whitespace-nowrap', render: App.table.text },
        {
          data: 'nilai_jv',
          className: 'ds-num dt-body-center whitespace-nowrap',
          responsivePriority: 5,
          render: function (nilai, type) {
            return type === 'display' ? App.table.esc(App.format.angka(nilai, 4)) : Number(nilai);
          }
        },
        { data: 'p1_tetap_bulanan', className: 'ds-num dt-body-left', responsivePriority: 3, render: renderRupiah },
        { data: 'p2_dasar', className: 'ds-num dt-body-left', responsivePriority: 4, render: renderRupiah },
        { data: 'p2_plafon', className: 'ds-num dt-body-left', responsivePriority: 6, render: renderRupiah }
      ]
    });

    function escape(value) {
      return App.table.esc(value);
    }

    function renderRupiah(nilai, type) {
      if (nilai === null || nilai === undefined) {
        return type === 'display' ? '–' : -1;
      }

      return type === 'display'
        ? App.table.esc(App.format.nilai(nilai, 'Rupiah'))
        : Number(nilai);
    }

    function recalcTable(table) {
      window.requestAnimationFrame(function () {
        if (table.responsive && table.responsive.recalc) {
          table.columns.adjust();
          table.responsive.recalc();
        }
      });
    }

    function renderTiers(tiers) {
      if (!tiers || !tiers.length) {
        return '';
      }

      return '<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">' + tiers.map(function (tier) {
        return '<article class="min-w-0 p-3 rounded-lg border border-outline-variant bg-surface-container-lowest flex flex-col gap-2">' +
          '<div class="flex flex-wrap items-center justify-between gap-2">' +
          '<span class="ds-badge ds-badge-primary">Tingkat ' + escape(tier.slot) + '</span>' +
          '<span class="font-mono text-body-md text-primary tabular-nums">Skor ' +
          escape(App.format.persen(tier.skor)) + '</span></div>' +
          '<h5 class="font-label text-label-lg text-on-surface break-words">Keterangan tingkat ' +
          escape(tier.slot) + '</h5>' +
          '<p class="font-body text-body-md text-on-surface break-words">' + escape(tier.deskripsi || tier.label) + '</p>' +
          '<p class="font-body text-body-sm text-on-surface-variant">Skor IKI yang ditambahkan: ' +
          escape(App.format.persen(tier.skor)) + '.</p>' +
          '</article>';
      }).join('') + '</div>';
    }

    function renderItem(item, child) {
      var caraUkur = item.strategi === 'proporsional_alpa'
        ? '<p class="font-body text-body-md text-on-surface-variant">Skor dihitung proporsional: bobot × (1 − jumlah alpa / 21).</p>'
        : item.strategi === 'persen_skp'
          ? '<p class="font-body text-body-md text-on-surface-variant">Skor mengikuti persentase realisasi SKP.</p>'
          : item.strategi === 'checklist'
            ? '<p class="font-body text-body-md text-on-surface-variant">Skor penuh diberikan jika kriteria terpenuhi.</p>'
            : '';

      return '<article class="min-w-0 h-full p-4 rounded-lg border border-outline-variant bg-surface-container-lowest flex flex-col gap-3">' +
        '<div class="flex flex-wrap items-start justify-between gap-2">' +
        '<div class="flex flex-col gap-1"><span class="ds-badge ds-badge-primary font-mono">' +
        escape(item.kode_tampil || item.kode) + '</span>' +
        '<h3 class="font-title text-title-md text-on-surface break-words">' + escape(item.klaster) + '</h3></div>' +
        '<span class="font-mono text-body-md text-primary tabular-nums">Maks. ' +
        escape(App.format.persen(item.bobot)) + '</span></div>' +
        (item.kriteria ? '<p class="font-body text-body-md text-on-surface">' + escape(item.kriteria) + '</p>' : '') +
        caraUkur +
        (item.tiers && item.tiers.length
          ? '<div class="flex flex-col gap-2"><h4 class="font-label text-label-lg text-on-surface">Tingkat pengukuran</h4>' +
            renderTiers(item.tiers) + '</div>'
          : '') +
        (child ? '<span class="font-label text-label-md text-on-surface-variant">Komponen IKI</span>' : '') +
        '</article>';
    }

    function renderRubrik(items) {
      list.replaceChildren();
      if (!items.length) {
        state.textContent = 'Data rubrik IKI untuk kategori ini belum tersedia.';
        return;
      }

      list.innerHTML = items.map(function (item) {
        if (!item.punya_sub) {
          return renderItem(item, false);
        }

        return '<section class="min-w-0 xl:col-span-2 p-4 sm:p-5 rounded-xl border border-primary-container bg-primary-container/40 flex flex-col gap-3">' +
          '<div class="flex flex-wrap items-start justify-between gap-2">' +
          '<div><span class="ds-badge ds-badge-primary font-mono">' + escape(item.kode_tampil || item.kode) + '</span>' +
          '<h3 class="font-title text-title-md text-on-surface mt-2 break-words">' + escape(item.klaster) + '</h3></div>' +
          '<span class="font-mono text-body-md text-primary tabular-nums">Maks. ' +
          escape(App.format.persen(item.bobot)) + '</span></div>' +
          '<div class="grid grid-cols-1 lg:grid-cols-2 gap-3">' + item.sub_iki.map(function (sub) {
            return renderItem(sub, true);
          }).join('') + '</div></section>';
      }).join('');
      state.textContent = items.length + ' komponen IKI ditampilkan dari sumber data IKI.';
    }

    function tampilkanGalat(pesan) {
      state.textContent = pesan;
      var retry = document.createElement('button');
      retry.type = 'button';
      retry.className = 'min-h-11 px-4 rounded-lg border border-outline-variant bg-surface-container-lowest text-on-surface font-label text-label-lg';
      retry.dataset.retryRubrik = '';
      retry.textContent = 'Coba muat ulang';
      state.append(' ');
      state.append(retry);
    }

    function load() {
      var currentRequest = ++requestId;
      list.replaceChildren();
      state.textContent = 'Memuat rubrik…';

      $.ajax({
        url: root.dataset.urlStruktur,
        method: 'GET',
        dataType: 'json',
        data: { aktor: aktor },
        timeout: 15000,
        globalError: false
      }).done(function (response) {
        if (currentRequest !== requestId) {
          return;
        }
        if (!response || !response.data || !Array.isArray(response.data.klaster)) {
          tampilkanGalat('Data rubrik tidak dapat dibaca.');

          return;
        }
        renderRubrik(response.data.klaster);
      }).fail(function (xhr) {
        if (currentRequest !== requestId) {
          return;
        }
        tampilkanGalat(xhr.status === 0
          ? 'Server tidak merespons. Periksa koneksi, lalu coba muat ulang.'
          : App.ajax.messageFrom(xhr, 'Rubrik IKI gagal dimuat.'));
      });
    }

    function daftarRentangPredikat(plafon) {
      var batas = [
        { nama: 'Kurang', awal: 0, berikutnya: 70, badge: 'ds-badge-error', keterangan: 'Skor di bawah 70%; P2 mengikuti skor secara proporsional jika BKD M.' },
        { nama: 'Cukup', awal: 70, berikutnya: 90, badge: 'ds-badge-warning', keterangan: 'Skor 70% sampai di bawah 90%; P2 mengikuti skor secara proporsional jika BKD M.' },
        { nama: 'Baik', awal: 90, berikutnya: 110, badge: 'ds-badge-success', keterangan: 'Skor 90% sampai di bawah 110%; P2 mengikuti skor secara proporsional jika BKD M.' },
        { nama: 'Sangat Baik', awal: 110, berikutnya: 130, badge: 'ds-badge-primary', keterangan: 'Skor 110% sampai di bawah 130%; P2 mengikuti skor secara proporsional jika BKD M.' },
        { nama: 'Istimewa', awal: 130, berikutnya: null, badge: 'ds-badge-primary', keterangan: 'Skor 130% sampai plafon aktif; P2 mengikuti skor secara proporsional jika BKD M.' }
      ];

      return batas.filter(function (baris) {
        return plafon >= baris.awal;
      }).map(function (baris) {
        var ujungEksklusif = baris.berikutnya !== null && plafon >= baris.berikutnya;
        var akhir = ujungEksklusif ? baris.berikutnya : plafon;
        var rentang = baris.awal === akhir
          ? App.format.angka(akhir, 2) + '%'
          : App.format.angka(baris.awal, 0) + (ujungEksklusif ? '–<' : '–') + App.format.angka(akhir, 2) + '%';
        var pengali = App.format.angka(baris.awal / 100, 2) +
          (ujungEksklusif ? '–<' : '–') + App.format.angka(akhir / 100, 2) + '×';

        return {
          predikat: baris.nama,
          badge: baris.badge,
          rentang: rentang,
          pengali: pengali,
          keterangan: baris.keterangan
        };
      });
    }

    function muatTabelPredikat() {
      if (dataTablePredikat) {
        return;
      }

      var plafon = Number(root.dataset.plafon || 200);
      var tabel = document.querySelector('#tabel-predikat-remunerasi');
      var shell = tabel.closest('.ds-card');

      dataTablePredikat = new window.DataTable(tabel, {
        data: daftarRentangPredikat(plafon),
        columns: [
          {
            data: 'predikat',
            responsivePriority: 1,
            className: 'dt-body-center whitespace-nowrap',
            render: function (nilai, type, row) {
              return type === 'display'
                ? '<span class="ds-badge ' + row.badge + '">' + escape(nilai) + '</span>'
                : nilai;
            }
          },
          { data: 'rentang', className: 'ds-num dt-body-center whitespace-nowrap', responsivePriority: 2, render: App.table.text },
          { data: 'pengali', className: 'ds-num dt-body-center whitespace-nowrap', responsivePriority: 3, render: App.table.text },
          { data: 'keterangan', responsivePriority: 4, render: App.table.text }
        ],
        order: [],
        responsive: true,
        autoWidth: false,
        paging: false,
        searching: false,
        info: false,
        language: {
          emptyTable: 'Belum ada rentang predikat untuk plafon ini.',
          zeroRecords: 'Tidak ada data yang cocok.',
          aria: { orderable: 'Urutkan kolom ini', orderableReverse: 'Urutkan terbalik' }
        }
      });

      shell.querySelector('[data-table-loading]').hidden = true;
      shell.querySelector('[data-table-wrap]').hidden = false;
    }

    function pilihTampilan(button) {
      var aktif = button.dataset.tabView;
      root.querySelectorAll('[data-tab-view]').forEach(function (tab) {
        var terpilih = tab === button;
        tab.setAttribute('aria-selected', terpilih ? 'true' : 'false');
        tab.classList.toggle('bg-primary', terpilih);
        tab.classList.toggle('text-on-primary', terpilih);
        tab.classList.toggle('border-primary', terpilih);
        tab.classList.toggle('bg-surface-container-lowest', !terpilih);
        tab.classList.toggle('text-on-surface', !terpilih);
        tab.classList.toggle('border-outline-variant', !terpilih);
      });
      root.querySelectorAll('[data-view-panel]').forEach(function (panel) {
        panel.hidden = panel.dataset.viewPanel !== aktif;
      });

      if (aktif === 'predikat') {
        muatTabelPredikat();
        recalcTable(dataTablePredikat);
      } else if (aktif === 'grade-tarif') {
        recalcTable(dataTableTarif.table);
      }
    }

    root.querySelectorAll('[data-tab-view]').forEach(function (button) {
      button.addEventListener('click', function () {
        pilihTampilan(button);
      });
    });

    root.querySelectorAll('[data-tab-aktor]').forEach(function (button) {
      button.addEventListener('click', function () {
        aktor = button.dataset.tabAktor;
        root.querySelectorAll('[data-tab-aktor]').forEach(function (tab) {
          var active = tab === button;
          tab.setAttribute('aria-selected', active ? 'true' : 'false');
          tab.classList.toggle('bg-primary', active);
          tab.classList.toggle('text-on-primary', active);
          tab.classList.toggle('border-primary', active);
          tab.classList.toggle('bg-surface-container-lowest', !active);
          tab.classList.toggle('text-on-surface', !active);
          tab.classList.toggle('border-outline-variant', !active);
        });
        load();
      });
    });

    $(root).on('click', '[data-retry-rubrik]', load);
    load();
  });
})(window.jQuery);
