/**
 * Halaman Unit Kerja: DataTables + modal tambah/ubah + hapus dengan konfirmasi.
 * Pola sama dengan public/js/master/satuan.js.
 */
(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-unit-kerja-page]');
    if (!root) {
      return;
    }

    var urls = root.dataset;
    var itemUrl = function (id) {
      return urls.urlItem.replace('__ID__', encodeURIComponent(id));
    };
    var modal = document.getElementById('modal-unit-kerja');
    var form = modal.querySelector('[data-form-unit-kerja]');

    var list = App.table.create('#tabel-unit-kerja', {
      url: urls.urlData,
      bulkDelete: { url: urls.urlHapusBanyak },
      columns: [
        { data: 'sub_komponen', responsivePriority: 2, className: 'font-mono whitespace-nowrap', defaultContent: '', render: App.table.text },
        { data: 'nama_unit', responsivePriority: 1, render: App.table.text },
        { data: 'nip', responsivePriority: 4, className: 'font-mono whitespace-nowrap', defaultContent: '', render: App.table.text },
        { data: 'namapejabat', responsivePriority: 3, defaultContent: '', render: App.table.text },
        { data: 'alamat', responsivePriority: 5, defaultContent: '', render: App.table.text },
        { data: 'jabatan', responsivePriority: 4, defaultContent: '', render: App.table.text },
        {
          data: 'id',
          responsivePriority: 1,
          orderable: false,
          searchable: false,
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
      App.modal.open(modal, { title: 'Tambah Unit Kerja', trigger: this });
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
      App.modal.open(modal, { title: 'Ubah Unit Kerja: ' + row.nama_unit, trigger: this });
    });

    $(root).on('click', '[data-action="delete"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) {
        return;
      }
      App.notify.confirmDelete('unit kerja "' + row.nama_unit + '"').then(function (ok) {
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
