/**
 * Halaman Riwayat Aktivitas (read-only audit_log):
 * filter rentang tanggal (default 30 hari, maks 90 hari), aksi, entitas, pengguna,
 * serta modal detail perubahan yang dimuat on-demand agar daftar tetap ringan.
 */
(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-aktivitas-page]');
    if (!root) {
      return;
    }

    var esc = App.table.esc;
    var urls = root.dataset;
    var form = root.querySelector('[data-form-filter]');
    var errorFilter = root.querySelector('[data-filter-error]');
    var modal = document.getElementById('modal-detail-aktivitas');
    var detailBody = modal.querySelector('[data-detail-body]');
    var defaultDari = form.elements.dari.value;
    var defaultSampai = form.elements.sampai.value;

    function badgeAksi(aksi, label) {
      var tone = 'neutral';
      if (aksi === 'CREATE' || aksi === 'LOGIN') {
        tone = 'success';
      } else if (aksi === 'UPDATE') {
        tone = 'primary';
      } else if (aksi === 'DELETE' || aksi === 'LOGIN_GAGAL') {
        tone = 'error';
      }
      return App.table.badge(label, tone);
    }

    function formatTanggal(date) {
      var y = date.getFullYear();
      var m = String(date.getMonth() + 1).padStart(2, '0');
      var d = String(date.getDate()).padStart(2, '0');
      return y + '-' + m + '-' + d;
    }

    function setTombolRentangAktif(hariAktif) {
      root.querySelectorAll('[data-rentang-hari]').forEach(function (btn) {
        var aktif = String(btn.dataset.rentangHari) === String(hariAktif);
        btn.setAttribute('aria-pressed', aktif ? 'true' : 'false');
        btn.classList.toggle('border-primary', aktif);
        btn.classList.toggle('bg-primary-container', aktif);
        btn.classList.toggle('text-on-primary-container', aktif);
        btn.classList.toggle('border-outline-variant', !aktif);
        btn.classList.toggle('bg-surface-container-lowest', !aktif);
        btn.classList.toggle('text-on-surface', !aktif);
      });
    }

    function ambilFilter() {
      return {
        dari: form.elements.dari.value,
        sampai: form.elements.sampai.value,
        aksi: form.elements.aksi.value,
        entitas_tabel: form.elements.entitas_tabel.value,
        user_id: form.elements.user_id.value
      };
    }

    var list = App.table.create('#tabel-aktivitas', {
      url: urls.urlData,
      params: ambilFilter,
      order: [[0, 'desc']],
      columns: [
        {
          data: 'waktu',
          responsivePriority: 1,
          className: 'font-mono dt-body-center whitespace-nowrap',
          render: function (val, type, row) {
            return type === 'display' ? esc(val) : (row.waktu_iso || val || '');
          }
        },
        {
          data: 'pengguna',
          responsivePriority: 2,
          render: function (val, type, row) {
            if (type !== 'display') {
              return val + ' ' + (row.username || '') + ' ' + (row.peran || '');
            }
            var peran = row.peran && row.peran !== '–'
              ? ' <span class="ds-badge ds-badge-neutral">' + esc(row.peran) + '</span>'
              : '';
            var sub = row.username ? '<span class="block font-mono text-body-sm text-on-surface-variant">' + esc(row.username) + '</span>' : '';
            return '<div class="flex flex-wrap items-center gap-1.5"><span class="font-body text-body-md text-on-surface">' + esc(val) + '</span>' + peran + '</div>' + sub;
          }
        },
        {
          data: 'aksi_label',
          responsivePriority: 3,
          className: 'dt-body-center whitespace-nowrap',
          render: function (label, type, row) {
            return type === 'display' ? badgeAksi(row.aksi, label) : label;
          }
        },
        {
          data: 'entitas_label',
          responsivePriority: 4,
          className: 'dt-body-center whitespace-nowrap',
          render: App.table.text
        },
        {
          data: 'id',
          responsivePriority: 1,
          orderable: false,
          searchable: false,
          className: 'dt-body-center whitespace-nowrap',
          render: function (id, type, row) {
            if (!row.ada_detail) {
              return '<span class="font-body text-body-sm text-on-surface-variant">Tanpa rincian</span>';
            }
            return App.table.actions(id, ['view']);
          }
        }
      ]
    });

    function muatUlang() {
      errorFilter.hidden = true;
      errorFilter.textContent = '';

      list.reload().fail(function (xhr) {
        if (xhr && xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
          var firstKey = Object.keys(xhr.responseJSON.errors)[0];
          errorFilter.textContent = xhr.responseJSON.errors[firstKey][0];
          errorFilter.hidden = false;
        }
      });
    }

    $(form).on('submit', function (event) {
      event.preventDefault();
      setTombolRentangAktif('');
      muatUlang();
    });

    $(root).on('click', '[data-rentang-hari]', function () {
      var hari = Number(this.dataset.rentangHari);
      var sekarang = new Date();
      var awal = new Date(sekarang);
      awal.setDate(sekarang.getDate() - (hari - 1));

      form.elements.dari.value = formatTanggal(awal);
      form.elements.sampai.value = formatTanggal(sekarang);
      setTombolRentangAktif(hari);
      muatUlang();
    });

    $(root).on('click', '[data-action="reset-filter"]', function () {
      form.elements.dari.value = defaultDari;
      form.elements.sampai.value = defaultSampai;
      form.elements.aksi.value = '';
      form.elements.entitas_tabel.value = '';
      form.elements.user_id.value = '';
      $(form).find('select').trigger('change.select2');
      setTombolRentangAktif(30);
      muatUlang();
    });

    function renderDetail(d) {
      var html = '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">' +
        '<div class="p-3.5 rounded-lg bg-surface-container-low border border-outline-variant">' +
        '<span class="block font-label text-label-md text-on-surface-variant">Waktu</span>' +
        '<span class="font-mono text-body-md text-on-surface">' + esc(d.waktu) + '</span></div>' +
        '<div class="p-3.5 rounded-lg bg-surface-container-low border border-outline-variant">' +
        '<span class="block font-label text-label-md text-on-surface-variant">Pengguna &amp; Peran</span>' +
        '<span class="font-body text-body-md text-on-surface">' + esc(d.pengguna) +
        (d.peran && d.peran !== '–' ? ' · ' + esc(d.peran) : '') +
        (d.username ? ' (' + esc(d.username) + ')' : '') + '</span></div>' +
        '<div class="p-3.5 rounded-lg bg-surface-container-low border border-outline-variant">' +
        '<span class="block font-label text-label-md text-on-surface-variant">Aktivitas</span>' +
        '<span class="mt-1 inline-block">' + badgeAksi(d.aksi, d.aksi_label) + '</span></div>' +
        '<div class="p-3.5 rounded-lg bg-surface-container-low border border-outline-variant">' +
        '<span class="block font-label text-label-md text-on-surface-variant">Data</span>' +
        '<span class="font-body text-body-md text-on-surface">' + esc(d.entitas_label) + '</span></div>' +
        '</div>';

      if (!d.perubahan || !d.perubahan.length) {
        html += '<p class="font-body text-body-md text-on-surface-variant">Tidak ada rincian perubahan kolom pada catatan ini.</p>';
        return html;
      }

      html += '<div class="overflow-x-auto rounded-lg border border-outline-variant">' +
        '<table class="w-full text-left border-collapse">' +
        '<thead class="bg-surface-container-low border-b border-outline-variant"><tr>' +
        '<th class="px-4 py-3 font-label text-label-md text-on-surface-variant">Kolom</th>' +
        '<th class="px-4 py-3 font-label text-label-md text-on-surface-variant">Sebelum</th>' +
        '<th class="px-4 py-3 font-label text-label-md text-on-surface-variant">Sesudah</th>' +
        '</tr></thead><tbody class="divide-y divide-outline-variant">';

      d.perubahan.forEach(function (item) {
        html += '<tr>' +
          '<td class="px-4 py-3 font-label text-body-md text-on-surface text-center whitespace-nowrap">' + esc(item.kolom) + '</td>' +
          '<td class="px-4 py-3 font-body text-body-md text-on-surface-variant break-words">' + esc(item.sebelum) + '</td>' +
          '<td class="px-4 py-3 font-body text-body-md text-on-surface break-words">' + esc(item.sesudah) + '</td>' +
          '</tr>';
      });

      html += '</tbody></table></div>';
      return html;
    }

    $(root).on('click', '[data-action="view"]', function () {
      var id = this.dataset.id;
      detailBody.innerHTML = '<p class="font-body text-body-md text-on-surface-variant">Memuat rincian…</p>';
      App.modal.open(modal, { title: 'Detail Aktivitas', trigger: this });

      $.ajax({
        url: urls.urlShow.replace('__ID__', encodeURIComponent(id)),
        method: 'GET',
        dataType: 'json',
        globalError: false
      })
        .done(function (response) {
          detailBody.innerHTML = renderDetail(response.data);
        })
        .fail(function (xhr) {
          detailBody.innerHTML = '<p class="px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert">' +
            esc(App.ajax.messageFrom(xhr, 'Detail aktivitas gagal dimuat.')) + '</p>';
        });
    });
  });
})(window.jQuery);
