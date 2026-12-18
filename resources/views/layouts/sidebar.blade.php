<!-- Shared Sidebar -->
<aside id="app-sidebar"
    class="fixed inset-y-0 left-0 z-50 w-72 shrink-0 bg-surface-container-lowest border-r border-outline-variant flex flex-col justify-between -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:bottom-auto lg:h-screen lg:overflow-y-auto transition-transform duration-surface-enter ease-surface-enter">
    <div class="flex flex-col gap-5 p-4">
        <div class="flex items-center justify-between gap-3 px-2 py-2 border-b border-outline-variant">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded bg-primary text-on-primary flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 21h18"></path>
                        <path d="M5 21V7l7-4 7 4v14"></path>
                        <path d="M9 21v-6h6v6"></path>
                    </svg>
                </div>
                <div class="sidebar-label min-w-0">
                    <p class="font-headline text-title-lg text-on-surface leading-tight">SIMORRIS</p>
                    <p class="font-label text-label-sm text-on-surface-variant uppercase">UIN SU MEDAN</p>
                </div>
            </div>
            <button id="mobile-close" type="button" aria-label="Tutup menu navigasi"
                class="lg:hidden inline-flex items-center justify-center w-8 h-8 rounded text-on-surface-variant hover:bg-surface-container-low shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6 6 18"></path>
                    <path d="m6 6 12 12"></path>
                </svg>
            </button>
        </div>

        <nav aria-label="Menu Utama" class="flex flex-col gap-5">
            <div class="flex flex-col gap-1">
                <p class="sidebar-label px-3 pb-1 font-label text-label-sm text-on-surface-variant uppercase">E-SKP
                    &amp; Kepegawaian</p>
                <a href="#dashboard" data-nav="dashboard" aria-current="page"
                    class="flex items-center gap-3 px-3 py-2.5 rounded bg-primary-container text-primary font-label text-label-lg">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="7" height="7" x="3" y="3" rx="1"></rect>
                        <rect width="7" height="7" x="14" y="3" rx="1"></rect>
                        <rect width="7" height="7" x="14" y="14" rx="1"></rect>
                        <rect width="7" height="7" x="3" y="14" rx="1"></rect>
                    </svg>
                    <span class="sidebar-label">Dashboard &amp; Profil</span>
                </a>
                <a href="#data-atasan" data-nav="data-atasan"
                    class="flex items-center gap-3 px-3 py-2.5 rounded text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-label text-label-lg">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                    <span class="sidebar-label">Data Atasan</span>
                </a>
                <a href="#pegawai-satuan-kerja" data-nav="pegawai-satuan-kerja"
                    class="flex items-center gap-3 px-3 py-2.5 rounded text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-label text-label-lg">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                    <span class="sidebar-label">Pegawai Satuan Kerja</span>
                </a>
                <a href="#tambah-entry-skp" data-nav="tambah-entry-skp"
                    class="flex items-center gap-3 px-3 py-2.5 rounded text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-label text-label-lg">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20h9"></path>
                        <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                    </svg>
                    <span class="sidebar-label">Tambah &amp; Entry SKP</span>
                </a>
                <a href="#realisasi-skp" data-nav="realisasi-skp"
                    class="flex items-center gap-3 px-3 py-2.5 rounded text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-label text-label-lg">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <path d="m9 11 3 3L22 4"></path>
                    </svg>
                    <span class="sidebar-label">Realisasi SKP</span>
                </a>
                <a href="#penilaian-skp" data-nav="penilaian-skp"
                    class="flex items-center gap-3 px-3 py-2.5 rounded text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-label text-label-lg">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 11l3 3L22 4"></path>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                    </svg>
                    <span class="sidebar-label">Penilaian SKP</span>
                </a>
                <a href="#katalog-pekerjaan-iku" data-nav="katalog-pekerjaan-iku"
                    class="flex items-center gap-3 px-3 py-2.5 rounded text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-label text-label-lg">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="18" height="14" x="3" y="5" rx="2"></rect>
                        <path d="M3 10h18"></path>
                        <path d="M9 21h6"></path>
                    </svg>
                    <span class="sidebar-label">Katalog Pekerjaan IKU</span>
                </a>
            </div>
            <div class="flex flex-col gap-1">
                <p class="sidebar-label px-3 pb-1 font-label text-label-sm text-on-surface-variant uppercase">IKI &amp;
                    Remunerasi</p>
                <a href="#daftar-iki-dosen" data-nav="daftar-iki-dosen"
                    class="flex items-center gap-3 px-3 py-2.5 rounded text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-label text-label-lg">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                    </svg>
                    <span class="sidebar-label">Daftar IKI Dosen</span>
                </a>
                <a href="#lampiran-40-iku" data-nav="lampiran-40-iku"
                    class="flex items-center gap-3 px-3 py-2.5 rounded text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-label text-label-lg">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <path d="M14 2v6h6"></path>
                        <path d="M16 13H8"></path>
                        <path d="M16 17H8"></path>
                    </svg>
                    <span class="sidebar-label">Lampiran 40 IKU</span>
                </a>
            </div>
        </nav>
    </div>

    @php
        $authUser = auth()->user();
        $authName = $authUser?->name ?? 'Pengguna';
        $authWords = preg_split('/\s+/', trim($authName)) ?: [];
        $authInitials = strtoupper(
            implode('', array_map(fn ($word) => mb_substr($word, 0, 1), array_slice($authWords, 0, 2))),
        );
        $authIdentifier = $authUser?->username ?? $authUser?->email ?? '-';
    @endphp
    <div class="p-4 border-t border-outline-variant">
        <div class="flex items-center gap-3 px-2.5 py-2 rounded bg-surface-container-low">
            <div
                class="w-9 h-9 rounded-full bg-primary text-on-primary flex items-center justify-center font-headline text-label-lg shrink-0">
                {{ $authInitials ?: 'U' }}</div>
            <div class="sidebar-label min-w-0">
                <p class="font-title text-title-md text-on-surface truncate">{{ $authName }}</p>
                <p class="font-mono text-mono-sm text-on-surface-variant tabular-nums truncate">{{ $authIdentifier }}</p>
            </div>
        </div>
    </div>
</aside>
