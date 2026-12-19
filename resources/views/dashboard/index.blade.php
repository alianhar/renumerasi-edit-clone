@extends('layouts.template')

@section('content')
    <!-- Page: dashboard -->
    <section id="page-dashboard" data-page="dashboard"
        class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6">
        <!-- Breadcrumb & Title -->
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex flex-col gap-1">
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 font-body text-body-sm text-on-surface-variant">
                    <svg class="w-4 h-4 text-on-surface-variant" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    </svg>
                    <span>&gt;</span>
                    <span class="text-on-surface font-medium">Dashboard &amp; Profil Pegawai</span>
                </nav>
                <h1 class="font-headline text-headline-lg text-on-surface text-balance">Dashboard &amp; Profil Pegawai</h1>
                <p class="font-body text-body-md text-on-surface-variant text-pretty">Ringkasan capaian kinerja, progres
                    RHK, dan identitas ASN terintegrasi SIASN Kementerian Agama.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <span
                    class="px-3 py-1.5 rounded-full bg-primary-container text-on-primary-container font-mono text-mono-sm tabular-nums">UNOR:
                    0250401001</span>
            </div>
        </div>

        <!-- 4 DropX-style Vibrant KPI Cards -->
        <section aria-label="Ringkasan Kinerja" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 items-stretch">
            <article
                class="relative overflow-hidden rounded-xl bg-primary text-on-primary p-5 flex flex-col justify-between gap-4 h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-on-primary">Realisasi SKP 2026</span>
                    <span class="w-9 h-9 rounded-lg bg-on-primary/15 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-on-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <path d="m9 11 3 3L22 4"></path>
                        </svg>
                    </span>
                </div>
                <div>
                    <p class="font-headline text-display-lg-mobile text-on-primary tabular-nums">92,4%</p>
                    <p class="font-body text-body-sm text-on-primary mt-1">Sesuai Ekspektasi Pimpinan</p>
                </div>
            </article>

            <article
                class="relative overflow-hidden rounded-xl bg-success text-on-success p-5 flex flex-col justify-between gap-4 h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-on-success">Rencana Hasil Kerja</span>
                    <span class="w-9 h-9 rounded-lg bg-on-success/15 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-on-success" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 11l3 3L22 4"></path>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                        </svg>
                    </span>
                </div>
                <div>
                    <p class="font-headline text-display-lg-mobile text-on-success tabular-nums">8 / 9 RHK</p>
                    <p class="font-body text-body-sm text-on-success mt-1">Terpetakan ke IKU UINSU</p>
                </div>
            </article>

            <article
                class="relative overflow-hidden rounded-xl bg-secondary text-on-secondary p-5 flex flex-col justify-between gap-4 h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-on-secondary">Pegawai Unit Kerja</span>
                    <span class="w-9 h-9 rounded-lg bg-on-secondary/15 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-on-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                        </svg>
                    </span>
                </div>
                <div>
                    <p class="font-headline text-display-lg-mobile text-on-secondary tabular-nums">42 ASN</p>
                    <p class="font-body text-body-sm text-on-secondary mt-1">4 Pegawai Bawahan Langsung</p>
                </div>
            </article>

            <article
                class="relative overflow-hidden rounded-xl bg-tertiary text-on-tertiary p-5 flex flex-col justify-between gap-4 h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-on-tertiary">Evaluasi Berjalan</span>
                    <span class="w-9 h-9 rounded-lg bg-on-tertiary/15 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-on-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </span>
                </div>
                <div>
                    <p class="font-headline text-display-lg-mobile text-on-tertiary tabular-nums">Triwulan IV</p>
                    <p class="font-body text-body-sm text-on-tertiary mt-1">Menunggu Verifikasi Penilai</p>
                </div>
            </article>
        </section>

        <!-- 6-Card Quick Access Module Strip (DropX style) -->
        <section aria-label="Akses Cepat Modul" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <a href="#data-atasan"
                class="bg-surface-container-lowest border border-outline-variant rounded-xl p-4 flex flex-col items-center text-center gap-2 hover:border-primary/40 hover:bg-primary-container/20 transition-colors">
                <span class="w-9 h-9 rounded-lg bg-primary-container text-primary flex items-center justify-center">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                    </svg>
                </span>
                <p class="font-title text-title-md text-on-surface">Data Atasan</p>
                <p class="font-body text-body-sm text-on-surface-variant">Pejabat Penilai</p>
            </a>
            <a href="#pegawai-satuan-kerja"
                class="bg-surface-container-lowest border border-outline-variant rounded-xl p-4 flex flex-col items-center text-center gap-2 hover:border-primary/40 hover:bg-primary-container/20 transition-colors">
                <span class="w-9 h-9 rounded-lg bg-success-container text-success flex items-center justify-center">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                    </svg>
                </span>
                <p class="font-title text-title-md text-on-surface">Pegawai Satker</p>
                <p class="font-body text-body-sm text-on-surface-variant">42 ASN Aktif</p>
            </a>
            <a href="#tambah-entry-skp"
                class="bg-surface-container-lowest border border-outline-variant rounded-xl p-4 flex flex-col items-center text-center gap-2 hover:border-primary/40 hover:bg-primary-container/20 transition-colors">
                <span class="w-9 h-9 rounded-lg bg-secondary-container text-secondary flex items-center justify-center">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20h9"></path>
                        <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                    </svg>
                </span>
                <p class="font-title text-title-md text-on-surface">Entry SKP</p>
                <p class="font-body text-body-sm text-on-surface-variant">Susun RHK</p>
            </a>
            <a href="#realisasi-skp"
                class="bg-surface-container-lowest border border-outline-variant rounded-xl p-4 flex flex-col items-center text-center gap-2 hover:border-primary/40 hover:bg-primary-container/20 transition-colors">
                <span class="w-9 h-9 rounded-lg bg-tertiary-container text-tertiary flex items-center justify-center">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <path d="m9 11 3 3L22 4"></path>
                    </svg>
                </span>
                <p class="font-title text-title-md text-on-surface">Realisasi SKP</p>
                <p class="font-body text-body-sm text-on-surface-variant">Bukti Dukung</p>
            </a>
            <a href="#penilaian-skp"
                class="bg-surface-container-lowest border border-outline-variant rounded-xl p-4 flex flex-col items-center text-center gap-2 hover:border-primary/40 hover:bg-primary-container/20 transition-colors">
                <span class="w-9 h-9 rounded-lg bg-primary-container text-primary flex items-center justify-center">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="8" r="6"></circle>
                        <path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"></path>
                    </svg>
                </span>
                <p class="font-title text-title-md text-on-surface">Penilaian</p>
                <p class="font-body text-body-sm text-on-surface-variant">Sangat Baik</p>
            </a>
            <a href="#daftar-iki-dosen"
                class="bg-surface-container-lowest border border-outline-variant rounded-xl p-4 flex flex-col items-center text-center gap-2 hover:border-primary/40 hover:bg-primary-container/20 transition-colors">
                <span class="w-9 h-9 rounded-lg bg-success-container text-success flex items-center justify-center">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                    </svg>
                </span>
                <p class="font-title text-title-md text-on-surface">IKI Dosen</p>
                <p class="font-body text-body-sm text-on-surface-variant">Plafon 150%</p>
            </a>
        </section>

        <!-- Analytics Charts Row: Tren Capaian SKP (8 cols) + Distribusi Status RHK Donut (4 cols) -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            <article
                class="lg:col-span-8 bg-surface-container-lowest border border-outline-variant rounded-xl p-5 sm:p-6 flex flex-col gap-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-headline text-title-lg text-on-surface">Tren Capaian Realisasi SKP</h2>
                        <p class="font-body text-body-sm text-on-surface-variant">Perbandingan progres realisasi pegawai
                            terhadap rata-rata Unit Kerja Biro AUPK.</p>
                    </div>
                    <div class="inline-flex items-center p-1 rounded-lg bg-surface-container-low border border-outline-variant"
                        role="group" aria-label="Rentang Grafik">
                        <button type="button" data-chart-mode="bulanan"
                            class="chart-mode-btn px-3 py-1 rounded-md bg-surface-container-lowest text-on-surface font-label text-label-sm shadow-sm">Bulanan</button>
                        <button type="button" data-chart-mode="triwulan"
                            class="chart-mode-btn px-3 py-1 rounded-md text-on-surface-variant hover:text-on-surface font-label text-label-sm">Triwulanan</button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-5 text-label-sm font-label">
                    <span class="inline-flex items-center gap-2 text-on-surface">
                        <span class="w-2.5 h-2.5 rounded-full bg-primary" aria-hidden="true"></span>
                        Realisasi Pegawai (<span class="font-mono tabular-nums text-primary">92,4%</span>)
                    </span>
                    <span class="inline-flex items-center gap-2 text-on-surface-variant">
                        <span class="w-2.5 h-2.5 rounded-full bg-success" aria-hidden="true"></span>
                        Rata-rata Unit AUPK (<span class="font-mono tabular-nums text-success">88,0%</span>)
                    </span>
                </div>

                <!-- Bulanan Chart SVG -->
                <div id="chart-bulanan" class="w-full">
                    <svg viewBox="0 0 680 230" class="w-full h-auto overflow-visible" role="img"
                        aria-label="Grafik tren capaian SKP bulanan Januari hingga Desember 2026">
                        <defs>
                            <linearGradient id="skpAreaGrad" x1="0" y1="0" x2="0"
                                y2="1">
                                <stop offset="0%" stop-color="#1B4332" stop-opacity="0.18"></stop>
                                <stop offset="100%" stop-color="#1B4332" stop-opacity="0.01"></stop>
                            </linearGradient>
                        </defs>
                        <!-- Gridlines & Y-Axis -->
                        <g stroke="#E2E8F0" stroke-width="1">
                            <line x1="42" y1="20" x2="664" y2="20"></line>
                            <line x1="42" y1="62" x2="664" y2="62"></line>
                            <line x1="42" y1="104" x2="664" y2="104"></line>
                            <line x1="42" y1="146" x2="664" y2="146"></line>
                            <line x1="42" y1="188" x2="664" y2="188"></line>
                        </g>
                        <g fill="#475569" font-family="JetBrains Mono, monospace" font-size="11" text-anchor="end">
                            <text x="34" y="24">100%</text>
                            <text x="34" y="66">75%</text>
                            <text x="34" y="108">50%</text>
                            <text x="34" y="150">25%</text>
                            <text x="34" y="192">0%</text>
                        </g>
                        <!-- Area Fill -->
                        <path
                            d="M56,164 L110,151 L164,136 L218,124 L272,112 L326,96 L380,82 L434,69 L488,56 L542,46 L596,38 L650,33 L650,188 L56,188 Z"
                            fill="url(#skpAreaGrad)"></path>
                        <!-- Unit Average Line (Dashed) -->
                        <polyline fill="none" stroke="#047857" stroke-width="2" stroke-dasharray="5 4"
                            stroke-linecap="round" stroke-linejoin="round"
                            points="56,168 110,156 164,144 218,132 272,121 326,108 380,94 434,82 488,71 542,60 596,49 650,40">
                        </polyline>
                        <!-- Pegawai Realisasi Line -->
                        <polyline fill="none" stroke="#1B4332" stroke-width="2.5" stroke-linecap="round"
                            stroke-linejoin="round"
                            points="56,164 110,151 164,136 218,124 272,112 326,96 380,82 434,69 488,56 542,46 596,38 650,33">
                        </polyline>
                        <!-- Data Points -->
                        <g fill="#FFFFFF" stroke="#1B4332" stroke-width="2">
                            <circle cx="56" cy="164" r="3.5"></circle>
                            <circle cx="110" cy="151" r="3.5"></circle>
                            <circle cx="164" cy="136" r="3.5"></circle>
                            <circle cx="218" cy="124" r="3.5"></circle>
                            <circle cx="272" cy="112" r="3.5"></circle>
                            <circle cx="326" cy="96" r="3.5"></circle>
                            <circle cx="380" cy="82" r="3.5"></circle>
                            <circle cx="434" cy="69" r="3.5"></circle>
                            <circle cx="488" cy="56" r="3.5"></circle>
                            <circle cx="542" cy="46" r="3.5"></circle>
                            <circle cx="596" cy="38" r="3.5"></circle>
                            <circle cx="650" cy="33" r="4.5" fill="#1B4332"></circle>
                        </g>
                        <!-- X-Axis Labels -->
                        <g fill="#475569" font-family="Inter, sans-serif" font-size="11" text-anchor="middle">
                            <text x="56" y="212">Jan</text><text x="110" y="212">Feb</text><text x="164" y="212">Mar</text>
                            <text x="218" y="212">Apr</text><text x="272" y="212">Mei</text><text x="326" y="212">Jun</text>
                            <text x="380" y="212">Jul</text><text x="434" y="212">Agu</text><text x="488" y="212">Sep</text>
                            <text x="542" y="212">Okt</text><text x="596" y="212">Nov</text><text x="650" y="212"
                                font-weight="600" fill="#0F172A">Des</text>
                        </g>
                    </svg>
                </div>

                <!-- Triwulanan Bar Chart SVG (Hidden by default) -->
                <div id="chart-triwulan" class="w-full" hidden>
                    <svg viewBox="0 0 680 230" class="w-full h-auto overflow-visible" role="img"
                        aria-label="Grafik capaian SKP triwulanan 2026">
                        <g stroke="#E2E8F0" stroke-width="1">
                            <line x1="42" y1="20" x2="664" y2="20"></line>
                            <line x1="42" y1="62" x2="664" y2="62"></line>
                            <line x1="42" y1="104" x2="664" y2="104"></line>
                            <line x1="42" y1="146" x2="664" y2="146"></line>
                            <line x1="42" y1="188" x2="664" y2="188"></line>
                        </g>
                        <g fill="#475569" font-family="JetBrains Mono, monospace" font-size="11" text-anchor="end">
                            <text x="34" y="24">100%</text>
                            <text x="34" y="66">75%</text>
                            <text x="34" y="108">50%</text>
                            <text x="34" y="150">25%</text>
                            <text x="34" y="192">0%</text>
                        </g>
                        <!-- Grouped Bars per Triwulan -->
                        <!-- TW I: 31% vs 26% -->
                        <rect x="96" y="136" width="34" height="52" rx="6" fill="#1B4332"></rect>
                        <rect x="136" y="144" width="34" height="44" rx="6" fill="#047857"></rect>
                        <!-- TW II: 55% vs 48% -->
                        <rect x="248" y="96" width="34" height="92" rx="6" fill="#1B4332"></rect>
                        <rect x="288" y="107" width="34" height="81" rx="6" fill="#047857"></rect>
                        <!-- TW III: 78% vs 70% -->
                        <rect x="400" y="57" width="34" height="131" rx="6" fill="#1B4332"></rect>
                        <rect x="440" y="70" width="34" height="118" rx="6" fill="#047857"></rect>
                        <!-- TW IV: 92.4% vs 88% -->
                        <rect x="552" y="33" width="34" height="155" rx="6" fill="#1B4332"></rect>
                        <rect x="592" y="40" width="34" height="148" rx="6" fill="#047857"></rect>
                        <g fill="#475569" font-family="Inter, sans-serif" font-size="12" text-anchor="middle">
                            <text x="133" y="212">Triwulan I</text>
                            <text x="285" y="212">Triwulan II</text>
                            <text x="437" y="212">Triwulan III</text>
                            <text x="589" y="212" font-weight="600" fill="#0F172A">Triwulan IV</text>
                        </g>
                    </svg>
                </div>
            </article>

            <article
                class="lg:col-span-4 bg-surface-container-lowest border border-outline-variant rounded-xl p-5 sm:p-6 flex flex-col justify-between gap-4">
                <div>
                    <h2 class="font-headline text-title-lg text-on-surface">Distribusi Status RHK</h2>
                    <p class="font-body text-body-sm text-on-surface-variant">Total 9 Rencana Hasil Kerja tahun 2026.</p>
                </div>

                <div class="flex items-center justify-center py-2">
                    <div class="relative w-44 h-44">
                        <svg viewBox="0 0 160 160" class="w-full h-full -rotate-90" role="img"
                            aria-label="Diagram donat distribusi status 9 RHK">
                            <circle cx="80" cy="80" r="60" fill="none" stroke="#E2E8F0"
                                stroke-width="18"></circle>
                            <!-- 5/9 Selesai = 55.6% of 377 = 209.4 -->
                            <circle cx="80" cy="80" r="60" fill="none" stroke="#047857"
                                stroke-width="18" stroke-dasharray="209.4 377" stroke-dashoffset="0"></circle>
                            <!-- 3/9 Progres = 33.3% of 377 = 125.7 -->
                            <circle cx="80" cy="80" r="60" fill="none" stroke="#1B4332"
                                stroke-width="18" stroke-dasharray="125.7 377" stroke-dashoffset="-209.4"></circle>
                            <!-- 1/9 Menunggu = 11.1% of 377 = 41.9 -->
                            <circle cx="80" cy="80" r="60" fill="none" stroke="#C2410C"
                                stroke-width="18" stroke-dasharray="41.9 377" stroke-dashoffset="-335.1"></circle>
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="font-headline text-headline-lg text-on-surface tabular-nums leading-none">9</span>
                            <span class="font-label text-label-sm text-on-surface-variant mt-1">Total RHK</span>
                        </div>
                    </div>
                </div>

                <ul class="flex flex-col gap-2.5 pt-3 border-t border-outline-variant">
                    <li class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-2 font-body text-body-sm text-on-surface">
                            <span class="w-2.5 h-2.5 rounded-full bg-success" aria-hidden="true"></span>
                            Selesai &amp; Terverifikasi
                        </span>
                        <span class="font-mono text-mono-sm text-on-surface tabular-nums">5 RHK</span>
                    </li>
                    <li class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-2 font-body text-body-sm text-on-surface">
                            <span class="w-2.5 h-2.5 rounded-full bg-primary" aria-hidden="true"></span>
                            Dalam Progres
                        </span>
                        <span class="font-mono text-mono-sm text-on-surface tabular-nums">3 RHK</span>
                    </li>
                    <li class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-2 font-body text-body-sm text-on-surface">
                            <span class="w-2.5 h-2.5 rounded-full bg-tertiary" aria-hidden="true"></span>
                            Menunggu Bukti
                        </span>
                        <span class="font-mono text-mono-sm text-on-surface tabular-nums">1 RHK</span>
                    </li>
                </ul>
            </article>
        </section>

        <!-- Data Widgets Row: Progress Bars + Live Activity (from image-558bd3) -->
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <article class="bg-surface-container-lowest border border-outline-variant rounded-xl p-5 flex flex-col gap-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-headline text-title-lg text-on-surface">Progres Capaian RHK Tahun 2026</h2>
                    <a href="#realisasi-skp" class="font-label text-label-md text-primary hover:underline">Lihat semua</a>
                </div>
                <div class="flex flex-col gap-4">
                    <div class="flex flex-col gap-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-body text-body-md text-on-surface">Rekonsiliasi Keuangan BLU
                                (IKU.UINSU.34)</span>
                            <span class="font-mono text-mono-sm text-on-surface-variant tabular-nums">100%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-surface-container-low overflow-hidden">
                            <div class="h-full rounded-full bg-primary" style="width: 100%"></div>
                        </div>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-body text-body-md text-on-surface">Standar Akuntansi BLU
                                (IKU.UINSU.15)</span>
                            <span class="font-mono text-mono-sm text-on-surface-variant tabular-nums">98,5%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-surface-container-low overflow-hidden">
                            <div class="h-full rounded-full bg-success" style="width: 98.5%"></div>
                        </div>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-body text-body-md text-on-surface">Penyerapan Anggaran DIPA
                                (IKU.UINSU.16)</span>
                            <span class="font-mono text-mono-sm text-on-surface-variant tabular-nums">96,8%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-surface-container-low overflow-hidden">
                            <div class="h-full rounded-full bg-secondary" style="width: 96.8%"></div>
                        </div>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-body text-body-md text-on-surface">Digitalisasi Arsip SPJ
                                (IKU.UINSU.21)</span>
                            <span class="font-mono text-mono-sm text-on-surface-variant tabular-nums">75%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-surface-container-low overflow-hidden">
                            <div class="h-full rounded-full bg-tertiary" style="width: 75%"></div>
                        </div>
                    </div>
                </div>
            </article>

            <article class="bg-surface-container-lowest border border-outline-variant rounded-xl p-5 flex flex-col gap-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-headline text-title-lg text-on-surface">Aktivitas &amp; Verifikasi Terkini</h2>
                    <span class="inline-flex items-center gap-1.5 font-label text-label-sm text-success">
                        <span class="w-2 h-2 rounded-full bg-success" aria-hidden="true"></span>
                        Live
                    </span>
                </div>
                <div class="flex flex-col gap-3.5">
                    <div class="flex items-start gap-3">
                        <span
                            class="w-8 h-8 rounded-lg bg-primary-container text-primary flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <path d="m9 11 3 3L22 4"></path>
                            </svg>
                        </span>
                        <div>
                            <p class="font-body text-body-md text-on-surface">Bukti dukung RHK #1 diverifikasi Kepala Biro
                                AUPK</p>
                            <p class="font-body text-body-sm text-on-surface-variant">12 menit lalu</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span
                            class="w-8 h-8 rounded-lg bg-success-container text-success flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                            </svg>
                        </span>
                        <div>
                            <p class="font-body text-body-md text-on-surface">Sinkronisasi data SIASN Kementerian Agama
                                selesai</p>
                            <p class="font-body text-body-sm text-on-surface-variant">1 jam lalu</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span
                            class="w-8 h-8 rounded-lg bg-secondary-container text-secondary flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            </svg>
                        </span>
                        <div>
                            <p class="font-body text-body-md text-on-surface">Siti Rahmawati mengunggah realisasi Triwulan
                                IV</p>
                            <p class="font-body text-body-sm text-on-surface-variant">3 jam lalu</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span
                            class="w-8 h-8 rounded-lg bg-tertiary-container text-tertiary flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                        </span>
                        <div>
                            <p class="font-body text-body-md text-on-surface">Pengingat: Batas akhir evaluasi SKP 31
                                Desember 2026</p>
                            <p class="font-body text-body-sm text-on-surface-variant">Hari ini, 08:30 WIB</p>
                        </div>
                    </div>
                </div>
            </article>
        </section>

        <!-- DropX-style Profile Card + Biodata ASN Tabs (from image-2f4386) -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <article
                class="lg:col-span-4 bg-surface-container-lowest border border-outline-variant rounded-xl p-6 flex flex-col items-center text-center gap-4">
                <div
                    class="w-24 h-24 rounded-full bg-primary-container text-primary flex items-center justify-center font-headline text-display-lg-mobile">
                    AF</div>
                <div class="flex flex-col gap-1">
                    <h2 class="font-headline text-title-lg text-on-surface text-balance">Ahmad Fauzi Nasution, S.E., M.Si.
                    </h2>
                    <p class="font-mono text-mono-sm text-primary tabular-nums">198403122009121004</p>
                    <p class="font-body text-body-sm text-on-surface-variant text-balance">Analis Pengelolaan Keuangan APBN
                        Ahli Muda</p>
                </div>
                <span
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-success-container text-on-success-container font-label text-label-sm">
                    <span class="w-1.5 h-1.5 rounded-full bg-success" aria-hidden="true"></span>
                    PNS AKTIF • GOL. III/d
                </span>
                <a href="#data-atasan"
                    class="w-full px-4 py-2 rounded border border-outline-variant text-on-surface font-label text-label-lg hover:bg-surface-container-low transition-colors">Lihat
                    Data Atasan</a>
            </article>

            <div
                class="lg:col-span-8 bg-surface-container-lowest border border-outline-variant rounded-xl p-6 flex flex-col gap-5">
                <div role="tablist" aria-label="Navigasi Profil Pegawai"
                    class="flex items-center gap-1 overflow-x-auto border-b border-outline-variant">
                    <button role="tab" id="tab-pribadi" aria-selected="true" aria-controls="panel-pribadi"
                        tabindex="0"
                        class="profile-tab px-4 py-2.5 border-b-2 border-primary text-primary font-label text-label-lg whitespace-nowrap">Data
                        Pribadi</button>
                    <button role="tab" id="tab-unit" aria-selected="false" aria-controls="panel-unit"
                        tabindex="-1"
                        class="profile-tab px-4 py-2.5 border-b-2 border-transparent text-on-surface-variant hover:text-on-surface font-label text-label-lg whitespace-nowrap">Kepangkatan
                        &amp; UNOR</button>
                    <button role="tab" id="tab-klaim" aria-selected="false" aria-controls="panel-klaim"
                        tabindex="-1"
                        class="profile-tab px-4 py-2.5 border-b-2 border-transparent text-on-surface-variant hover:text-on-surface font-label text-label-lg whitespace-nowrap">Klaim
                        Pimpinan Unit</button>
                </div>

                <div role="tabpanel" id="panel-pribadi" aria-labelledby="tab-pribadi"
                    class="profile-panel grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <p class="font-label text-label-sm text-on-surface-variant uppercase">Nama Lengkap</p>
                        <p class="font-body text-body-md text-on-surface mt-0.5">Ahmad Fauzi Nasution, S.E., M.Si.</p>
                    </div>
                    <div>
                        <p class="font-label text-label-sm text-on-surface-variant uppercase">NIP</p>
                        <p class="font-mono text-mono-md text-on-surface tabular-nums mt-0.5">198403122009121004</p>
                    </div>
                    <div>
                        <p class="font-label text-label-sm text-on-surface-variant uppercase">Tempat, Tanggal Lahir</p>
                        <p class="font-body text-body-md text-on-surface mt-0.5">Medan, 12 Maret 1984</p>
                    </div>
                    <div>
                        <p class="font-label text-label-sm text-on-surface-variant uppercase">Jenis Pegawai</p>
                        <p class="font-body text-body-md text-on-surface mt-0.5">PNS Kementerian Agama</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="font-label text-label-sm text-on-surface-variant uppercase">Unit Kerja</p>
                        <p class="font-body text-body-md text-on-surface mt-0.5">Biro Administrasi Umum, Perencanaan, dan
                            Keuangan — UIN SU Medan</p>
                    </div>
                </div>

                <div role="tabpanel" id="panel-unit" aria-labelledby="tab-unit" hidden
                    class="profile-panel grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <p class="font-label text-label-sm text-on-surface-variant uppercase">Pangkat / Golongan</p>
                        <p class="font-body text-body-md text-on-surface mt-0.5">Penata Tk. I (III/d)</p>
                    </div>
                    <div>
                        <p class="font-label text-label-sm text-on-surface-variant uppercase">UNOR ID</p>
                        <p class="font-mono text-mono-md text-primary tabular-nums mt-0.5">0250401001</p>
                    </div>
                    <div>
                        <p class="font-label text-label-sm text-on-surface-variant uppercase">TMT CPNS / PNS</p>
                        <p class="font-mono text-mono-md text-on-surface tabular-nums mt-0.5">01-12-2009 / 01-02-2011</p>
                    </div>
                    <div>
                        <p class="font-label text-label-sm text-on-surface-variant uppercase">Pejabat Penilai</p>
                        <p class="font-body text-body-md text-on-surface mt-0.5">Dr. H. Khairuddin Lubis, M.A.</p>
                    </div>
                </div>

                <div role="tabpanel" id="panel-klaim" aria-labelledby="tab-klaim" hidden
                    class="profile-panel flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="font-title text-title-md text-on-surface">Klaim Pimpinan Unit Kerja</p>
                        <p class="font-body text-body-sm text-on-surface-variant mt-0.5">Ajukan penetapan atau pembaruan
                            hak akses Pimpinan Unit Kerja (PLT/Definitif).</p>
                    </div>
                    <button type="button"
                        class="px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container font-label text-label-md">Ajukan
                        Klaim Pimpinan</button>
                </div>
            </div>
        </section>
    </section>
@endsection
