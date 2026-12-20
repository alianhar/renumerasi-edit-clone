/**
 * Halaman Katalog Kegiatan: tabel + filter IKU + modal tambah/ubah + hapus.
 * Pola sama dengan public/js/master/satuan.js.
 */
(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-katalog-page]');
    if (!root) {
      return;
    }

    var urls = root.dataset;
    var terkunci = urls.terkunci === '1';
    var itemUrl = function (id) {
      return urls.urlItem.replace('__ID__', encodeURIComponent(id));
    };

    var list = App.table.create('#tabel-katalog', {
      url: urls.urlData,
      order: [[0, 'asc'], [1, 'asc']],
      columns: [
        { data: 'kode_iku', responsivePriority: 2, className: 'font-mono whitespace-nowrap dt-body-center', render: App.table.text },
        { data: 'kode_kegiatan', responsivePriority: 1, className: 'font-mono whitespace-nowrap dt-body-center', render: App.table.text },
        { data: 'nama_kegiatan', responsivePriority: 3, className: 'min-w-[18rem]', render: App.table.text },
        { data: 'output', responsivePriority: 5, defaultContent: '', render: App.table.text },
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

    // Filter IKU (di sisi klien) pada kolom kode IKU.
    $('#filter-iku').on('change', function () {
      var pola = this.value === '' ? '' : '^' + this.value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '$';
      list.table.column(0).search(pola, true, false).draw();
    });

    var modal = document.getElementById('modal-katalog'); // tidak dirender saat tahun terkunci
    if (!modal) {
      return;
    }
    var form = modal.querySelector('[data-form-katalog]');
    var pilihanIku = form.elements.iku_id;
    var kodeInput = form.elements.kode_kegiatan;

    function kodeSetelah(kode) {
      var cocok = /^(.*-KEG-)(\d+)$/i.exec(kode || '');
      if (!cocok) {
        return kode;
      }
      var nomor = String(parseInt(cocok[2], 10) + 1);
      return cocok[1] + (nomor.length < 2 ? '0' + nomor : nomor);
    }

    function perbaruiKode() {
      if (form.dataset.mode === 'edit') {
        return;
      }
      var opsi = pilihanIku.options[pilihanIku.selectedIndex];
      kodeInput.value = opsi && opsi.value ? (opsi.dataset.kode || '') : '';
    }

    $(pilihanIku).on('change', perbaruiKode);

    $(root).on('click', '[data-action="create"]', function () {
      App.form.reset(form);
      form.dataset.mode = 'create';
      delete form.dataset.id;
      pilihanIku.disabled = false;
      kodeInput.readOnly = true;
      kodeInput.classList.add('bg-surface-container-low');
      // Bila daftar sedang disaring pada satu IKU, jadikan itu pilihan awal.
      var terpilih = document.getElementById('filter-iku').value;
      if (terpilih) {
        Array.prototype.forEach.call(pilihanIku.options, function (opsi) {
          if (opsi.textContent.indexOf(terpilih + ' ') === 0) {
            pilihanIku.value = opsi.value;
          }
        });
      }
      perbaruiKode();
      App.modal.open(modal, { title: 'Tambah Kegiatan', trigger: this });
    });

    $(root).on('click', '[data-action="edit"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) {
        return;
      }
      App.form.reset(form);
      kodeInput.readOnly = false;
      kodeInput.classList.remove('bg-surface-container-low');
      App.form.fill(form, row);
      pilihanIku.disabled = true; // IKU dikunci saat ubah (tidak ikut dikirim)
      form.dataset.mode = 'edit';
      form.dataset.id = row.id;
      App.modal.open(modal, { title: 'Ubah Kegiatan ' + row.kode_kegiatan, trigger: this });
    });

    $(root).on('click', '[data-action="delete"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) {
        return;
      }
      App.notify.confirmDelete('kegiatan "' + row.kode_kegiatan + '"').then(function (ok) {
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
          if (!editing && response.data && response.data.kode_kegiatan) {
            var opsi = pilihanIku.options[pilihanIku.selectedIndex];
            if (opsi) {
              opsi.dataset.kode = kodeSetelah(response.data.kode_kegiatan);
            }
          }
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
