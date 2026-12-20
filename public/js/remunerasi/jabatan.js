(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-jabatan-remun-page]');
    if (!root) {
      return;
    }

    var urls = root.dataset;
    var itemUrl = function (id) {
      return urls.urlItem.replace('__ID__', encodeURIComponent(id));
    };
    var modal = document.getElementById('modal-jabatan-remun');
    var form = modal.querySelector('[data-form-jabatan-remun]');

    var list = App.table.create('#tabel-jabatan-remunerasi', {
      url: urls.urlData,
      columns: [
        { data: 'aktor', responsivePriority: 1, className: 'dt-body-center whitespace-nowrap', render: renderAktor },
        { data: 'nama_jabatan', responsivePriority: 2, render: App.table.text },
        {
          data: 'rubrik_count',
          className: 'ds-num dt-body-center whitespace-nowrap',
          responsivePriority: 3,
          render: function (jumlah, type) {
            return type === 'display' ? App.table.esc(jumlah + ' tarif') : Number(jumlah);
          }
        },
        {
          data: 'id',
          orderable: false,
          searchable: false,
          className: 'dt-body-center whitespace-nowrap',
          responsivePriority: 1,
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
      App.modal.open(modal, { title: 'Tambah Jabatan Remunerasi', trigger: this });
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
      App.modal.open(modal, { title: 'Ubah Jabatan Remunerasi: ' + row.nama_jabatan, trigger: this });
    });

    $(root).on('click', '[data-action="delete"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) {
        return;
      }

      App.notify.confirmDelete('jabatan remunerasi "' + row.nama_jabatan + '"').then(function (ok) {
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
              App.notify.error('Tidak dapat menghapus', App.ajax.messageFrom(xhr));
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

    function renderAktor(nilai, type) {
      var label = { dosen: 'Dosen', tendik: 'Tendik' }[nilai] || nilai;
      if (type !== 'display') {
        return label;
      }
      var tone = nilai === 'dosen' ? 'primary' : (nilai === 'tendik' ? 'success' : 'neutral');

      return App.table.badge(label, tone);
    }
  });
})(window.jQuery);
