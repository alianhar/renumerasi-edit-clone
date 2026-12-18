<!-- Sticky Top Command Bar -->
<header
    class="sticky top-0 z-30 bg-surface-container-lowest border-b border-outline-variant px-4 sm:px-6 lg:px-8 py-3 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-3">
        <button id="mobile-open" type="button" aria-label="Buka menu navigasi"
            class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded text-on-surface-variant border border-outline-variant hover:bg-surface-container-low">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="4" x2="20" y1="12" y2="12"></line>
                <line x1="4" x2="20" y1="6" y2="6"></line>
                <line x1="4" x2="20" y1="18" y2="18"></line>
            </svg>
        </button>
        <button id="sidebar-toggle" type="button" aria-label="Ciutkan atau perluas sidebar"
            class="hidden lg:inline-flex items-center justify-center w-9 h-9 rounded border border-outline-variant text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect width="18" height="18" x="3" y="3" rx="2"></rect>
                <path d="M9 3v18"></path>
            </svg>
        </button>
        <div class="relative hidden sm:block">
            <svg class="w-4 h-4 text-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <path d="m21 21-4.3-4.3"></path>
            </svg>
            <input id="app-search" type="search" aria-label="Cari NIP, SKP, atau IKU"
                placeholder="Cari NIP, SKP, IKU..."
                class="pl-9 pr-14 py-1.5 w-64 md:w-72 rounded border border-outline-variant bg-surface text-body-md text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:ring-primary">
            <kbd
                class="hidden md:inline-block absolute right-2.5 top-1/2 -translate-y-1/2 px-1.5 py-0.5 rounded bg-surface-container-low border border-outline-variant font-mono text-mono-sm text-on-surface-variant">Ctrl
                K</kbd>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2 min-w-0">
        <div class="flex items-center gap-1 bg-surface-container-low p-1 rounded-full border border-outline-variant"
            role="group" aria-label="Pilih Tahun Anggaran">
            <button type="button" data-year="2026"
                class="year-pill px-2.5 py-1 rounded-full bg-primary text-on-primary font-label text-label-md tabular-nums">2026</button>
            <button type="button" data-year="2027"
                class="year-pill px-2.5 py-1 rounded-full text-on-surface-variant hover:bg-surface-container font-label text-label-md tabular-nums">2027</button>
            <button type="button" data-year="2028"
                class="year-pill px-2.5 py-1 rounded-full text-on-surface-variant hover:bg-surface-container font-label text-label-md tabular-nums">2028</button>
            <button type="button" data-year="2029"
                class="year-pill px-2.5 py-1 rounded-full text-on-surface-variant hover:bg-surface-container font-label text-label-md tabular-nums">2029</button>
        </div>
        <span
            class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-success-container text-on-success-container">
            <span class="w-1.5 h-1.5 rounded-full bg-success" aria-hidden="true"></span>
            <span id="period-status-text" class="font-label text-label-sm tabular-nums">Periode: 2026</span>
        </span>
        <a id="header-cta" href="#tambah-entry-skp"
            class="inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container transition-colors shrink-0">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14"></path>
                <path d="M12 5v14"></path>
            </svg>
            <span id="header-cta-label" class="font-label text-label-lg">Tambah SKP</span>
        </a>
        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
            @csrf
            <button type="submit" title="Keluar" aria-label="Keluar dari akun"
                class="inline-flex items-center justify-center gap-2 px-3 py-2 rounded border border-outline-variant text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" x2="9" y1="12" y2="12"></line>
                </svg>
                <span class="hidden sm:inline font-label text-label-md">Keluar</span>
            </button>
        </form>
    </div>
</header>
