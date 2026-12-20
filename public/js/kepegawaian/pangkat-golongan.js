(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-pangkat-page]');
    if (!root) {
      return;
    }

    var urls = root.dataset;
    var itemUrl = function (id) { return urls.urlItem.replace('__ID__', encodeURIComponent(id)); };
    var modal = document.getElementById('modal-pangkat');
    var form = modal.querySelector('[data-form-pangkat]');

    var list = App.table.create('#tabel-pangkat', {
      url: urls.urlData,
      bulkDelete: { url: urls.urlHapusBanyak },
      columns: [
        { data: 'kode', type: 'string', className: 'font-mono dt-body-center whitespace-nowrap', render: App.table.text, responsivePriority: 1 },
        { data: 'nama_pangkat', type: 'string', render: App.table.text, responsivePriority: 1 },
        { data: 'jumlah_pegawai', className: 'font-mono dt-body-center whitespace-nowrap', responsivePriority: 3, render: function (n) { return n + ' Pegawai'; } },
        { data: 'id', orderable: false, searchable: false, className: 'dt-body-center whitespace-nowrap', responsivePriority: 2, render: function (id) { return App.table.actions(id, ['edit', 'delete']); } }
      ]
    });

    $(root).on('click', '[data-action="create"]', function () {
      App.form.reset(form);
      form.dataset.mode = 'create';
      delete form.dataset.id;
      App.modal.open(modal, { title: 'Tambah Pangkat & Golongan', trigger: this });
    });

    $(root).on('click', '[data-action="edit"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) { return; }
      App.form.reset(form);
      App.form.fill(form, row);
      form.dataset.mode = 'edit';
      form.dataset.id = row.id;
      App.modal.open(modal, { title: 'Ubah Pangkat: ' + row.kode, trigger: this });
    });

    $(root).on('click', '[data-action="delete"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) { return; }
      App.notify.confirmDelete('pangkat "' + row.nama_pangkat + ' (' + row.kode + ')"').then(function (ok) {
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
  });
})(window.jQuery);
