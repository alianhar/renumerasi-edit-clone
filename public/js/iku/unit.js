/**
 * Halaman Target per Unit Kerja: tabel + modal tambah/ubah + hapus. Pola sama dengan public/js/master/satuan.js.
 */
(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-unit-page]');
    if (!root) {
      return;
    }

    var esc = App.table.esc;
    var urls = root.dataset;
    var terkunci = urls.terkunci === '1';
    var satuan = urls.satuan;
    var itemUrl = function (id) {
      return urls.urlItem.replace('__ID__', encodeURIComponent(id));
    };
    var modal = document.getElementById('modal-unit'); // tidak dirender saat tahun terkunci

    function angkaKolom(formatter) {
      return function (data, type) {
        return type === 'display' ? esc(formatter(data)) : (data === null || data === undefined ? -1 : Number(data));
      };
    }

    var list = App.table.create('#tabel-unit', {
      url: urls.urlData,
      columns: [
        { data: 'nama_unit', responsivePriority: 1, render: App.table.text },
        { data: 'target', responsivePriority: 3, className: 'ds-num whitespace-nowrap', render: angkaKolom(function (v) { return App.format.nilai(v, satuan); }) },
        { data: 'realisasi', responsivePriority: 4, className: 'ds-num whitespace-nowrap', render: angkaKolom(function (v) { return App.format.nilai(v, satuan); }) },
        { data: 'capaian', responsivePriority: 2, className: 'ds-num whitespace-nowrap', render: angkaKolom(function (v) { return App.format.persen(v); }) },
        { data: 'catatan', responsivePriority: 6, defaultContent: '', render: App.table.text },
        {
          data: 'id',
          responsivePriority: 1,
          orderable: false,
          searchable: false,
          className: 'dt-body-center whitespace-nowrap',
          render: function (id) {
            return terkunci ? '' : App.table.actions(id, ['edit', 'delete']);
          }
        }
      ]
    });

    if (!modal) {
      return;
    }
    var form = modal.querySelector('[data-form-unit]');
    var pilihan = form.elements.unit_kerja_id;

    // Unit yang sudah punya baris tidak bisa dipilih lagi saat menambah.
    function nonaktifkanUnitTerpakai() {
      var dipakai = {};
      list.table.rows().data().toArray().forEach(function (row) {
        dipakai[row.unit_kerja_id] = true;
      });
      Array.prototype.forEach.call(pilihan.options, function (opsi) {
        opsi.disabled = opsi.value !== '' && Boolean(dipakai[opsi.value]);
      });
    }

    $(root).on('click', '[data-action="create"]', function () {
      App.form.reset(form);
      form.dataset.mode = 'create';
      delete form.dataset.id;
      pilihan.disabled = false;
      nonaktifkanUnitTerpakai();
      App.modal.open(modal, { title: 'Tambah Unit Kerja', trigger: this });
    });

    $(root).on('click', '[data-action="edit"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) {
        return;
      }
      App.form.reset(form);
      Array.prototype.forEach.call(pilihan.options, function (opsi) {
        opsi.disabled = false;
      });
      App.form.fill(form, row);
      pilihan.disabled = true; // unit dikunci saat ubah (tidak ikut dikirim)
      form.dataset.mode = 'edit';
      form.dataset.id = row.id;
      App.modal.open(modal, { title: 'Ubah: ' + row.nama_unit, trigger: this });
    });

    $(root).on('click', '[data-action="delete"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) {
        return;
      }
      App.notify.confirmDelete('baris unit kerja "' + row.nama_unit + '"').then(function (ok) {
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
