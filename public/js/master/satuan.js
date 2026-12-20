/**
 * CONTOH RUJUKAN script halaman: DataTables + modal tambah/ubah + hapus dengan konfirmasi.
 * Dipanggil dari resources/views/master/satuan/index.blade.php lewat @section('script').
 * Salin pola ini untuk entitas lain: public/js/<modul>/<entitas>.js.
 */
(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-satuan-page]');
    if (!root) {
      return;
    }

    var urls = root.dataset;
    var itemUrl = function (id) {
      return urls.urlItem.replace('__ID__', encodeURIComponent(id));
    };
    var modal = document.getElementById('modal-satuan');
    var form = modal.querySelector('[data-form-satuan]');

    var list = App.table.create('#tabel-satuan', {
      url: urls.urlData,
      bulkDelete: { url: urls.urlHapusBanyak },
      columns: [
        { data: 'nama_satuan', render: App.table.text },
        { data: 'keterangan', render: App.table.text, defaultContent: '' },
        // {
        //   data: 'jumlah_iku',
        //   className: 'ds-num dt-body-left',
        //   render: function (n) {
        //     return n + ' IKU';
        //   }
        // },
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
      App.modal.open(modal, { title: 'Tambah Satuan', trigger: this });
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
      App.modal.open(modal, { title: 'Ubah Satuan: ' + row.nama_satuan, trigger: this });
    });

    $(root).on('click', '[data-action="delete"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) {
        return;
      }
      App.notify.confirmDelete('satuan "' + row.nama_satuan + '"').then(function (ok) {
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
          // Data sudah diubah/dihapus orang lain: tutup modal dan muat ulang daftar.
          if (xhr && (xhr.status === 409 || xhr.status === 404)) {
            App.modal.close(modal, { force: true });
            list.reload();
          }
        });
    });
  });
})(window.jQuery);
