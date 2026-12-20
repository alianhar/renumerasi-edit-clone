/**
 * Halaman Jabatan: DataTables + modal tambah/ubah + hapus dengan konfirmasi.
 * Pola sama dengan public/js/master/satuan.js.
 */
(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-jabatan-page]');
    if (!root) {
      return;
    }

    var urls = root.dataset;
    var itemUrl = function (id) {
      return urls.urlItem.replace('__ID__', encodeURIComponent(id));
    };
    var modal = document.getElementById('modal-jabatan');
    var form = modal.querySelector('[data-form-jabatan]');

    function renderKlasifikasi(nilai, type) {
      if (type !== 'display') {
        return nilai || '';
      }
      if (!nilai) {
        return '<span class="font-body text-body-sm text-on-surface-variant">–</span>';
      }
      var tone = nilai === 'STRUKTURAL' ? 'primary' : (nilai === 'FUNGSIONAL' ? 'success' : 'neutral');
      return App.table.badge(nilai, tone);
    }

    var list = App.table.create('#tabel-jabatan', {
      url: urls.urlData,
      bulkDelete: { url: urls.urlHapusBanyak },
      columns: [
        { data: 'kode_jabatan', className: 'font-mono dt-body-center whitespace-nowrap', render: App.table.text },
        { data: 'nama_jabatan', render: App.table.text },
        { data: 'klasifikasi', className: 'dt-body-center whitespace-nowrap', defaultContent: '', render: renderKlasifikasi },
        { data: 'grade', className: 'dt-body-center whitespace-nowrap', defaultContent: '–', render: App.table.text },
        {
          data: 'jv',
          className: 'ds-num dt-body-center whitespace-nowrap',
          render: function (nilai, type) {
            return type === 'display' && nilai !== null
              ? App.table.esc(App.format.angka(nilai, 4))
              : nilai;
          }
        },
        {
          data: 'id',
          orderable: false,
          searchable: false,
          className: 'dt-body-center whitespace-nowrap',
          render: function (id) {
            return App.table.actions(id, ['edit', 'delete']);
          }
        }
      ]
    });

    $(root).on('click', '[data-action="create"]', function () {
      App.form.reset(form);
      form.dataset.mode = 'create';
      delete form.dataset.id;
      App.modal.open(modal, { title: 'Tambah Jabatan', trigger: this });
    });

    $(root).on('click', '[data-action="edit"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) {
        return;
      }
      App.form.reset(form);
      App.form.fill(form, row);
      form.dataset.mode = 'edit';
      form.dataset.id = row.id;
      App.modal.open(modal, { title: 'Ubah Jabatan: ' + row.nama_jabatan, trigger: this });
    });

    $(root).on('click', '[data-action="delete"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) {
        return;
      }
      App.notify.confirmDelete('jabatan "' + row.nama_jabatan + '"').then(function (ok) {
        if (!ok) {
          return;
        }
        App.ajax.send(itemUrl(row.id), 'DELETE')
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

    $(form).on('submit', function (event) {
      event.preventDefault();
      var editing = form.dataset.mode === 'edit';

      App.form.submit(form, {
        url: editing ? itemUrl(form.dataset.id) : urls.urlStore,
        method: editing ? 'PUT' : 'POST'
      })
        .then(function (response) {
          return App.modal.close(modal, { force: true }).then(function () {
            App.notify.success(response.message);
            list.reload();
          });
        })
        .catch(function (xhr) {
          if (xhr && (xhr.status === 409 || xhr.status === 404)) {
            App.modal.close(modal, { force: true });
            list.reload();
          }
        });
    });
  });
})(window.jQuery);
