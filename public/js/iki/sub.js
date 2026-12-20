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
        { data: 'kode', responsivePriority: 1, className: 'font-mono dt-body-center whitespace-nowrap', render: App.table.text },
        { data: 'klaster', responsivePriority: 2, className: 'min-w-[14rem]', render: App.table.text },
        {
          data: 'bobot',
          responsivePriority: 3,
          className: 'ds-num dt-body-center whitespace-nowrap',
          render: function (v, type) {
            return type === 'display' ? esc(App.format.persen(v)) : Number(v || 0);
          }
        },
        {
          data: 'sifat_komponen',
          responsivePriority: 5,
          className: 'dt-body-center whitespace-nowrap',
          render: function (val, type) {
            if (type !== 'display') {
              return val || '';
            }
            return val
              ? App.table.badge(val, 'primary')
              : '<span class="font-body text-body-sm text-on-surface-variant">–</span>';
          }
        },
        {
          data: 'jumlah_tier',
          responsivePriority: 4,
          className: 'dt-body-center whitespace-nowrap',
          render: function (n, type) {
            if (type !== 'display') {
              return Number(n || 0);
            }
            return Number(n) > 0
              ? App.table.badge(n + ' Tingkat', 'primary')
              : App.table.badge('Langsung', 'neutral');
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

    function skorBerbedaDariMax(skorVal, maxVal) {
      var skorBaku = App.format.parseInput(skorVal);
      if (skorBaku === '') {
        return false;
      }
      var maxBaku = App.format.parseInput(maxVal);
      if (maxBaku === '') {
        return true;
      }
      if (!isNaN(Number(skorBaku)) && !isNaN(Number(maxBaku))) {
        return Number(skorBaku) !== Number(maxBaku);
      }
      return skorBaku !== maxBaku;
    }

    function resetStatusSkorManual() {
      [1, 2, 3].forEach(function (n) {
        var skorEl = form.querySelector('[name="skor_pengukuran_' + n + '"]');
        if (skorEl) {
          delete skorEl.dataset.manual;
        }
      });
    }

    function tandaiSkorManualSaatEdit() {
      [1, 2, 3].forEach(function (n) {
        var maxEl = form.querySelector('[name="nilai_pengukuran_' + n + '_max"]');
        var skorEl = form.querySelector('[name="skor_pengukuran_' + n + '"]');
        if (!maxEl || !skorEl) {
          return;
        }
        if (skorBerbedaDariMax(skorEl.value, maxEl.value)) {
          skorEl.dataset.manual = '1';
        } else {
          delete skorEl.dataset.manual;
        }
      });
    }

    // Auto-fill Skor (%) dari Nilai maks per tingkat; tetap bisa diubah manual.
    [1, 2, 3].forEach(function (n) {
      var maxEl = form.querySelector('[name="nilai_pengukuran_' + n + '_max"]');
      var skorEl = form.querySelector('[name="skor_pengukuran_' + n + '"]');
      if (!maxEl || !skorEl) {
        return;
      }

      $(maxEl).on('input', function () {
        if (skorEl.dataset.manual !== '1') {
          skorEl.value = maxEl.value;
        }
      });

      $(maxEl).on('blur', function () {
        if (skorEl.dataset.manual !== '1') {
          var baku = App.format.parseInput(maxEl.value);
          skorEl.value = (baku !== '' && !isNaN(Number(baku)))
            ? App.format.fromRaw(baku)
            : maxEl.value;
        }
      });

      $(skorEl).on('input', function () {
        if (this.value.trim() !== '') {
          this.dataset.manual = '1';
        } else {
          delete this.dataset.manual;
        }
      });
    });

    $(root).on('click', '[data-action="create"]', function () {
      App.form.reset(form);
      resetStatusSkorManual();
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
      resetStatusSkorManual();
      App.form.fill(form, row);
      tandaiSkorManualSaatEdit();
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
