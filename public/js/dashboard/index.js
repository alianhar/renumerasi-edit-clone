/**
 * SIMORRIS UIN SU Medan — Application Script
 * 1. Connects Tailwind utility classes directly to CSS Design System tokens in styles.css
 * 2. Handles SPA Hash Routing & Page-Specific Interactive Modules
 */

/* ==========================================================================
   1. Tailwind Bridge to CSS Design System Tokens
   ========================================================================== */
globalThis.tailwind = globalThis.tailwind || {};
globalThis.tailwind.config = {
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        'primary': 'rgb(var(--color-primary-rgb) / <alpha-value>)',
        'on-primary': 'rgb(var(--color-on-primary-rgb) / <alpha-value>)',
        'primary-container': 'rgb(var(--color-primary-container-rgb) / <alpha-value>)',
        'on-primary-container': 'rgb(var(--color-on-primary-container-rgb) / <alpha-value>)',
        'secondary': 'rgb(var(--color-secondary-rgb) / <alpha-value>)',
        'on-secondary': 'rgb(var(--color-on-secondary-rgb) / <alpha-value>)',
        'secondary-container': 'rgb(var(--color-secondary-container-rgb) / <alpha-value>)',
        'on-secondary-container': 'rgb(var(--color-on-secondary-container-rgb) / <alpha-value>)',
        'tertiary': 'rgb(var(--color-tertiary-rgb) / <alpha-value>)',
        'on-tertiary': 'rgb(var(--color-on-tertiary-rgb) / <alpha-value>)',
        'tertiary-container': 'rgb(var(--color-tertiary-container-rgb) / <alpha-value>)',
        'on-tertiary-container': 'rgb(var(--color-on-tertiary-container-rgb) / <alpha-value>)',
        'success': 'rgb(var(--color-success-rgb) / <alpha-value>)',
        'on-success': 'rgb(var(--color-on-success-rgb) / <alpha-value>)',
        'success-container': 'rgb(var(--color-success-container-rgb) / <alpha-value>)',
        'on-success-container': 'rgb(var(--color-on-success-container-rgb) / <alpha-value>)',
        'warning': 'rgb(var(--color-warning-rgb) / <alpha-value>)',
        'on-warning': 'rgb(var(--color-on-warning-rgb) / <alpha-value>)',
        'warning-container': 'rgb(var(--color-warning-container-rgb) / <alpha-value>)',
        'on-warning-container': 'rgb(var(--color-on-warning-container-rgb) / <alpha-value>)',
        'error': 'rgb(var(--color-error-rgb) / <alpha-value>)',
        'on-error': 'rgb(var(--color-on-error-rgb) / <alpha-value>)',
        'error-container': 'rgb(var(--color-error-container-rgb) / <alpha-value>)',
        'on-error-container': 'rgb(var(--color-on-error-container-rgb) / <alpha-value>)',
        'background': 'rgb(var(--color-background-rgb) / <alpha-value>)',
        'on-background': 'rgb(var(--color-on-background-rgb) / <alpha-value>)',
        'surface': 'rgb(var(--color-surface-rgb) / <alpha-value>)',
        'surface-dim': 'rgb(var(--color-surface-dim-rgb) / <alpha-value>)',
        'surface-bright': 'rgb(var(--color-surface-bright-rgb) / <alpha-value>)',
        'surface-container-lowest': 'rgb(var(--color-surface-container-lowest-rgb) / <alpha-value>)',
        'surface-container-low': 'rgb(var(--color-surface-container-low-rgb) / <alpha-value>)',
        'surface-container': 'rgb(var(--color-surface-container-rgb) / <alpha-value>)',
        'surface-container-high': 'rgb(var(--color-surface-container-high-rgb) / <alpha-value>)',
        'surface-container-highest': 'rgb(var(--color-surface-container-highest-rgb) / <alpha-value>)',
        'on-surface': 'rgb(var(--color-on-surface-rgb) / <alpha-value>)',
        'surface-variant': 'rgb(var(--color-surface-variant-rgb) / <alpha-value>)',
        'on-surface-variant': 'rgb(var(--color-on-surface-variant-rgb) / <alpha-value>)',
        'outline': 'rgb(var(--color-outline-rgb) / <alpha-value>)',
        'outline-variant': 'rgb(var(--color-outline-variant-rgb) / <alpha-value>)',
        'inverse-surface': 'rgb(var(--color-inverse-surface-rgb) / <alpha-value>)',
        'inverse-on-surface': 'rgb(var(--color-inverse-on-surface-rgb) / <alpha-value>)',
        'inverse-primary': 'rgb(var(--color-inverse-primary-rgb) / <alpha-value>)',
      },
      borderRadius: {
        'sm': 'var(--radius-sm)',
        'DEFAULT': 'var(--radius-default)',
        'md': 'var(--radius-md)',
        'lg': 'var(--radius-lg)',
        'xl': 'var(--radius-xl)',
        'full': 'var(--radius-full)',
      },
      spacing: {
        'gutter-xs': 'var(--space-gutter-xs)',
        'gutter-sm': 'var(--space-gutter-sm)',
        'gutter-md': 'var(--space-gutter-md)',
        'gutter-lg': 'var(--space-gutter-lg)',
        'gutter-xl': 'var(--space-gutter-xl)',
        'section': 'var(--space-section)',
        'page-margin': 'var(--space-page-margin)',
      },
      fontFamily: {
        'display': ['var(--font-display)'],
        'headline': ['var(--font-headline)'],
        'title': ['var(--font-title)'],
        'body': ['var(--font-body)'],
        'label': ['var(--font-label)'],
        'mono': ['var(--font-mono)'],
      },
      fontSize: {
        'display-lg': ['var(--text-display-lg)', { lineHeight: '44px', letterSpacing: '-0.5px', fontWeight: '700' }],
        'display-lg-mobile': ['var(--text-display-lg-mobile)', { lineHeight: '36px', letterSpacing: '-0.25px', fontWeight: '700' }],
        'headline-lg': ['var(--text-headline-lg)', { lineHeight: '32px', letterSpacing: '-0.25px', fontWeight: '700' }],
        'headline-md': ['var(--text-headline-md)', { lineHeight: '28px', letterSpacing: '-0.15px', fontWeight: '600' }],
        'title-lg': ['var(--text-title-lg)', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '600' }],
        'title-md': ['var(--text-title-md)', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '600' }],
        'body-lg': ['var(--text-body-lg)', { lineHeight: '22px', letterSpacing: '0px', fontWeight: '400' }],
        'body-md': ['var(--text-body-md)', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '400' }],
        'body-sm': ['var(--text-body-sm)', { lineHeight: '18px', letterSpacing: '0px', fontWeight: '400' }],
        'label-lg': ['var(--text-label-lg)', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '500' }],
        'label-md': ['var(--text-label-md)', { lineHeight: '16px', letterSpacing: '0.1px', fontWeight: '500' }],
        'label-sm': ['var(--text-label-sm)', { lineHeight: '14px', letterSpacing: '0.2px', fontWeight: '600' }],
        'mono-md': ['var(--text-mono-md)', { lineHeight: '18px', letterSpacing: '0px', fontWeight: '500' }],
        'mono-sm': ['var(--text-mono-sm)', { lineHeight: '16px', letterSpacing: '0px', fontWeight: '500' }],
      },
      transitionDuration: {
        'state-change': 'var(--duration-state-change)',
        'surface-enter': 'var(--duration-surface-enter)',
        'surface-exit': 'var(--duration-surface-exit)',
      },
      transitionDelay: {
        'state-change': '0ms',
        'surface-enter': '0ms',
        'surface-exit': '0ms',
      },
      transitionTimingFunction: {
        'state-change': 'var(--ease-state-change)',
        'surface-enter': 'var(--ease-surface-enter)',
        'surface-exit': 'var(--ease-surface-exit)',
      },
    },
  },
};

/* ==========================================================================
   2. Application Bootstrap (SPA Router + Interactive Modules)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
  var PAGE_META = {
    'dashboard': { title: 'Dashboard & Profil Pegawai — SIMORRIS UIN SU Medan', placeholder: 'Cari NIP, SKP, IKU...' },
    'data-atasan': { title: 'Data Atasan — SIMORRIS UIN SU Medan', placeholder: 'Cari NIP, SKP, IKU...' },
    'pegawai-satuan-kerja': { title: 'List Pegawai Satuan Kerja — SIMORRIS UIN SU Medan', placeholder: 'Cari NIP, nama, atau unit kerja...' },
    'tambah-entry-skp': { title: 'Tambah dan Entry SKP — SIMORRIS UIN SU Medan', placeholder: 'Cari NIP, SKP, IKU...' },
    'realisasi-skp': { title: 'Realisasi SKP — SIMORRIS UIN SU Medan', placeholder: 'Cari RHK, kode IKU...' },
    'penilaian-skp': { title: 'Penilaian SKP — SIMORRIS UIN SU Medan', placeholder: 'Cari RHK atau kode IKU...' },
    'katalog-pekerjaan-iku': { title: 'Katalog Pekerjaan IKU — SIMORRIS UIN SU Medan', placeholder: 'Cari IKU, PIC, atau unit...' },
    'daftar-iki-dosen': { title: 'Daftar IKI Dosen — SIMORRIS UIN SU Medan', placeholder: 'Cari IKI, IKU, atau sistem...' },
    'lampiran-40-iku': { title: 'Lampiran 40 IKU — SIMORRIS UIN SU Medan', placeholder: 'Cari IKU.UINSU.01–40...' },
  };
  var DEFAULT_PAGE = 'dashboard';
  var currentPage = DEFAULT_PAGE;

  // --- Sidebar & Mobile Drawer ---
  var sidebar = document.getElementById('app-sidebar');
  var toggle = document.getElementById('sidebar-toggle');
  var mobileOpen = document.getElementById('mobile-open');
  var mobileClose = document.getElementById('mobile-close');
  var backdrop = document.getElementById('mobile-backdrop');
  var labels = document.querySelectorAll('.sidebar-label');
  var collapsed = false;

  if (toggle && sidebar) {
    toggle.addEventListener('click', function () {
      collapsed = !collapsed;
      sidebar.classList.toggle('w-72', !collapsed);
      sidebar.classList.toggle('w-20', collapsed);
      labels.forEach(function (el) { el.classList.toggle('hidden', collapsed); });
    });
  }

  function setMobileDrawer(open) {
    if (!sidebar || !backdrop) return;
    if (open) {
      sidebar.classList.remove('-translate-x-full');
      backdrop.removeAttribute('hidden');
    } else {
      sidebar.classList.add('-translate-x-full');
      backdrop.setAttribute('hidden', '');
    }
  }
  if (mobileOpen) mobileOpen.addEventListener('click', function () { setMobileDrawer(true); });
  if (mobileClose) mobileClose.addEventListener('click', function () { setMobileDrawer(false); });
  if (backdrop) backdrop.addEventListener('click', function () { setMobileDrawer(false); });

  // --- Period Switcher ---
  var yearPills = document.querySelectorAll('.year-pill');
  var periodText = document.getElementById('period-status-text');
  yearPills.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var yr = btn.getAttribute('data-year');
      yearPills.forEach(function (p) {
        p.classList.remove('bg-primary', 'text-on-primary');
        p.classList.add('text-on-surface-variant');
      });
      btn.classList.add('bg-primary', 'text-on-primary');
      btn.classList.remove('text-on-surface-variant');
      if (periodText) periodText.textContent = 'Periode: ' + yr;
    });
  });

  // --- SPA Hash Router ---
  var pageViews = document.querySelectorAll('[data-page]');
  var navLinks = document.querySelectorAll('[data-nav]');
  var appSearch = document.getElementById('app-search');
  var headerCta = document.getElementById('header-cta');
  var headerCtaLabel = document.getElementById('header-cta-label');
  var ikuDrawer = document.getElementById('iku-drawer');

  var ACTIVE_NAV_CLASSES = ['bg-primary-container', 'text-primary'];
  var INACTIVE_NAV_CLASSES = ['text-on-surface-variant', 'hover:bg-surface-container-low', 'hover:text-on-surface'];

  function navigateTo(slug, pushHash) {
    if (!PAGE_META[slug]) slug = DEFAULT_PAGE;

    // Only switch views when the requested page exists in this document.
    // The Laravel dashboard ships without the other SPA pages, so unknown
    // hashes (e.g. sidebar links) must keep the dashboard visible.
    var hasPageView = false;
    pageViews.forEach(function (sec) {
      if (sec.getAttribute('data-page') === slug) hasPageView = true;
    });
    var resolvedSlug = hasPageView ? slug : DEFAULT_PAGE;
    currentPage = resolvedSlug;

    pageViews.forEach(function (sec) {
      if (sec.getAttribute('data-page') === resolvedSlug) {
        sec.removeAttribute('hidden');
      } else {
        sec.setAttribute('hidden', '');
      }
    });

    navLinks.forEach(function (link) {
      var isCurrent = link.getAttribute('data-nav') === resolvedSlug;
      if (isCurrent) {
        link.setAttribute('aria-current', 'page');
        ACTIVE_NAV_CLASSES.forEach(function (c) { link.classList.add(c); });
        INACTIVE_NAV_CLASSES.forEach(function (c) { link.classList.remove(c); });
      } else {
        link.removeAttribute('aria-current');
        ACTIVE_NAV_CLASSES.forEach(function (c) { link.classList.remove(c); });
        INACTIVE_NAV_CLASSES.forEach(function (c) { link.classList.add(c); });
      }
    });

    document.title = PAGE_META[resolvedSlug].title;
    if (appSearch) {
      appSearch.placeholder = PAGE_META[resolvedSlug].placeholder;
      appSearch.value = '';
      dispatchPageSearch('');
    }
    if (headerCtaLabel) {
      headerCtaLabel.textContent = resolvedSlug === 'tambah-entry-skp' ? 'Tambah RHK' : 'Tambah SKP';
    }
    if (ikuDrawer && resolvedSlug !== 'lampiran-40-iku') {
      ikuDrawer.setAttribute('hidden', '');
    }

    setMobileDrawer(false);
    if (pushHash && window.location.hash !== '#' + resolvedSlug) {
      window.location.hash = '#' + resolvedSlug;
    }
    window.scrollTo({ top: 0, behavior: 'instant' });
  }

  if (headerCta) {
    headerCta.addEventListener('click', function (e) {
      if (currentPage === 'tambah-entry-skp') {
        e.preventDefault();
        var formEl = document.getElementById('form-entry-rhk');
        if (formEl) formEl.scrollIntoView({ behavior: 'smooth' });
        var inputRhkEl = document.getElementById('input-rhk');
        if (inputRhkEl) inputRhkEl.focus();
      }
    });
  }

  window.addEventListener('hashchange', function () {
    var hash = window.location.hash.replace(/^#/, '');
    if (PAGE_META[hash]) {
      navigateTo(hash, false);
    }
  });

  // Keyboard shortcuts (Ctrl+K / Escape)
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      e.preventDefault();
      if (appSearch) {
        appSearch.focus();
        appSearch.select();
      }
    }
    if (e.key === 'Escape' && ikuDrawer && !ikuDrawer.hasAttribute('hidden')) {
      ikuDrawer.setAttribute('hidden', '');
    }
  });

  // --- Dashboard: Profile Tabs & Chart Mode ---
  var tabs = document.querySelectorAll('.profile-tab');
  var panels = document.querySelectorAll('.profile-panel');
  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      var target = tab.getAttribute('aria-controls');
      tabs.forEach(function (t) {
        t.setAttribute('aria-selected', 'false');
        t.classList.remove('border-primary', 'text-primary');
        t.classList.add('border-transparent', 'text-on-surface-variant');
      });
      tab.setAttribute('aria-selected', 'true');
      tab.classList.add('border-primary', 'text-primary');
      tab.classList.remove('border-transparent', 'text-on-surface-variant');
      panels.forEach(function (p) {
        if (p.id === target) p.removeAttribute('hidden');
        else p.setAttribute('hidden', '');
      });
    });
  });

  var chartBtns = document.querySelectorAll('.chart-mode-btn');
  var chartBulanan = document.getElementById('chart-bulanan');
  var chartTriwulan = document.getElementById('chart-triwulan');
  chartBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var mode = btn.getAttribute('data-chart-mode');
      chartBtns.forEach(function (b) {
        b.classList.remove('bg-surface-container-lowest', 'text-on-surface', 'shadow-sm');
        b.classList.add('text-on-surface-variant');
      });
      btn.classList.add('bg-surface-container-lowest', 'text-on-surface', 'shadow-sm');
      btn.classList.remove('text-on-surface-variant');
      if (chartBulanan && chartTriwulan) {
        if (mode === 'triwulan') {
          chartBulanan.setAttribute('hidden', '');
          chartTriwulan.removeAttribute('hidden');
        } else {
          chartTriwulan.setAttribute('hidden', '');
          chartBulanan.removeAttribute('hidden');
        }
      }
    });
  });

  // --- Pegawai Satuan Kerja: Filter & Search ---
  var dirFilterBtns = document.querySelectorAll('.dir-filter');
  var pegawaiRows = document.querySelectorAll('.pegawai-row');
  var pegawaiSearch = document.getElementById('pegawai-search');
  var activePegawaiFilter = 'all';

  function applyPegawaiFilter(externalQ) {
    var q = (typeof externalQ === 'string' ? externalQ : (pegawaiSearch && pegawaiSearch.value || '')).toLowerCase().trim();
    pegawaiRows.forEach(function (r) {
      var roleOk = activePegawaiFilter === 'all' || r.getAttribute('data-role') === activePegawaiFilter;
      var textOk = !q || r.textContent.toLowerCase().indexOf(q) !== -1;
      r.classList.toggle('hidden', !(roleOk && textOk));
    });
  }

  dirFilterBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      activePegawaiFilter = btn.getAttribute('data-filter');
      dirFilterBtns.forEach(function (b) {
        b.classList.remove('bg-primary', 'text-on-primary');
        b.classList.add('bg-surface-container-low', 'text-on-surface-variant');
      });
      btn.classList.add('bg-primary', 'text-on-primary');
      btn.classList.remove('bg-surface-container-low', 'text-on-surface-variant');
      applyPegawaiFilter();
    });
  });
  if (pegawaiSearch) pegawaiSearch.addEventListener('input', function () { applyPegawaiFilter(); });

  // --- Tambah & Entry SKP: Form & Live Summary ---
  var selectedJenis = 'Utama';
  var selectedAspek = 'Kuantitas';
  var jenisCards = document.querySelectorAll('.jenis-card');
  var aspekCards = document.querySelectorAll('.aspek-card');
  var inputIku = document.getElementById('input-iku');
  var inputTarget = document.getElementById('input-target');
  var inputRhk = document.getElementById('input-rhk');
  var inputIki = document.getElementById('input-iki');

  function updateSummary() {
    var sJenis = document.getElementById('summary-jenis');
    var sAspek = document.getElementById('summary-aspek');
    var sIku = document.getElementById('summary-iku');
    var sTarget = document.getElementById('summary-target');
    var sRhk = document.getElementById('summary-rhk');
    if (sJenis) sJenis.textContent = selectedJenis;
    if (sAspek) sAspek.textContent = selectedAspek;
    if (sIku) sIku.textContent = inputIku ? inputIku.value : '';
    if (sTarget) sTarget.textContent = inputTarget && inputTarget.value ? inputTarget.value : '-';
    if (sRhk) sRhk.textContent = inputRhk && inputRhk.value ? inputRhk.value : '-';
  }

  jenisCards.forEach(function (card) {
    card.addEventListener('click', function () {
      selectedJenis = card.getAttribute('data-jenis');
      jenisCards.forEach(function (c) {
        c.classList.remove('border-2', 'border-primary', 'bg-primary-container/40');
        c.classList.add('border', 'border-outline-variant', 'bg-surface');
      });
      card.classList.add('border-2', 'border-primary', 'bg-primary-container/40');
      card.classList.remove('border', 'border-outline-variant', 'bg-surface');
      updateSummary();
    });
  });

  aspekCards.forEach(function (card) {
    card.addEventListener('click', function () {
      selectedAspek = card.getAttribute('data-aspek');
      aspekCards.forEach(function (c) {
        c.classList.remove('border-2', 'border-primary', 'bg-primary-container/40');
        c.classList.add('border', 'border-outline-variant', 'bg-surface');
      });
      card.classList.add('border-2', 'border-primary', 'bg-primary-container/40');
      card.classList.remove('border', 'border-outline-variant', 'bg-surface');
      updateSummary();
    });
  });

  [inputIku, inputTarget, inputRhk].forEach(function (el) {
    if (el) el.addEventListener('input', updateSummary);
  });

  var rhkForm = document.getElementById('rhk-form');
  var rhkTbody = document.getElementById('rhk-tbody');
  var rhkCountBadge = document.getElementById('rhk-count-badge');
  if (rhkForm && rhkTbody) {
    rhkForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var rowCount = rhkTbody.querySelectorAll('tr').length + 1;
      var tr = document.createElement('tr');
      tr.className = 'hover:bg-surface-container-low/60';

      var tdNo = document.createElement('td');
      tdNo.className = 'px-4 py-3.5 font-mono text-mono-sm text-on-surface-variant tabular-nums';
      tdNo.textContent = String(rowCount);

      var tdIku = document.createElement('td');
      tdIku.className = 'px-4 py-3.5';
      var spanIku = document.createElement('span');
      spanIku.className = 'px-2.5 py-1 rounded bg-primary-container text-primary font-mono text-mono-sm';
      spanIku.textContent = inputIku ? inputIku.value : '';
      tdIku.appendChild(spanIku);

      var tdRhk = document.createElement('td');
      tdRhk.className = 'px-4 py-3.5 font-body text-body-md text-on-surface';
      tdRhk.textContent = (inputRhk && inputRhk.value) || 'Rencana Hasil Kerja Baru';

      var tdAspek = document.createElement('td');
      tdAspek.className = 'px-4 py-3.5';
      var spanAspek = document.createElement('span');
      spanAspek.className = 'px-2.5 py-0.5 rounded-full bg-surface-container text-on-surface font-label text-label-sm';
      spanAspek.textContent = selectedAspek;
      tdAspek.appendChild(spanAspek);

      var tdIki = document.createElement('td');
      tdIki.className = 'px-4 py-3.5 font-body text-body-sm text-on-surface-variant';
      tdIki.textContent = (inputIki && inputIki.value) || 'Indikator Kinerja Individu';

      var tdTarget = document.createElement('td');
      tdTarget.className = 'px-4 py-3.5 font-mono text-mono-sm text-on-surface tabular-nums whitespace-nowrap';
      tdTarget.textContent = (inputTarget && inputTarget.value) || '100%';

      tr.append(tdNo, tdIku, tdRhk, tdAspek, tdIki, tdTarget);
      rhkTbody.appendChild(tr);
      if (rhkCountBadge) rhkCountBadge.textContent = rowCount + ' Baris RHK';
    });
  }

  // --- Realisasi SKP: Search ---
  var realisasiRows = document.querySelectorAll('.realisasi-row');
  function filterRealisasi(q) {
    var query = (q || '').toLowerCase().trim();
    realisasiRows.forEach(function (r) {
      r.classList.toggle('hidden', query !== '' && r.textContent.toLowerCase().indexOf(query) === -1);
    });
  }

  // --- Penilaian SKP: Search ---
  var penilaianRows = document.querySelectorAll('.penilaian-row');
  function filterPenilaian(q) {
    var query = (q || '').toLowerCase().trim();
    penilaianRows.forEach(function (r) {
      r.classList.toggle('hidden', query !== '' && r.textContent.toLowerCase().indexOf(query) === -1);
    });
  }

  // --- Katalog Pekerjaan IKU: Sumber Tabs, Unit Select & Search ---
  var sumberTabs = document.querySelectorAll('.sumber-tab');
  var unitSelect = document.getElementById('filter-unit');
  var ikuCards = document.querySelectorAll('.iku-card');
  var activeSumber = 'all';

  function filterCatalog(externalQ) {
    var u = unitSelect ? unitSelect.value : 'all';
    var q = (typeof externalQ === 'string' ? externalQ : (appSearch && currentPage === 'katalog-pekerjaan-iku' ? appSearch.value : '')).toLowerCase().trim();
    ikuCards.forEach(function (card) {
      var matchSumber = activeSumber === 'all' || card.getAttribute('data-sumber') === activeSumber;
      var matchUnit = u === 'all' || card.getAttribute('data-unit') === u;
      var matchQuery = !q || card.textContent.toLowerCase().indexOf(q) !== -1;
      card.classList.toggle('hidden', !(matchSumber && matchUnit && matchQuery));
    });
  }

  sumberTabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      activeSumber = tab.getAttribute('data-sumber');
      sumberTabs.forEach(function (t) {
        t.classList.remove('bg-primary', 'text-on-primary');
        t.classList.add('bg-surface-container-low', 'text-on-surface-variant');
      });
      tab.classList.add('bg-primary', 'text-on-primary');
      tab.classList.remove('bg-surface-container-low', 'text-on-surface-variant');
      filterCatalog();
    });
  });
  if (unitSelect) unitSelect.addEventListener('change', function () { filterCatalog(); });

  // --- Daftar IKI Dosen: Cluster Filter & Search ---
  var clusterBtns = document.querySelectorAll('.cluster-filter');
  var ikiDosenRows = document.querySelectorAll('#iki-dosen-tbody tr');
  var activeCluster = 'all';

  function filterIkiDosen(externalQ) {
    var q = (typeof externalQ === 'string' ? externalQ : (appSearch && currentPage === 'daftar-iki-dosen' ? appSearch.value : '')).toLowerCase().trim();
    ikiDosenRows.forEach(function (row) {
      var matchCluster = activeCluster === 'all' || row.getAttribute('data-cluster-row') === activeCluster;
      var matchQuery = !q || row.textContent.toLowerCase().indexOf(q) !== -1;
      row.classList.toggle('hidden', !(matchCluster && matchQuery));
    });
  }

  clusterBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      activeCluster = btn.getAttribute('data-cluster');
      clusterBtns.forEach(function (b) {
        b.classList.remove('bg-primary', 'text-on-primary');
        b.classList.add('bg-surface-container-low', 'text-on-surface-variant');
      });
      btn.classList.add('bg-primary', 'text-on-primary');
      btn.classList.remove('bg-surface-container-low', 'text-on-surface-variant');
      filterIkiDosen();
    });
  });

  // --- Lampiran 40 IKU: Group Chips, Search & Slide-Over Drawer ---
  var ikuRows = document.querySelectorAll('.iku-row');
  var groupChips = document.querySelectorAll('.group-chip');
  var activeIkuGroup = 'all';

  function filterIkuTable(externalQ) {
    var q = (typeof externalQ === 'string' ? externalQ : (appSearch && currentPage === 'lampiran-40-iku' ? appSearch.value : '')).trim().toLowerCase();
    ikuRows.forEach(function (row) {
      var matchGroup = activeIkuGroup === 'all' || row.getAttribute('data-group') === activeIkuGroup;
      var matchQuery = !q ||
        (row.getAttribute('data-code') || '').toLowerCase().indexOf(q) !== -1 ||
        (row.getAttribute('data-title') || '').toLowerCase().indexOf(q) !== -1;
      row.classList.toggle('hidden', !(matchGroup && matchQuery));
    });
  }

  groupChips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      activeIkuGroup = chip.getAttribute('data-group');
      groupChips.forEach(function (c) {
        c.setAttribute('aria-pressed', 'false');
        c.classList.remove('bg-primary', 'text-on-primary');
        c.classList.add('bg-surface-container-low', 'text-on-surface-variant');
      });
      chip.setAttribute('aria-pressed', 'true');
      chip.classList.add('bg-primary', 'text-on-primary');
      chip.classList.remove('bg-surface-container-low', 'text-on-surface-variant');
      filterIkuTable();
    });
  });

  ikuRows.forEach(function (row) {
    row.addEventListener('click', function () {
      var elCode = document.getElementById('drawer-code');
      var elTitle = document.getElementById('drawer-title');
      var elGroup = document.getElementById('drawer-group');
      var elSatuan = document.getElementById('drawer-satuan');
      var elKonkin = document.getElementById('drawer-konkin');
      var elTarget = document.getElementById('drawer-target');
      var elPic = document.getElementById('drawer-pic');
      if (elCode) elCode.textContent = row.getAttribute('data-code');
      if (elTitle) elTitle.textContent = row.getAttribute('data-title');
      if (elGroup) elGroup.textContent = row.getAttribute('data-group');
      if (elSatuan) elSatuan.textContent = 'Satuan: ' + row.getAttribute('data-satuan');
      if (elKonkin) elKonkin.textContent = row.getAttribute('data-konkin');
      if (elTarget) elTarget.textContent = row.getAttribute('data-target');
      if (elPic) elPic.textContent = row.getAttribute('data-pic');
      if (ikuDrawer) ikuDrawer.removeAttribute('hidden');
    });
  });

  var close1 = document.getElementById('close-drawer-btn');
  var close2 = document.getElementById('close-drawer-btn-2');
  if (close1 && ikuDrawer) close1.addEventListener('click', function () { ikuDrawer.setAttribute('hidden', ''); });
  if (close2 && ikuDrawer) close2.addEventListener('click', function () { ikuDrawer.setAttribute('hidden', ''); });

  // --- Unified Top Search Dispatcher ---
  function dispatchPageSearch(q) {
    if (currentPage === 'pegawai-satuan-kerja') applyPegawaiFilter(q);
    else if (currentPage === 'realisasi-skp') filterRealisasi(q);
    else if (currentPage === 'penilaian-skp') filterPenilaian(q);
    else if (currentPage === 'katalog-pekerjaan-iku') filterCatalog(q);
    else if (currentPage === 'daftar-iki-dosen') filterIkiDosen(q);
    else if (currentPage === 'lampiran-40-iku') filterIkuTable(q);
  }

  if (appSearch) {
    appSearch.addEventListener('input', function () {
      dispatchPageSearch(appSearch.value);
    });
  }

  // Initial route load
  var initialHash = window.location.hash.replace(/^#/, '');
  navigateTo(PAGE_META[initialHash] ? initialHash : DEFAULT_PAGE, false);
});
