/**
 * Halaman Sifat Komponen IKI: DataTables + modal tambah/ubah + hapus dengan konfirmasi.
 */
(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-sifat-komponen-page]');
    if (!root) {
      return;
    }

    var urls = root.dataset;
    var itemUrl = function (id) {
      return urls.urlItem.replace('__ID__', encodeURIComponent(id));
    };
    var modal = document.getElementById('modal-sifat-komponen');
    var form = modal.querySelector('[data-form-sifat-komponen]');

    var list = App.table.create('#tabel-sifat-komponen', {
      url: urls.urlData,
      columns: [
        { data: 'nama_komponen', responsivePriority: 1, className: 'dt-body-center', render: App.table.text },
        {
          data: 'jumlah_dipakai',
          responsivePriority: 2,
          className: 'ds-num dt-body-center whitespace-nowrap',
          render: function (n, type) {
            return type === 'display' ? App.table.esc(n) + ' IKI/Sub' : Number(n);
          }
        },
        {
          data: 'id',
          responsivePriority: 1,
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
      App.modal.open(modal, { title: 'Tambah Sifat Komponen', trigger: this });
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
      App.modal.open(modal, { title: 'Ubah Sifat Komponen', trigger: this });
    });

    $(root).on('click', '[data-action="delete"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) {
        return;
      }
      App.notify.confirmDelete('sifat komponen "' + row.nama_komponen + '"').then(function (ok) {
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
