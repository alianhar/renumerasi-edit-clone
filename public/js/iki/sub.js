/**
 * Halaman Sub IKI per Klaster Induk (/iki/{iki}/sub):
 * DataTables + indikator kuota bobot klaster + modal tambah/ubah + hapus.
 */
(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-sub-iki-page]');
    if (!root) {
      return;
    }

    var esc = App.table.esc;
    var urls = root.dataset;
    var itemUrl = function (id) {
      return urls.urlItem.replace('__ID__', encodeURIComponent(id));
    };
    var modal = document.getElementById('modal-sub-iki');
    var form = modal.querySelector('[data-form-sub-iki]');
    var kuotaEl = root.querySelector('[data-kuota-bobot]');
    var kodePreview = modal.querySelector('[data-sub-kode-preview]');
    var plafon = Number(urls.plafon || 0);
    var kodeBerikutnya = urls.kodeBerikutnya || '';

    function perbaruiKuotaDariTabel() {
      if (!kuotaEl) {
        return;
      }
      var total = list.table.rows().data().toArray().reduce(function (sum, row) {
        return sum + Number(row.bobot || 0);
      }, 0);
      kuotaEl.textContent = App.format.persen(total) + ' / ' + App.format.persen(plafon);
    }

    var list = App.table.create('#tabel-sub-iki', {
      url: urls.urlData,
      columns: [
        { data: 'kode', responsivePriority: 1, className: 'font-mono whitespace-nowrap', render: App.table.text },
        { data: 'klaster', responsivePriority: 2, className: 'min-w-[14rem]', render: App.table.text },
        {
          data: 'bobot',
          responsivePriority: 3,
          className: 'ds-num whitespace-nowrap',
          render: function (v, type) {
            return type === 'display' ? esc(App.format.persen(v)) : Number(v || 0);
          }
        },
        { data: 'sifat_komponen', responsivePriority: 5, defaultContent: '–', render: App.table.text },
        {
          data: 'jumlah_tier',
          responsivePriority: 4,
          render: function (n, type) {
            if (type !== 'display') {
              return Number(n || 0);
            }
            return Number(n) > 0
              ? '<span class="ds-badge ds-badge-primary">' + esc(n) + ' Tingkat</span>'
              : '<span class="ds-badge ds-badge-neutral">Langsung</span>';
          }
        },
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

    list.table.on('draw', perbaruiKuotaDariTabel);

    function isiChecklistSumber(ids) {
      var set = new Set((ids || []).map(String));
      form.querySelectorAll('input[name="sumber_sistem_ids[]"]').forEach(function (cb) {
        cb.checked = set.has(String(cb.value));
      });
      var box = form.querySelector('[data-checklist]');
      if (box) {
        var label = box.querySelector('[data-checklist-count]');
        if (label) {
          label.textContent = set.size === 0 ? 'Belum ada yang dipilih' : set.size + ' dipilih';
        }
      }
    }

    $(root).on('click', '[data-action="create"]', function () {
      App.form.reset(form);
      isiChecklistSumber([]);
      if (kodePreview) {
        kodePreview.value = kodeBerikutnya;
      }
      form.dataset.mode = 'create';
      delete form.dataset.id;
      App.modal.open(modal, { title: 'Tambah Sub IKI', trigger: this });
    });

    $(root).on('click', '[data-action="edit"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) {
        return;
      }
      App.form.reset(form);
      App.form.fill(form, row);
      if (kodePreview) {
        kodePreview.value = row.kode;
      }
      isiChecklistSumber(row.sumber_sistem_ids);
      $(form).find('select').trigger('change.select2');
      form.dataset.mode = 'edit';
      form.dataset.id = row.id;
      App.modal.open(modal, { title: 'Ubah Sub IKI: ' + row.kode, trigger: this });
    });

    $(root).on('click', '[data-action="delete"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) {
        return;
      }
      App.notify.confirmDelete('Sub IKI "' + row.kode + '"').then(function (ok) {
        if (!ok) {
          return;
        }
        App.ajax.send(itemUrl(row.id), 'DELETE')
          .done(function (response) {
            App.notify.success(response.message);
            list.reload().done(function (res) {
              if (res && res.meta && res.meta.kode_berikutnya) {
                kodeBerikutnya = res.meta.kode_berikutnya;
              }
            });
          })
          .fail(function (xhr) {
            if (xhr.status === 422 || xhr.status === 404) {
              App.notify.error('Tidak dapat dihapus', App.ajax.messageFrom(xhr));
              list.reload().done(function (res) {
              if (res && res.meta && res.meta.kode_berikutnya) {
                kodeBerikutnya = res.meta.kode_berikutnya;
              }
            });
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
            list.reload().done(function (res) {
              if (res && res.meta && res.meta.kode_berikutnya) {
                kodeBerikutnya = res.meta.kode_berikutnya;
              }
            });
          });
        })
        .catch(function (xhr) {
          if (xhr && (xhr.status === 409 || xhr.status === 404)) {
            App.modal.close(modal, { force: true });
            list.reload().done(function (res) {
              if (res && res.meta && res.meta.kode_berikutnya) {
                kodeBerikutnya = res.meta.kode_berikutnya;
              }
            });
          }
        });
    });
  });
})(window.jQuery);
