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

    var esc = function (str) {
      return String(str == null ? '' : str)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    };

    var list = App.table.create('#tabel-unor', {
      url: urls.urlData,
      columns: [
        { data: 'kode', type: 'string', className: 'font-mono dt-body-left dt-head-left whitespace-nowrap', render: App.table.text, responsivePriority: 2 },
        { data: 'nama', type: 'string', render: App.table.text, responsivePriority: 1 },
        {
          data: 'jenis_unor',
          type: 'string',
          className: 'whitespace-nowrap',
          responsivePriority: 3,
          render: function (v, type, row) {
            if (type !== 'display') { return 'Lv. ' + row.level + ' ' + v; }
            return '<span class="px-2.5 py-0.5 rounded bg-primary-container text-on-primary-container font-mono text-body-sm font-semibold">Lv. ' + esc(row.level) + '</span> ' + esc(v);
          }
        },
        { data: 'parent_nama', type: 'string', render: App.table.text, responsivePriority: 5 },
        { data: 'jumlah_pegawai', className: 'font-mono dt-body-left dt-head-left whitespace-nowrap', responsivePriority: 4, render: function (n) { return n + ' Peg'; } },
        { data: 'id', orderable: false, searchable: false, className: 'whitespace-nowrap', responsivePriority: 2, render: function (id) { return App.table.actions(id, ['edit', 'delete']); } }
      ]
    });

    $(root).on('click', '[data-action="create"]', function () {
      App.form.reset(form);
      form.dataset.mode = 'create';
      delete form.dataset.id;
      App.modal.open(modal, { title: 'Tambah UNOR', trigger: this });
    });

    $(root).on('click', '[data-action="edit"]', function () {
      var row = list.find(this.dataset.id);
      if (!row) { return; }
      App.form.reset(form);
      App.form.fill(form, row);
      form.dataset.mode = 'edit';
      form.dataset.id = row.id;
      App.modal.open(modal, { title: 'Ubah UNOR: ' + row.kode, trigger: this });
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
