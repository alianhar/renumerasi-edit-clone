(function ($) {
  'use strict';

  $(function () {
    var App = window.App;
    var root = document.querySelector('[data-profil-preview-page]');
    if (!root) {
      return;
    }

    var urls = root.dataset;
    var modalTree = document.getElementById('modal-unor-tree');
    var chartEl = document.getElementById('profil-unor-chart');
    var modalRj = document.getElementById('modal-rj');
    var formRj = modalRj ? modalRj.querySelector('[data-form-rj]') : null;
    var modalRp = document.getElementById('modal-rp');
    var formRp = modalRp ? modalRp.querySelector('[data-form-rp]') : null;
    var chartLoaded = false;

    var esc = function (str) {
      return String(str == null ? '' : str)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    };

    $(root).on('click', '[data-tab-btn]', function () {
      var target = this.dataset.tabBtn;
      $(root).find('[data-tab-btn]').each(function () {
        var aktif = this.dataset.tabBtn === target;
        this.setAttribute('aria-selected', aktif ? 'true' : 'false');
        $(this)
          .toggleClass('border-primary text-primary font-semibold', aktif)
          .toggleClass('border-transparent text-on-surface-variant', !aktif);
      });
      $(root).find('[data-tab-panel]').each(function () {
        $(this).toggleClass('hidden', this.dataset.tabPanel !== target);
      });
    });

    $(root).on('click', '[data-action="open-tree"]', function () {
      App.modal.open(modalTree, { title: 'Struktur Unit Organisasi (UNOR)', trigger: this });
      if (chartLoaded || !chartEl || typeof window.ApexTree !== 'function') {
        return;
      }
      window.setTimeout(function () {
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
            edgeColorHover: '#4F46E5',
            nodeTemplate: function (d) {
              var border = d.level <= 2 ? '#4F46E5' : '#CBD5E1';
              return '<div style="height:100%;padding:10px 12px;border:2px solid ' + border + ';border-radius:10px;display:flex;flex-direction:column;justify-content:space-between;font-family:Inter,sans-serif;box-sizing:border-box;">'
                + '<div style="display:flex;justify-content:space-between;gap:6px;"><span style="font-size:11px;font-weight:700;color:#4F46E5;text-transform:uppercase;">' + esc(d.jenis_unor) + ' (Lv.' + esc(d.level) + ')</span><span style="font-size:11px;font-family:JetBrains Mono,monospace;color:#475569;">' + esc(d.kode) + '</span></div>'
                + '<div style="font-size:13px;font-weight:700;color:#0F172A;line-height:1.3;">' + esc(d.nama) + '</div>'
                + '<div style="font-size:11px;color:#475569;text-align:right;"><b>' + esc(d.jumlah_pegawai) + ' Pegawai</b></div>'
                + '</div>';
            }
          });
          tree.render(res.data);
          chartLoaded = true;
        });
      }, 60);
    });

    $(root).on('click', '[data-action="open-rj"]', function () {
      if (modalRj && formRj) {
        App.form.reset(formRj);
        App.modal.open(modalRj, { title: 'Tambah Riwayat Jabatan', trigger: this });
      }
    });

    $(root).on('click', '[data-action="open-rp"]', function () {
      if (modalRp && formRp) {
        App.form.reset(formRp);
        App.modal.open(modalRp, { title: 'Tambah Riwayat Pangkat & Golongan', trigger: this });
      }
    });

    if (formRj) {
      $(formRj).on('submit', function (event) {
        event.preventDefault();
        App.form.submit(formRj, { url: urls.urlRjStore, method: 'POST' }).then(function (res) {
          return App.modal.close(modalRj, { force: true }).then(function () {
            App.notify.success(res.message);
            window.location.reload();
          });
        });
      });
    }

    if (formRp) {
      $(formRp).on('submit', function (event) {
        event.preventDefault();
        App.form.submit(formRp, { url: urls.urlRpStore, method: 'POST' }).then(function (res) {
          return App.modal.close(modalRp, { force: true }).then(function () {
            App.notify.success(res.message);
            window.location.reload();
          });
        });
      });
    }

    $(root).on('click', '[data-del-rj]', function () {
      var url = urls.urlRjDelete.replace('__RID__', encodeURIComponent(this.dataset.delRj));
      App.notify.confirmDelete('riwayat jabatan ini').then(function (ok) {
        if (!ok) { return; }
        App.ajax.send(url, 'DELETE').done(function (res) { App.notify.success(res.message); window.location.reload(); });
      });
    });

    $(root).on('click', '[data-del-rp]', function () {
      var url = urls.urlRpDelete.replace('__RID__', encodeURIComponent(this.dataset.delRp));
      App.notify.confirmDelete('riwayat pangkat/golongan ini').then(function (ok) {
        if (!ok) { return; }
        App.ajax.send(url, 'DELETE').done(function (res) { App.notify.success(res.message); window.location.reload(); });
      });
    });
  });
})(window.jQuery);
