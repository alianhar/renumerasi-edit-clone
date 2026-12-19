(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-remun-rubrik-page]');
    if (!root) {
      return;
    }

    var aktor = 'dosen';
    var tabel = App.table.create('#tabel-rubrik-remunerasi', {
      url: root.dataset.urlData,
      params: function () {
        return { aktor: aktor };
      },
      responsive: true,
      columns: [
        { data: 'nama_jabatan', responsivePriority: 1, render: App.table.text },
        { data: 'grade', responsivePriority: 2, render: App.table.text },
        { data: 'nilai_jv', className: 'ds-num dt-body-left', responsivePriority: 4, render: renderRupiah },
        { data: 'pir', className: 'ds-num dt-body-left', responsivePriority: 5, render: renderRupiah },
        { data: 'jumlah_remun_100', className: 'ds-num dt-body-left', responsivePriority: 3, render: renderRupiah },
        {
          data: 'p1_tetap_bulanan',
          className: 'ds-num dt-body-left',
          responsivePriority: 6,
          render: renderRupiah
        },
        {
          data: 'p2_dasar',
          className: 'ds-num dt-body-left',
          responsivePriority: 7,
          render: renderRupiah
        },
        {
          data: 'p2_plafon_150',
          className: 'ds-num dt-body-left',
          responsivePriority: 8,
          render: renderRupiah
        },
        {
          data: 'target_iki_3a',
          responsivePriority: 10,
          render: function (nilai, type) {
            return type === 'display' ? App.table.esc(nilai || 'Belum ditentukan') : nilai;
          }
        },
        {
          data: 'ketentuan_bkd',
          responsivePriority: 9,
          render: function (nilai, type) {
            return type === 'display' ? App.table.esc(nilai || 'Belum ditentukan') : nilai;
          }
        },
        {
          data: 'p2_maks_pengali',
          responsivePriority: 11,
          render: function (nilai) {
            var maksimum = Number(nilai) >= 2 ? '200%' : '150%';
            var status = Number(nilai) >= 2 ? 'Syarat khusus' : '200% terkunci';
            return App.table.esc('Maks. ' + maksimum + ' — ' + status);
          }
        }
      ]
    });

    root.querySelectorAll('[data-tab-aktor]').forEach(function (button) {
      button.addEventListener('click', function () {
        aktor = button.dataset.tabAktor;
        root.querySelectorAll('[data-tab-aktor]').forEach(function (tab) {
          var aktif = tab === button;
          tab.setAttribute('aria-selected', aktif ? 'true' : 'false');
          tab.classList.toggle('bg-primary', aktif);
          tab.classList.toggle('text-on-primary', aktif);
          tab.classList.toggle('border-primary', aktif);
          tab.classList.toggle('bg-surface-container-lowest', !aktif);
          tab.classList.toggle('text-on-surface', !aktif);
          tab.classList.toggle('border-outline-variant', !aktif);
        });
        tabel.reload();
      });
    });

    tabel.table.on('draw', function () {
      var count = tabel.table.rows().count();
      root.querySelector('[data-rubrik-state]').textContent = count === 0
        ? 'Tarif remunerasi untuk kategori ini belum tersedia.'
        : count + ' tarif tersedia untuk TA ' + (root.querySelector('[data-periode-remun]').textContent.trim() || 'terpilih') + '.';
    });

    function renderRupiah(nilai, type) {
      if (type !== 'display') {
        return Number(nilai);
      }

      return App.table.esc(App.format.nilai(nilai, 'Rupiah'));
    }
  });
})(window.jQuery);
