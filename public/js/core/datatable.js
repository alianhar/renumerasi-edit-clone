/**
 * App.table — tabel bersama (DESIGN.md §4): DataTables (CDN, window.DataTable) client-side,
 * data diambil lewat jQuery AJAX dari endpoint JSON {success, message, data, meta}.
 *
 * Semua data pengguna yang dirender ke HTML WAJIB lewat App.table.esc() (SECURITY.md §4).
 */
(function ($) {
  'use strict';

  var App = (window.App = window.App || {});

  // Ikon Lucide (pencil, trash-2, eye) untuk tombol aksi yang dibuat JS.
  var svg = function (paths) {
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + paths + '</svg>';
  };
  var ACTIONS = {
    view: { label: 'Lihat', className: 'ds-row-action--view', icon: svg('<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>') },
    edit: { label: 'Ubah', className: 'ds-row-action--edit', icon: svg('<path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/>') },
    realisasi: { label: 'Realisasi', className: 'ds-row-action--realisasi', icon: svg('<rect width="16" height="20" x="4" y="2" rx="2"/><line x1="8" x2="16" y1="6" y2="6"/><line x1="16" x2="16" y1="14" y2="18"/><path d="M16 10h.01"/><path d="M12 10h.01"/><path d="M8 10h.01"/><path d="M12 14h.01"/><path d="M8 14h.01"/><path d="M12 18h.01"/><path d="M8 18h.01"/>') },
    simulasi: { label: 'Simulasi', className: 'ds-row-action--simulasi', icon: svg('<rect width="16" height="20" x="4" y="2" rx="2"/><line x1="8" x2="16" y1="6" y2="6"/><line x1="16" x2="16" y1="14" y2="18"/><path d="M16 10h.01"/><path d="M12 10h.01"/><path d="M8 10h.01"/><path d="M12 14h.01"/><path d="M8 14h.01"/><path d="M12 18h.01"/><path d="M8 18h.01"/>') },
    delete: { label: 'Hapus', className: 'ds-row-action--delete', icon: svg('<path d="M10 11v6"/><path d="M14 11v6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>') }
  };

  var language = {
    search: 'Cari:',
    searchPlaceholder: 'Ketik kata kunci…',
    lengthMenu: 'Tampilkan _MENU_ baris',
    info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
    infoEmpty: 'Tidak ada data',
    infoFiltered: '(disaring dari _MAX_ data)',
    zeroRecords: 'Tidak ada data yang cocok dengan pencarian.',
    emptyTable: 'Belum ada data.',
    loadingRecords: 'Memuat data…',
    processing: 'Memuat data…',
    paginate: { first: 'Pertama', last: 'Terakhir', next: 'Berikutnya', previous: 'Sebelumnya' },
    aria: { orderable: 'Urutkan kolom ini', orderableReverse: 'Urutkan terbalik' }
  };

  /** Escape teks untuk disisipkan ke HTML, termasuk di dalam atribut (tanda kutip ikut di-escape). */
  function esc(value) {
    return String(value === null || value === undefined ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  /** Renderer kolom teks yang aman (escape saat tampil, nilai asli untuk urut/cari). */
  function text(data, type) {
    return type === 'display' ? esc(data) : data;
  }

  /**
   * Tombol aksi baris berlabel teks + ikon. names: ['view', 'edit', 'delete'].
   * hrefs (opsional): { edit: '/iku/1/ubah' } -> aksi itu dirender sebagai tautan <a> ke halaman lain.
   */
  function actions(id, names, hrefs) {
    hrefs = hrefs || {};
    var html = (names || ['edit', 'delete']).map(function (name) {
      var a = ACTIONS[name];
      var isi = a.icon + '<span>' + a.label + '</span>';
      if (hrefs[name]) {
        return '<a class="ds-row-action ' + a.className + '" href="' + esc(hrefs[name]) + '">' + isi + '</a>';
      }
      return '<button type="button" class="ds-row-action ' + a.className + '" data-action="' + name + '" data-id="' + esc(id) + '">' + isi + '</button>';
    });
    return '<div class="ds-row-actions">' + html.join('') + '</div>';
  }

  /**
   * Buat tabel. options:
   *  - url: endpoint JSON data
   *  - columns: kolom DataTables (pakai App.table.text / App.table.actions untuk render)
   *  - params: objek/fungsi parameter query (filter tahun/unit, dsb.)
   *  - order: urutan awal, default [[0, 'asc']]
   *  - responsive: opsi Responsive (default true; mis. { details: false } agar tidak ada ikon segitiga/baris anak)
   * Return: { table, reload(), find(id) }.
   */
  function create(selector, options) {
    var el = typeof selector === 'string' ? document.querySelector(selector) : selector;
    var shell = el.closest('.ds-card') || el.parentElement;
    var errorBox = shell.querySelector('[data-table-error]');
    var errorText = shell.querySelector('[data-table-error-text]');
    var loadingBox = shell.querySelector('[data-table-loading]');
    var tableWrap = shell.querySelector('[data-table-wrap]');
    var rowsById = new Map();
    var hasLoaded = false;
    var recalcRafId = null;

    var table = new window.DataTable(el, {
      data: [],
      columns: options.columns,
      order: options.order || [[0, 'asc']],
      responsive: options.responsive !== undefined ? options.responsive : true,
      autoWidth: false,
      deferRender: true,
      processing: true,
      pageLength: 25,
      lengthMenu: [10, 25, 50, 100],
      language: language
    });

    function recalcNow() {
      if (!table.responsive || !table.responsive.recalc) {
        return;
      }
      table.columns.adjust();
      table.responsive.recalc();
    }

    function scheduleRecalc() {
      if (!table.responsive || !table.responsive.recalc) {
        return;
      }
      if (recalcRafId !== null) {
        window.cancelAnimationFrame(recalcRafId);
      }
      recalcRafId = window.requestAnimationFrame(function () {
        recalcRafId = null;
        recalcNow();
      });
    }

    function load(keepPage) {
      var page = table.page();
      var params = typeof options.params === 'function' ? options.params() : (options.params || {});
      if (!hasLoaded && loadingBox) {
        loadingBox.hidden = false;
      }
      if (errorBox) {
        errorBox.hidden = true;
      }
      if (hasLoaded) {
        table.processing(true);
      }

      return $.ajax({ url: options.url, method: 'GET', dataType: 'json', data: params, globalError: false })
        .done(function (response) {
          var rows = response.data || [];
          var wasLoaded = hasLoaded;
          rowsById = new Map(rows.map(function (row) {
            return [String(row.id), row];
          }));

          var pageLen = table.page.len();
          var maxPage = pageLen > 0 ? Math.max(0, Math.ceil(rows.length / pageLen) - 1) : 0;
          var targetPage = keepPage ? Math.min(page, maxPage) : 0;

          table.clear().rows.add(rows);
          if (keepPage) {
            table.draw(false);
            if (table.page() !== targetPage && targetPage < table.page.info().pages) {
              table.page(targetPage).draw('page');
            }
          } else {
            table.draw(true);
          }

          hasLoaded = true;
          if (loadingBox) {
            loadingBox.hidden = true;
          }
          if (tableWrap) {
            tableWrap.hidden = false;
          }

          // Pada tampilan pertama, hitung ulang kolom sebelum browser melukis agar tabel tidak melompat.
          if (!wasLoaded) {
            recalcNow();
          } else {
            scheduleRecalc();
          }

          if (errorBox) {
            errorBox.hidden = true;
          }
          if (response.meta && response.meta.terpotong) {
            App.notify.success('Data sangat banyak; hanya sebagian ditampilkan. Persempit filter.');
          }
        })
        .fail(function (xhr) {
          if (loadingBox) {
            loadingBox.hidden = true;
          }
          if (errorText) {
            errorText.textContent = App.ajax.messageFrom(xhr, 'Data gagal dimuat. Periksa koneksi lalu coba lagi.');
          }
          if (errorBox) {
            errorBox.hidden = false;
          }
        })
        .always(function () {
          table.processing(false);
        });
    }

    var retry = errorBox && errorBox.querySelector('[data-table-retry]');
    if (retry) {
      retry.addEventListener('click', function () {
        load(hasLoaded);
      });
    }

    load(false);

    return {
      table: table,
      reload: function () {
        return load(true);
      },
      find: function (id) {
        return rowsById.get(String(id));
      }
    };
  }

  App.table = { create: create, esc: esc, text: text, actions: actions };
})(window.jQuery);
