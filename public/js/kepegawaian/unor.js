(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-unor-page]');
    if (!root) {
      return;
    }

    var urls = root.dataset;
    var itemUrl = function (id) { return urls.urlItem.replace('__ID__', encodeURIComponent(id)); };
    var modal = document.getElementById('modal-unor');
    var form = modal.querySelector('[data-form-unor]');
    var modalTree = document.getElementById('modal-unor-tree');
    var chartEl = document.getElementById('unor-org-chart');
    var inputLevel = form.elements.level;
    var selectParent = form.elements.parent_id;
    var opsiParent = Array.prototype.map.call(selectParent.options, function (opt) {
      return opt.value ? {
        value: opt.value,
        text: opt.textContent.trim(),
        level: Number(opt.getAttribute('data-level'))
      } : null;
    }).filter(Boolean);

    function isiOpsiParent(terpilih) {
      var level = Number(inputLevel.value || 0);
      var levelInduk = level > 1 ? level - 1 : 0;
      var $select = $(selectParent);
      var modeTerpilih = terpilih !== undefined && terpilih !== null ? terpilih : (selectParent.value || '');

      if ($select.data('select2')) {
        $select.select2('destroy');
      }

      selectParent.replaceChildren(new Option(
        level <= 1 ? '— Tidak ada (Akar) —' : '— Tanpa UNOR induk —',
        ''
      ));
      if (levelInduk > 0) {
        opsiParent.forEach(function (opsi) {
          if (opsi.level === levelInduk) {
            selectParent.add(new Option(opsi.text, opsi.value));
          }
        });
      }

      var adaTerpilih = Array.prototype.some.call(selectParent.options, function (opt) {
        return opt.value === modeTerpilih;
      });
      selectParent.value = adaTerpilih ? modeTerpilih : '';

      if (window.App && App.select && App.select.init) {
        App.select.init(selectParent);
      }
      $select.trigger('change.select2');
    }

    var esc = function (str) {
      return String(str == null ? '' : str)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    };

    var list = App.table.create('#tabel-unor', {
      url: urls.urlData,
      columns: [
        { data: 'kode', type: 'string', className: 'font-mono dt-body-center whitespace-nowrap', render: App.table.text, responsivePriority: 2 },
        { data: 'nama', type: 'string', render: App.table.text, responsivePriority: 1 },
        {
          data: 'jenis_unor',
          type: 'string',
          className: 'dt-body-center whitespace-nowrap',
          responsivePriority: 3,
          render: function (v, type, row) {
            if (type !== 'display') { return 'Lv. ' + row.level + ' ' + v; }
            return App.table.badge('Lv. ' + row.level, 'primary', 'font-mono') + ' ' + esc(v);
          }
        },
        { data: 'parent_nama', type: 'string', render: App.table.text, responsivePriority: 5 },
        { data: 'jumlah_pegawai', className: 'font-mono dt-body-center whitespace-nowrap', responsivePriority: 4, render: function (n) { return n + ' Peg'; } },
        { data: 'id', orderable: false, searchable: false, className: 'dt-body-center whitespace-nowrap', responsivePriority: 2, render: function (id) { return App.table.actions(id, ['edit', 'delete']); } }
      ]
    });

    $(root).on('click', '[data-action="create"]', function () {
      App.form.reset(form);
      form.dataset.mode = 'create';
      delete form.dataset.id;
      isiOpsiParent('');
      App.modal.open(modal, { title: 'Tambah UNOR', trigger: this });
    });

    $(root).on('click', '[data-action="edit"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) { return; }
      App.form.reset(form);
      App.form.fill(form, row);
      form.dataset.mode = 'edit';
      form.dataset.id = row.id;
      isiOpsiParent(row.parent_id || '');
      App.modal.open(modal, { title: 'Ubah UNOR: ' + row.kode, trigger: this });
    });

    $(inputLevel).on('input change', function () {
      isiOpsiParent('');
    });

    $(root).on('click', '[data-action="delete"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) { return; }
      App.notify.confirmDelete('UNOR "' + row.nama + '"').then(function (ok) {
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
            window.location.reload();
          });
        });
    });

    $(root).on('click', '[data-action="open-tree"]', function () {
      App.modal.open(modalTree, { title: 'Bagan Struktur Organisasi (UNOR)', trigger: this });
      window.setTimeout(function () {
        if (!chartEl || typeof window.ApexTree !== 'function') { return; }
        App.ajax.send(urls.urlTree, 'GET').done(function (res) {
          if (!res || !res.data) {
            chartEl.innerHTML = '<p class="text-body-md text-on-surface-variant p-4">Belum ada data UNOR.</p>';
            return;
          }
          chartEl.innerHTML = '';
          var tree = new window.ApexTree(chartEl, {
            contentKey: 'data',
            width: chartEl.clientWidth || 860,
            height: 520,
            nodeWidth: 265,
            nodeHeight: 118,
            childrenSpacing: 46,
            siblingSpacing: 22,
            direction: 'top',
            enableExpandCollapse: true,
            enableToolbar: true,
            borderRadius: '10px',
            borderWidth: 2,
            borderColor: '#CBD5E1',
            edgeColor: '#94A3B8',
            edgeColorHover: '#1B4332',
            nodeTemplate: function (d) {
              var border = d.level <= 2 ? '#1B4332' : '#CBD5E1';
              return '<div style="height:100%;padding:10px 12px;border:2px solid ' + border + ';border-radius:10px;display:flex;flex-direction:column;justify-content:space-between;font-family:Inter,sans-serif;box-sizing:border-box;">'
                + '<div style="display:flex;justify-content:space-between;gap:6px;"><span style="font-size:11px;font-weight:700;color:#1B4332;text-transform:uppercase;">' + esc(d.jenis_unor) + ' (Lv.' + esc(d.level) + ')</span><span style="font-size:11px;font-family:JetBrains Mono,monospace;color:#475569;">' + esc(d.kode) + '</span></div>'
                + '<div style="font-size:13px;font-weight:700;color:#0F172A;line-height:1.3;">' + esc(d.nama) + '</div>'
                + '<div style="font-size:11px;color:#475569;text-align:right;"><b>' + esc(d.jumlah_pegawai) + ' Pegawai</b></div>'
                + '</div>';
            }
          });
          tree.render(res.data);
        });
      }, 60);
    });
  });
})(window.jQuery);
