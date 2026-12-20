/**
 * Halaman Sasaran Indikator: DataTables + modal tambah/ubah + hapus dengan konfirmasi.
 * Pola sama dengan public/js/master/satuan.js.
 */
(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-page-root]');
    if (!root) {
      return;
    }

    var urls = root.dataset;
    var itemUrl = function (id) {
      return urls.urlItem.replace('__ID__', encodeURIComponent(id));
    };
    var modal = document.getElementById('modal-sasaran-indikator');
    var form = modal.querySelector('[data-form-sasaran-indikator]');

    function renderKelompok(nilai, type) {
      if (type !== 'display') {
        return nilai || '';
      }
      if (!nilai) {
        return '<span class="font-body text-body-sm text-on-surface-variant">–</span>';
      }
      var teks = String(nilai).toLowerCase();
      var tone = 'neutral';
      if (teks.indexOf('institusional') !== -1 || teks.indexOf('uinsu') !== -1) {
        tone = 'warning';
      } else if (teks.indexOf('perkin') !== -1 || teks.indexOf('perjanjian') !== -1) {
        tone = 'primary';
      } else if (teks.indexOf('kontrak') !== -1 || teks.indexOf('kemenkeu') !== -1) {
        tone = 'success';
      }

      return App.table.badge(nilai, tone);
    }

    var list = App.table.create('#tabel-sasaran-indikator', {
      url: urls.urlData,
      bulkDelete: { url: urls.urlHapusBanyak },
      columns: [
        { data: 'kelompok_nama', responsivePriority: 2, className: 'dt-body-center', render: renderKelompok },
        { data: 'nama', responsivePriority: 1, render: App.table.text },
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
      App.modal.open(modal, { title: 'Tambah Sasaran Indikator', trigger: this });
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
      App.modal.open(modal, { title: 'Ubah Sasaran Indikator', trigger: this });
    });

    $(root).on('click', '[data-action="delete"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) {
        return;
      }
      App.notify.confirmDelete('sasaran indikator "' + row.nama + '"').then(function (ok) {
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
