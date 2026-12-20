(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-pegawai-page]');
    if (!root) {
      return;
    }

    var urls = root.dataset;
    var itemUrl = function (id) { return urls.urlItem.replace('__ID__', encodeURIComponent(id)); };
    var showUrl = function (id) { return urls.urlShow.replace('__ID__', encodeURIComponent(id)); };

    var modal = document.getElementById('modal-pegawai');
    var form = modal.querySelector('[data-form-pegawai]');
    var modalDetail = document.getElementById('modal-detail-pegawai');
    var detailBio = modalDetail.querySelector('[data-detail-biodata]');
    var listRj = modalDetail.querySelector('[data-list-rj]');
    var listRp = modalDetail.querySelector('[data-list-rp]');
    var formRj = modalDetail.querySelector('[data-form-rj]');
    var formRp = modalDetail.querySelector('[data-form-rp]');
    var activeDetailId = null;

    var filterUnor = root.querySelector('[data-filter-unor]');
    var filterKategori = root.querySelector('[data-filter-kategori]');
    var urlAktif = function () {
      var params = new URLSearchParams();
      if (filterUnor && filterUnor.value) { params.set('unor_id', filterUnor.value); }
      if (filterKategori && filterKategori.value) { params.set('kategori_id', filterKategori.value); }
      var qs = params.toString();
      return qs ? urls.urlData + '?' + qs : urls.urlData;
    };

    var list = App.table.create('#tabel-pegawai', {
      url: urlAktif(),
      columns: [
        {
          data: 'nama_bergelar',
          type: 'string',
          responsivePriority: 1,
          render: function (v, type, row) {
            if (type !== 'display') { return row.nama_bergelar + ' ' + row.nip; }
            return '<div class="font-medium text-on-surface">' + App.table.esc(row.nama_bergelar) + '</div>'
              + '<div class="font-mono text-body-sm text-on-surface-variant">' + App.table.esc(row.nip) + '</div>';
          }
        },
        {
          data: 'kategori_nama',
          type: 'string',
          className: 'dt-body-center whitespace-nowrap',
          responsivePriority: 3,
          render: function (v, type, row) {
            if (type !== 'display') { return (v || '') + ' ' + (row.jenis_nama || ''); }
            var kategori = row.kategori_nama ? App.table.badge(row.kategori_nama, 'primary') : '';
            var jenis = row.jenis_nama ? App.table.badge(row.jenis_nama, 'success') : '';
            if (!kategori && !jenis) {
              return '<span class="font-body text-body-sm text-on-surface-variant">–</span>';
            }
            return kategori + (kategori && jenis ? ' ' : '') + jenis;
          }
        },
        { data: 'pangkat_label', type: 'string', render: App.table.text, responsivePriority: 4 },
        { data: 'unor_nama', type: 'string', render: App.table.text, responsivePriority: 5 },
        {
          data: 'id',
          orderable: false,
          searchable: false,
          className: 'dt-body-center whitespace-nowrap',
          responsivePriority: 2,
          render: function (id) {
            var profilUrl = urls.urlProfil.replace('__ID__', encodeURIComponent(id));
            return App.table.actions(id, ['view', 'edit', 'delete'], { view: profilUrl });
          }
        }
      ]
    });

    $([filterUnor, filterKategori]).on('change', function () {
      list.dt.ajax.url(urlAktif()).load();
    });

    var muatDetail = function (id) {
      activeDetailId = id;
      App.ajax.send(showUrl(id), 'GET').done(function (res) {
        var d = res.data;
        var e = App.table.esc;
        var field = function (lbl, val) {
          return '<div><div class="text-body-sm text-on-surface-variant">' + e(lbl) + '</div><div class="font-medium text-on-surface">' + e(val) + '</div></div>';
        };
        detailBio.innerHTML =
          field('NIP', d.nip) + field('Nama Lengkap', d.nama_bergelar) + field('Instansi', d.instansi)
          + field('Kategori / Jenis', d.kategori + ' / ' + d.jenis) + field('Pangkat Aktif', d.pangkat) + field('Jabatan Aktif', d.jabatan)
          + field('UNOR', d.unor) + field('Unit Kerja (IKU)', d.unit_kerja) + field('Atasan Langsung', d.atasan)
          + field('TTL / JK', d.ttl + ' (' + d.jenis_kelamin + ')') + field('TMT CPNS', d.tmt_cpns) + field('TMT PNS', d.tmt_pns);

        listRj.innerHTML = d.riwayat_jabatan.length
          ? d.riwayat_jabatan.map(function (r) {
              var badge = r.is_active ? '<span class="px-2 py-0.5 rounded bg-success-container text-on-success-container text-body-sm font-semibold">Aktif</span>' : '';
              return '<div class="p-3 rounded-lg border border-outline-variant bg-surface-container-lowest flex flex-wrap items-center justify-between gap-2">'
                + '<div><span class="font-medium">' + e(r.jabatan) + '</span> ' + badge + '<div class="font-mono text-body-sm text-on-surface-variant">' + e(r.tmt_mulai) + ' s/d ' + e(r.tmt_selesai) + '</div></div>'
                + '<button type="button" data-del-rj="' + e(r.id) + '" class="min-h-[44px] px-3 py-1 rounded-lg bg-error-container text-on-error-container text-body-sm font-medium">Hapus</button>'
                + '</div>';
            }).join('')
          : '<p class="text-body-sm text-on-surface-variant">Belum ada riwayat jabatan.</p>';

        listRp.innerHTML = d.riwayat_pangkat.length
          ? d.riwayat_pangkat.map(function (r) {
              var badge = r.is_active ? '<span class="px-2 py-0.5 rounded bg-success-container text-on-success-container text-body-sm font-semibold">Aktif</span>' : '';
              return '<div class="p-3 rounded-lg border border-outline-variant bg-surface-container-lowest flex flex-wrap items-center justify-between gap-2">'
                + '<div><span class="font-medium">' + e(r.pangkat) + '</span> ' + badge + '<div class="font-mono text-body-sm text-on-surface-variant">' + e(r.tmt_mulai) + ' s/d ' + e(r.tmt_selesai) + '</div></div>'
                + '<button type="button" data-del-rp="' + e(r.id) + '" class="min-h-[44px] px-3 py-1 rounded-lg bg-error-container text-on-error-container text-body-sm font-medium">Hapus</button>'
                + '</div>';
            }).join('')
          : '<p class="text-body-sm text-on-surface-variant">Belum ada riwayat pangkat/golongan.</p>';
      });
    };

    $(root).on('click', '[data-action="view"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) { return; }
      App.modal.open(modalDetail, { title: 'Detail & Riwayat: ' + row.nama_bergelar, trigger: this });
      muatDetail(row.id);
    });

    $(root).on('click', '[data-action="create"]', function () {
      App.form.reset(form);
      form.dataset.mode = 'create';
      delete form.dataset.id;
      App.modal.open(modal, { title: 'Tambah Pegawai', trigger: this });
    });

    $(root).on('click', '[data-action="edit"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) { return; }
      App.form.reset(form);
      App.form.fill(form, row);
      form.dataset.mode = 'edit';
      form.dataset.id = row.id;
      App.modal.open(modal, { title: 'Ubah Pegawai: ' + row.nama_bergelar, trigger: this });
    });

    $(root).on('click', '[data-action="delete"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) { return; }
      App.notify.confirmDelete('pegawai "' + row.nama_bergelar + '"').then(function (ok) {
        if (!ok) { return; }
        App.ajax.send(itemUrl(row.id), 'DELETE')
          .done(function (res) { App.notify.success(res.message); list.reload(); })
          .fail(function (xhr) { App.notify.error('Tidak dapat dihapus', App.ajax.messageFrom(xhr)); });
      });
    });

    $(form).on('submit', function (event) {
      event.preventDefault();
      var editing = form.dataset.mode === 'edit';
      App.form.submit(form, { url: editing ? itemUrl(form.dataset.id) : urls.urlStore, method: editing ? 'PUT' : 'POST' })
        .then(function (res) {
          return App.modal.close(modal, { force: true }).then(function () {
            App.notify.success(res.message);
            list.reload();
          });
        });
    });

    $(formRj).on('submit', function (event) {
      event.preventDefault();
      var url = urls.urlRjStore.replace('__ID__', encodeURIComponent(activeDetailId));
      App.form.submit(formRj, { url: url, method: 'POST' }).then(function (res) {
        App.notify.success(res.message);
        formRj.reset();
        muatDetail(activeDetailId);
        list.reload();
      });
    });

    $(formRp).on('submit', function (event) {
      event.preventDefault();
      var url = urls.urlRpStore.replace('__ID__', encodeURIComponent(activeDetailId));
      App.form.submit(formRp, { url: url, method: 'POST' }).then(function (res) {
        App.notify.success(res.message);
        formRp.reset();
        muatDetail(activeDetailId);
        list.reload();
      });
    });

    $(modalDetail).on('click', '[data-del-rj]', function () {
      var rid = this.dataset.delRj;
      var url = urls.urlRjDelete.replace('__PID__', encodeURIComponent(activeDetailId)).replace('__RID__', encodeURIComponent(rid));
      App.ajax.send(url, 'DELETE').done(function (res) { App.notify.success(res.message); muatDetail(activeDetailId); });
    });

    $(modalDetail).on('click', '[data-del-rp]', function () {
      var rid = this.dataset.delRp;
      var url = urls.urlRpDelete.replace('__PID__', encodeURIComponent(activeDetailId)).replace('__RID__', encodeURIComponent(rid));
      App.ajax.send(url, 'DELETE').done(function (res) { App.notify.success(res.message); muatDetail(activeDetailId); });
    });
  });
})(window.jQuery);
