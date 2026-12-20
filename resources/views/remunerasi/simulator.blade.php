@extends('layouts.template')

@php
    $plafonPersen = (float) ($plafon ?? 200);
    $angka = fn ($nilai, int $desimal = 2) => rtrim(rtrim(number_format((float) $nilai, $desimal, ',', '.'), '0'), ',');
    $bidangBkd = [
        ['kunci' => 'sks_pendidikan', 'label' => 'Pendidikan', 'ikon' => 'graduation-cap', 'min' => $ambang_bkd['bkd_min_pendidikan_sks'] ?? null],
        ['kunci' => 'sks_penelitian', 'label' => 'Penelitian', 'ikon' => 'flask-conical', 'min' => $ambang_bkd['bkd_min_penelitian_sks'] ?? null],
        ['kunci' => 'sks_pkm', 'label' => 'Pengabdian (PkM)', 'ikon' => 'hand-heart', 'min' => $ambang_bkd['bkd_min_pkm_sks'] ?? null],
        ['kunci' => 'sks_penunjang', 'label' => 'Penunjang', 'ikon' => 'layers', 'min' => $ambang_bkd['bkd_min_penunjang_sks'] ?? null],
    ];
@endphp

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-remun-page
        data-aktor-aktif="dosen"
        data-tahun="{{ $tahun ?? '' }}"
        data-plafon="{{ $plafonPersen }}"
        data-ambang-bkd='@json($ambang_bkd)'
        data-pesan-bkd-tm="{{ $pesan_bkd_tm ?? '' }}"
        data-url-data="{{ route('remunerasi.data') }}"
        data-url-struktur="{{ route('remunerasi.struktur') }}"
        data-url-simulasi="{{ route('remunerasi.simulasi') }}"
        data-url-perbandingan="{{ route('remunerasi.perbandingan.index') }}"
        data-url-simpan-perbandingan="{{ route('remunerasi.perbandingan.store') }}"
        data-url-hapus-perbandingan="{{ route('remunerasi.perbandingan.destroy', ['id' => '__ID__']) }}">

        <x-page-header title="Simulator Remunerasi"
            description="Pilih jabatan, isi simulasi BKD, atur capaian IKI, lalu lihat P1, P2 dan total yang diterima per bulan."
            :breadcrumbs="[['label' => 'Remunerasi'], ['label' => 'Simulator']]">
        </x-page-header>

        {{-- Ringkasan periode --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <article class="ds-card p-4 flex items-start gap-3">
                <span class="shrink-0 w-10 h-10 rounded-lg bg-primary-container text-on-primary-container grid place-items-center">
                    <x-lucide-calendar-range class="w-5 h-5" aria-hidden="true" />
                </span>
                <div class="min-w-0">
                    <p class="font-label text-label-md text-on-surface-variant">Tahun anggaran</p>
                    <p class="font-headline text-headline-sm text-on-surface" data-periode-remun>{{ $tahun ?? 'Belum dipilih' }}</p>
                </div>
            </article>
            <article class="ds-card p-4 flex items-start gap-3">
                <span class="shrink-0 w-10 h-10 rounded-lg bg-primary-container text-on-primary-container grid place-items-center">
                    <x-lucide-coins class="w-5 h-5" aria-hidden="true" />
                </span>
                <div class="min-w-0">
                    <p class="font-label text-label-md text-on-surface-variant">PIR (Rp per poin JV)</p>
                    <p class="font-headline text-headline-sm text-on-surface font-mono tabular-nums">
                        {{ $pir !== null ? number_format((float) $pir, 0, ',', '.') : 'Belum diatur' }}
                    </p>
                </div>
            </article>
            <article class="ds-card p-4 flex items-start gap-3">
                <span class="shrink-0 w-10 h-10 rounded-lg bg-warning-container text-on-warning-container grid place-items-center">
                    <x-lucide-gauge class="w-5 h-5" aria-hidden="true" />
                </span>
                <div class="min-w-0">
                    <p class="font-label text-label-md text-on-surface-variant">Plafon skor IKI</p>
                    <p class="font-headline text-headline-sm text-on-surface font-mono tabular-nums">{{ $angka($plafonPersen) }}%</p>
                    <p class="font-body text-body-sm text-on-surface-variant" data-info-bobot-skema>Bobot maks. skema: –</p>
                </div>
            </article>
            <article class="ds-card p-4 flex items-start gap-3">
                <span class="shrink-0 w-10 h-10 rounded-lg bg-secondary-container text-on-secondary-container grid place-items-center">
                    <x-lucide-sigma class="w-5 h-5" aria-hidden="true" />
                </span>
                <div class="min-w-0">
                    <p class="font-label text-label-md text-on-surface-variant">Rumus</p>
                    <p class="font-body text-body-sm text-on-surface">
                        Dasar = JV × PIR<br>
                        P1 = 30% × dasar<br>
                        P2 = 70% × dasar × skor ÷ 100
                    </p>
                </div>
            </article>
        </div>

        @unless ($konfigurasi_lengkap)
            <div class="p-4 rounded-lg border border-warning bg-warning-container flex flex-wrap items-center justify-between gap-3" role="status">
                <p class="flex items-center gap-2 font-body text-body-md text-on-warning-container">
                    <x-lucide-triangle-alert class="w-5 h-5 shrink-0" aria-hidden="true" />
                    PIR belum diatur. Isi PIR sebelum menjalankan simulasi remunerasi.
                </p>
                <x-button href="{{ route('remunerasi.pengaturan.index') }}" variant="secondary" icon="settings">Buka Pengaturan</x-button>
            </div>
        @endunless

        {{-- Tab kategori --}}
        <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Kategori pegawai">
            @foreach ($aktorList as $aktor)
                <button type="button" role="tab" data-tab-aktor="{{ $aktor->value }}"
                    aria-selected="{{ $aktor->value === 'dosen' ? 'true' : 'false' }}"
                    class="min-h-11 px-4 rounded-lg border font-label text-label-lg transition-colors inline-flex items-center gap-2 {{ $aktor->value === 'dosen' ? 'border-primary bg-primary text-on-primary' : 'border-outline-variant bg-surface-container-lowest text-on-surface hover:bg-surface-container-low' }}">
                    @if ($aktor->value === 'dosen')
                        <x-lucide-graduation-cap class="w-4 h-4" aria-hidden="true" />
                    @else
                        <x-lucide-briefcase class="w-4 h-4" aria-hidden="true" />
                    @endif
                    {{ $aktor->label() }}
                </button>
            @endforeach
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
            <div class="xl:col-span-7 flex flex-col gap-6">

                {{-- 1. Jabatan --}}
                <section class="ds-card p-5 flex flex-col gap-4">
                    <header class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-full bg-primary text-on-primary grid place-items-center font-label text-label-lg">1</span>
                        <div>
                            <h2 class="font-title text-title-lg text-on-surface flex items-center gap-2">
                                <x-lucide-badge-check class="w-5 h-5 text-primary" aria-hidden="true" /> Jabatan
                            </h2>
                            <p class="font-body text-body-sm text-on-surface-variant">Nominal ditentukan oleh nilai jabatan (JV) dan grade, bukan oleh orangnya.</p>
                        </div>
                    </header>
                    <div class="flex flex-col gap-1.5">
                        <label for="remun-jabatan" class="font-label text-label-lg text-on-surface">Jabatan yang disimulasikan</label>
                        <select id="remun-jabatan" class="ds-input" data-jabatan-select disabled>
                            <option value="">Memuat pilihan jabatan…</option>
                        </select>
                        <p class="font-body text-body-sm text-on-surface-variant" data-rubrik-state aria-live="polite">Memuat pilihan jabatan…</p>
                    </div>
                    <div class="grid grid-cols-3 gap-3" data-jabatan-info hidden>
                        <div class="p-3 rounded-lg bg-surface-container-low">
                            <p class="font-label text-label-sm text-on-surface-variant flex items-center gap-1"><x-lucide-award class="w-3.5 h-3.5" aria-hidden="true" /> Grade</p>
                            <p class="font-title text-title-md text-on-surface" data-info-grade>–</p>
                        </div>
                        <div class="p-3 rounded-lg bg-surface-container-low">
                            <p class="font-label text-label-sm text-on-surface-variant flex items-center gap-1"><x-lucide-hash class="w-3.5 h-3.5" aria-hidden="true" /> Nilai JV</p>
                            <p class="font-title text-title-md text-on-surface font-mono tabular-nums" data-info-jv>–</p>
                        </div>
                        <div class="p-3 rounded-lg bg-surface-container-low">
                            <p class="font-label text-label-sm text-on-surface-variant flex items-center gap-1"><x-lucide-wallet class="w-3.5 h-3.5" aria-hidden="true" /> Dasar / bulan</p>
                            <p class="font-title text-title-md text-on-surface font-mono tabular-nums" data-info-dasar>–</p>
                        </div>
                    </div>
                </section>

                {{-- 2. Simulasi BKD (dosen saja) --}}
                <section class="ds-card p-5 flex flex-col gap-4" data-panel-bkd>
                    <header class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-full bg-primary text-on-primary grid place-items-center font-label text-label-lg">2</span>
                            <div>
                                <h2 class="font-title text-title-lg text-on-surface flex items-center gap-2">
                                    <x-lucide-clipboard-check class="w-5 h-5 text-primary" aria-hidden="true" /> Simulasi BKD
                                </h2>
                                <p class="font-body text-body-sm text-on-surface-variant">Status M/TM dihitung otomatis dari SKS, dengan aturan yang sama seperti halaman Ketentuan BKD.</p>
                            </div>
                        </div>
                        <span class="ds-badge ds-badge-neutral inline-flex items-center gap-1" data-bkd-badge>
                            <x-lucide-circle-help class="w-3.5 h-3.5" aria-hidden="true" /> <span data-bkd-badge-label>Belum diisi</span>
                        </span>
                    </header>

                    @if ($ambang_bkd)
                        <div class="flex flex-col gap-1.5">
                            <span class="font-label text-label-lg text-on-surface">Klasifikasi dosen</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2" role="radiogroup" aria-label="Klasifikasi dosen">
                                <label class="flex items-start gap-3 p-3 rounded-lg border border-outline-variant cursor-pointer has-[:checked]:border-primary has-[:checked]:bg-primary-container/40">
                                    <input type="radio" name="klasifikasi_dosen" value="dosen_murni" checked data-bkd-klasifikasi class="mt-1 w-4 h-4 accent-primary">
                                    <span>
                                        <span class="font-label text-label-lg text-on-surface flex items-center gap-1.5"><x-lucide-book-open class="w-4 h-4" aria-hidden="true" /> Dosen Murni (DM)</span>
                                        <span class="font-body text-body-sm text-on-surface-variant">Wajib Pendidikan + Penelitian min. {{ $angka($ambang_bkd['bkd_dm_min_dik_lit_sks']) }} SKS.</span>
                                    </span>
                                </label>
                                <label class="flex items-start gap-3 p-3 rounded-lg border border-outline-variant cursor-pointer has-[:checked]:border-primary has-[:checked]:bg-primary-container/40">
                                    <input type="radio" name="klasifikasi_dosen" value="dosen_tugas_tambahan" data-bkd-klasifikasi class="mt-1 w-4 h-4 accent-primary">
                                    <span>
                                        <span class="font-label text-label-lg text-on-surface flex items-center gap-1.5"><x-lucide-building-2 class="w-4 h-4" aria-hidden="true" /> Dosen Tugas Tambahan (DTT)</span>
                                        <span class="font-body text-body-sm text-on-surface-variant">Tugas tambahan dihitung di Penunjang; tanpa syarat Dik + Lit.</span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                            @foreach ($bidangBkd as $bidang)
                                <div class="flex flex-col gap-1.5">
                                    <label for="bkd-{{ $bidang['kunci'] }}" class="font-label text-label-md text-on-surface flex items-center gap-1.5">
                                        <x-dynamic-component :component="'lucide-'.$bidang['ikon']" class="w-4 h-4 text-primary" aria-hidden="true" />
                                        {{ $bidang['label'] }}
                                    </label>
                                    <input id="bkd-{{ $bidang['kunci'] }}" type="number" inputmode="decimal" min="0" max="30" step="0.25" value="0"
                                        class="ds-input text-right font-mono tabular-nums" data-bkd-sks="{{ $bidang['kunci'] }}">
                                    <span class="font-body text-body-sm text-on-surface-variant">min. {{ $angka($bidang['min']) }} SKS</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 p-3 rounded-lg bg-surface-container-low">
                            <p class="font-body text-body-md text-on-surface flex items-center gap-2">
                                <x-lucide-calculator class="w-4 h-4 text-on-surface-variant" aria-hidden="true" />
                                Total <span class="font-mono font-semibold tabular-nums" data-bkd-total>0</span> SKS
                                <span class="text-on-surface-variant">(rentang {{ $angka($ambang_bkd['bkd_min_total_sks']) }}–{{ $angka($ambang_bkd['bkd_max_total_sks']) }})</span>
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" data-bkd-preset="minimal"
                                    class="min-h-9 px-3 rounded-lg border border-primary bg-primary-container text-on-primary-container font-label text-label-md inline-flex items-center gap-1.5">
                                    <x-lucide-wand-sparkles class="w-4 h-4" aria-hidden="true" /> Isi minimal memenuhi
                                </button>
                                <button type="button" data-bkd-preset="kosong"
                                    class="min-h-9 px-3 rounded-lg border border-outline-variant bg-surface-container-lowest text-on-surface font-label text-label-md inline-flex items-center gap-1.5">
                                    <x-lucide-rotate-ccw class="w-4 h-4" aria-hidden="true" /> Kosongkan
                                </button>
                            </div>
                        </div>

                        <ul class="grid grid-cols-1 sm:grid-cols-2 gap-1.5" data-bkd-cek aria-live="polite"></ul>
                    @else
                        <p class="p-3 rounded-lg bg-warning-container text-on-warning-container font-body text-body-md flex items-center gap-2">
                            <x-lucide-triangle-alert class="w-5 h-5 shrink-0" aria-hidden="true" />
                            Ketentuan BKD belum diatur di Pengaturan Remunerasi, jadi status M/TM belum bisa dihitung.
                        </p>
                    @endif
                </section>

                {{-- 3. Capaian IKI --}}
                <section class="ds-card p-5 flex flex-col gap-4">
                    <header class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-full bg-primary text-on-primary grid place-items-center font-label text-label-lg" data-nomor-iki>3</span>
                            <div>
                                <h2 class="font-title text-title-lg text-on-surface flex items-center gap-2">
                                    <x-lucide-target class="w-5 h-5 text-primary" aria-hidden="true" /> Capaian IKI
                                </h2>
                                <p class="font-body text-body-sm text-on-surface-variant">Geser atau pilih capaian. Batang di kanan tiap klaster menunjukkan kontribusinya ke skor.</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2" role="group" aria-label="Preset capaian">
                            <button type="button" data-preset-skor="maksimal" disabled
                                class="min-h-9 px-3 rounded-lg border border-primary bg-primary-container text-on-primary-container font-label text-label-md inline-flex items-center gap-1.5">
                                <x-lucide-trending-up class="w-4 h-4" aria-hidden="true" /> Capaian maksimal
                            </button>
                            <button type="button" data-preset-skor="reset" disabled
                                class="min-h-9 px-3 rounded-lg border border-outline-variant bg-surface-container-lowest text-on-surface font-label text-label-md inline-flex items-center gap-1.5">
                                <x-lucide-rotate-ccw class="w-4 h-4" aria-hidden="true" /> Atur ulang
                            </button>
                        </div>
                    </header>

                    <p class="px-4 py-3 rounded-md bg-primary-container text-on-primary-container font-body text-body-md flex items-center gap-2"
                        role="status" data-pilih-jabatan-hint>
                        <x-lucide-info class="w-4 h-4 shrink-0" aria-hidden="true" />
                        <span data-pilih-jabatan-teks>Pilih jabatan terlebih dahulu untuk mengaktifkan capaian IKI.</span>
                    </p>
                    <div class="flex flex-col gap-3" data-simulasi-daftar aria-live="polite">
                        <p class="font-body text-body-md text-on-surface-variant">Memuat komponen IKI…</p>
                    </div>
                </section>
            </div>

            {{-- Hasil --}}
            <aside class="xl:col-span-5 flex flex-col gap-4 xl:sticky xl:top-6" data-hasil-remun aria-live="polite">
                <section class="ds-card p-5 flex flex-col gap-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <h2 class="font-headline text-headline-sm text-on-surface flex items-center gap-2">
                            <x-lucide-receipt class="w-5 h-5 text-primary" aria-hidden="true" /> Hasil estimasi
                        </h2>
                        <span class="ds-badge ds-badge-neutral" data-hasil-predikat>Belum dihitung</span>
                    </div>

                    <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-simulasi-error></p>

                    {{-- Skor --}}
                    <div class="flex flex-col gap-2">
                        <div class="flex items-end justify-between gap-3">
                            <div>
                                <p class="font-label text-label-md text-on-surface-variant">Total skor IKI</p>
                                <p class="font-display text-display-sm text-primary font-mono tabular-nums leading-none" data-hasil-skor>–</p>
                            </div>
                            <div class="text-right font-body text-body-sm text-on-surface-variant">
                                <p>SKP <span class="font-mono tabular-nums text-on-surface" data-hasil-skp>–</span></p>
                                <p>Insentif <span class="font-mono tabular-nums text-on-surface" data-hasil-insentif>–</span></p>
                            </div>
                        </div>
                        <div class="relative h-3 rounded-full bg-surface-container-high overflow-visible" data-skor-bar aria-hidden="true">
                            <div class="absolute inset-y-0 left-0 rounded-full bg-primary transition-[width] duration-300" style="width:0%" data-skor-isi></div>
                            @foreach ([70, 90, 110, 130] as $penanda)
                                @if ($penanda < $plafonPersen)
                                    <span class="absolute -top-1 -bottom-1 w-px bg-on-surface-variant/60" style="left: {{ $penanda / $plafonPersen * 100 }}%"></span>
                                @endif
                            @endforeach
                            <span class="absolute -top-1.5 -bottom-1.5 w-0.5 bg-warning hidden" data-penanda-bobot></span>
                        </div>
                        <div class="relative h-4 font-label text-label-sm text-on-surface-variant tabular-nums" aria-hidden="true">
                            <span class="absolute left-0">0</span>
                            @foreach ([70, 90, 110, 130] as $penanda)
                                @if ($penanda < $plafonPersen)
                                    <span class="absolute -translate-x-1/2" style="left: {{ $penanda / $plafonPersen * 100 }}%">{{ $penanda }}</span>
                                @endif
                            @endforeach
                            <span class="absolute right-0">{{ $angka($plafonPersen) }}</span>
                        </div>
                        <p class="font-body text-body-sm text-on-surface-variant flex items-center gap-1.5" data-predikat-berikutnya>
                            <x-lucide-sparkles class="w-4 h-4 shrink-0" aria-hidden="true" />
                            <span data-predikat-berikutnya-teks>Kurang 70 Cukup · 90 Baik · 110 Sangat Baik · 130 Istimewa</span>
                        </p>
                    </div>

                    {{-- Banner BKD --}}
                    <div class="hidden p-3 rounded-lg flex items-start gap-2" data-bkd-banner role="status">
                        <span data-bkd-banner-ikon-ok class="hidden"><x-lucide-circle-check class="w-5 h-5 shrink-0" aria-hidden="true" /></span>
                        <span data-bkd-banner-ikon-tm class="hidden"><x-lucide-octagon-x class="w-5 h-5 shrink-0" aria-hidden="true" /></span>
                        <div class="flex flex-col gap-1">
                            <p class="font-body text-body-md" data-status-pencairan>Pilih jabatan dan isi capaian untuk menghitung estimasi.</p>
                            <p class="font-body text-body-sm hidden" data-p2-hilang></p>
                        </div>
                    </div>
                    <p class="font-body text-body-sm text-on-surface-variant" data-status-awal>Pilih jabatan dan isi capaian untuk menghitung estimasi.</p>

                    {{-- Rincian --}}
                    <dl class="flex flex-col gap-2.5 border-t border-outline-variant pt-4">
                        <div class="flex justify-between gap-3">
                            <dt class="font-body text-body-md text-on-surface-variant flex items-center gap-1.5"><x-lucide-wallet class="w-4 h-4" aria-hidden="true" /> Dasar (JV × PIR)</dt>
                            <dd class="font-mono text-body-md text-on-surface tabular-nums" data-hasil-dasar>–</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="font-body text-body-md text-on-surface-variant flex items-center gap-1.5"><x-lucide-lock class="w-4 h-4" aria-hidden="true" /> P1 tetap (30%)</dt>
                            <dd class="font-mono text-body-md text-on-surface tabular-nums" data-hasil-p1>–</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="font-body text-body-md text-on-surface-variant flex items-center gap-1.5"><x-lucide-trending-up class="w-4 h-4" aria-hidden="true" /> P2 kinerja (70% × skor)</dt>
                            <dd class="font-mono text-body-md text-on-surface tabular-nums" data-hasil-p2>–</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="font-body text-body-sm text-on-surface-variant pl-5">P2 jika skor di plafon</dt>
                            <dd class="font-mono text-body-sm text-on-surface-variant tabular-nums" data-hasil-p2-plafon>–</dd>
                        </div>
                        <div class="flex justify-between items-end gap-3 border-t border-outline-variant pt-3">
                            <dt class="font-title text-title-md text-on-surface flex items-center gap-1.5"><x-lucide-banknote class="w-5 h-5 text-primary" aria-hidden="true" /> Total / bulan</dt>
                            <dd class="font-mono text-headline-sm text-primary tabular-nums" data-hasil-total>–</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="font-body text-body-sm text-on-surface-variant pl-6">Proyeksi 6 bulan (1 semester)</dt>
                            <dd class="font-mono text-body-sm text-on-surface-variant tabular-nums" data-hasil-semester>–</dd>
                        </div>
                    </dl>

                    <p class="font-body text-body-sm text-on-surface-variant flex items-start gap-1.5">
                        <x-lucide-shield-alert class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true" />
                        Hasil hanya simulasi, bukan penetapan hak bayar. Verifikasi BKD, bukti IKI dan ketentuan resmi tetap berlaku.
                    </p>

                    <div class="flex flex-col gap-2 border-t border-outline-variant pt-4">
                        <label for="remun-nama-skenario" class="font-label text-label-lg text-on-surface">Nama skenario (opsional)</label>
                        <input id="remun-nama-skenario" type="text" maxlength="120" class="ds-input"
                            data-nama-skenario placeholder="Contoh: DM, BKD pas 12 SKS, publikasi terpenuhi">
                        <x-button type="button" icon="bookmark-plus" data-simpan-perbandingan disabled>
                            Simpan untuk perbandingan
                        </x-button>
                    </div>
                </section>
            </aside>
        </div>

        <section class="ds-card p-5 flex flex-col gap-4">
            <div>
                <h2 class="font-headline text-headline-sm text-on-surface flex items-center gap-2">
                    <x-lucide-git-compare-arrows class="w-5 h-5 text-primary" aria-hidden="true" /> Daftar perbandingan saya
                </h2>
                <p class="font-body text-body-sm text-on-surface-variant">Hasil disimpan untuk akun Anda dan hanya dapat dilihat oleh Anda.</p>
            </div>
            <x-table-shell id="tabel-perbandingan-remunerasi" caption="Daftar perbandingan simulasi remunerasi">
                <thead>
                    <tr>
                        <th>Nama skenario</th>
                        <th>TA</th>
                        <th>Kategori</th>
                        <th>Jabatan</th>
                        <th>Skor IKI</th>
                        <th>Predikat</th>
                        <th>Status BKD</th>
                        <th>P1 / bulan</th>
                        <th>P2</th>
                        <th>Total / bulan</th>
                        <th>Disimpan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
            </x-table-shell>
        </section>
    </section>
@endsection

@section('script')
    <script src="{{ asset_v('js/remunerasi/simulator.js') }}"></script>
@endsection
