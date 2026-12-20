/**
 * Halaman Tahun Anggaran: DataTables + modal tambah/ubah + hapus dengan konfirmasi.
 * Pola sama dengan public/js/master/satuan.js.
 */
(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-tahun-anggaran-page]');
    if (!root) {
      return;
    }

    var urls = root.dataset;
    var itemUrl = function (id) {
      return urls.urlItem.replace('__ID__', encodeURIComponent(id));
    };
    var modal = document.getElementById('modal-tahun-anggaran');
    var form = modal.querySelector('[data-form-tahun-anggaran]');

    function statusBadge(aktif) {
      return App.table.badge(aktif ? 'Aktif' : 'Nonaktif', aktif ? 'success' : 'neutral');
    }

    function periodeBadge(terkunci) {
      return App.table.badge(terkunci ? 'Terkunci' : 'Terbuka', terkunci ? 'warning' : 'success');
    }

    var list = App.table.create('#tabel-tahun-anggaran', {
      url: urls.urlData,
      bulkDelete: { url: urls.urlHapusBanyak },
      columns: [
        { data: 'tahun', className: 'font-mono dt-body-center whitespace-nowrap', render: App.table.text },
        {
          data: 'aktif',
          className: 'dt-body-center whitespace-nowrap',
          render: function (aktif, type) {
            if (type !== 'display') {
              return aktif ? 'aktif' : 'nonaktif';
            }
            return statusBadge(Boolean(aktif));
          }
        },
        {
          data: 'terkunci',
          className: 'dt-body-center whitespace-nowrap',
          render: function (terkunci, type) {
            if (type !== 'display') {
              return terkunci ? 'terkunci' : 'terbuka';
            }
            return periodeBadge(Boolean(terkunci));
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
      App.modal.open(modal, { title: 'Tambah Tahun Anggaran', trigger: this });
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
      App.modal.open(modal, { title: 'Ubah Tahun Anggaran: ' + row.tahun, trigger: this });
    });

    $(root).on('click', '[data-action="delete"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) {
        return;
      }
      App.notify.confirmDelete('tahun anggaran ' + row.tahun).then(function (ok) {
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
