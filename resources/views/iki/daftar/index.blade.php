@extends('layouts.template')

@php
    $adalahTendik = $aktorAktif === \App\Enums\AktorIki::Tendik;
    $judulHalaman = $adalahTendik
        ? 'Struktur Indikator Kinerja Individu (IKI) Tenaga Kependidikan'
        : 'Struktur Indikator Kinerja Individu (IKI) Dosen';
    $deskripsiHalaman = $adalahTendik
        ? 'Pemetaan klaster kinerja Tenaga Kependidikan (Tendik) ASN & BLU mencakup kepatuhan SKP, kedisiplinan & layanan prima, pengembangan kompetensi, serta kepakaran kelembagaan dengan plafon bobot maksimal 150%.'
        : 'Pemetaan klaster dan sub-komponen IKI Dosen (Tridharma), pemetaan kode IKU institusional, sumber bukti digital, serta plafon bobot maksimal 150% (80% SKP + 70% insentif).';
    $labelBreadcrumb = $adalahTendik ? 'IKI Tendik' : 'IKI Dosen';
    $tahunLabel = $tahunAktif ? 'TA '.$tahunAktif : 'TA Berjalan';
    $plafonTeks = number_format($stats['plafon_bobot'], 0, ',', '.').'%';
    $skpTeks = number_format($stats['bobot_skp'], 0, ',', '.').'%';
    $insentifTeks = number_format($stats['bobot_insentif'], 0, ',', '.').'%';
    $layananTeks = number_format($stats['bobot_layanan'], 0, ',', '.').'%';
@endphp

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-iki-page
        data-aktor-aktif="{{ $aktorAktif->value }}"
        data-url-data="{{ route('iki.data') }}"
        data-url-show="{{ route('iki.show', ['iki' => '__ID__']) }}"
        data-url-edit="{{ route('iki.edit', ['iki' => '__ID__']) }}"
        data-url-item="{{ route('iki.update', ['iki' => '__ID__']) }}"
        data-url-sub="{{ route('iki.sub.index', ['iki' => '__ID__']) }}"
        data-url-simulasi-struktur="{{ route('iki.simulasi.struktur') }}"
        data-url-simulasi="{{ route('iki.simulasi') }}">

        <x-page-header :title="$judulHalaman" :description="$deskripsiHalaman"
            :breadcrumbs="[['label' => 'Indikator Kinerja Individu'], ['label' => 'Daftar IKI'], ['label' => $labelBreadcrumb]]">
            <x-slot:actions>
                <x-button variant="secondary" icon="calculator" data-action="buka-simulasi">Input Capaian / Simulasi</x-button>
                <x-button icon="plus" :href="route('iki.create', ['aktor' => $aktorAktif->value])">Tambah IKI</x-button>
            </x-slot:actions>
        </x-page-header>

        {{-- Pill Filter Klaster --}}
        <div class="flex flex-wrap items-center gap-2" data-klaster-pills role="group" aria-label="Saring per klaster IKI">
            <button type="button" data-pill-klaster="" aria-pressed="true"
                class="min-h-11 px-3.5 rounded-lg border border-primary bg-primary text-on-primary font-label text-label-md">
                Semua Klaster ({{ $stats['jumlah_klaster'] }})
            </button>
            @foreach ($stats['klaster_pills'] as $pill)
                <button type="button" data-pill-klaster="{{ $pill['kode'] }}" aria-pressed="false"
                    class="min-h-11 px-3.5 rounded-lg border border-outline-variant bg-surface-container-lowest text-on-surface hover:bg-surface-container-low font-label text-label-md">
                    {{ $pill['label'] }}
                </button>
            @endforeach
        </div>

        {{-- 4 Kartu KPI Ringkasan (khusus Dosen vs Tendik, token warna aplikasi) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <article class="ds-card p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-on-surface-variant">
                        {{ $adalahTendik ? 'Plafon Bobot Tendik' : 'Plafon Skor Maksimal' }}
                    </span>
                    <x-lucide-gauge class="w-5 h-5 text-primary shrink-0" aria-hidden="true" />
                </div>
                <div class="flex items-baseline gap-2 flex-wrap">
                    <span class="font-headline text-display-lg-mobile text-primary tabular-nums" data-kpi-plafon>
                        {{ $plafonTeks }}
                    </span>
                    <span class="font-body text-body-sm text-on-surface-variant" data-kpi-plafon-ket>
                        {{ $skpTeks }} SKP + {{ $insentifTeks }} Insentif
                    </span>
                </div>
            </article>

            @if ($adalahTendik)
                <article class="ds-card p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-label text-label-md text-on-surface-variant">Bobot Disiplin &amp; Layanan</span>
                        <x-lucide-shield-check class="w-5 h-5 text-secondary shrink-0" aria-hidden="true" />
                    </div>
                    <div class="flex items-baseline gap-2 flex-wrap">
                        <span class="font-headline text-display-lg-mobile text-on-surface tabular-nums" data-kpi-layanan>
                            {{ $layananTeks }}
                        </span>
                        <span class="font-body text-body-sm text-on-surface-variant">IKI-T2 · Skor penuh ≥ 80%</span>
                    </div>
                </article>

                <article class="ds-card p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-label text-label-md text-on-surface-variant">Standar Pengembangan</span>
                        <x-lucide-badge-check class="w-5 h-5 text-success shrink-0" aria-hidden="true" />
                    </div>
                    <div class="flex items-baseline gap-2 flex-wrap">
                        <span class="font-headline text-display-lg-mobile text-on-surface tabular-nums">
                            24 JP / 5 SK
                        </span>
                        <span class="font-body text-body-sm text-on-surface-variant">BNSP/Diklat &amp; Tim Prioritas</span>
                    </div>
                </article>
            @else
                <article class="ds-card p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-label text-label-md text-on-surface-variant">Total Klaster &amp; Sub-IKI</span>
                        <x-lucide-list-tree class="w-5 h-5 text-secondary shrink-0" aria-hidden="true" />
                    </div>
                    <div class="flex items-baseline gap-2 flex-wrap">
                        <span class="font-headline text-display-lg-mobile text-on-surface tabular-nums" data-kpi-klaster>
                            {{ $stats['jumlah_klaster'] }} / {{ $stats['jumlah_komponen'] }}
                        </span>
                        <span class="font-body text-body-sm text-on-surface-variant">Klaster / Komponen</span>
                    </div>
                </article>

                <article class="ds-card p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-label text-label-md text-on-surface-variant">Cakupan Kode IKU</span>
                        <x-lucide-target class="w-5 h-5 text-success shrink-0" aria-hidden="true" />
                    </div>
                    <div class="flex items-baseline gap-2 flex-wrap">
                        <span class="font-headline text-display-lg-mobile text-on-surface tabular-nums" data-kpi-iku>
                            {{ $stats['jumlah_iku'] }}
                        </span>
                        <span class="font-mono text-mono-sm text-on-surface-variant">Kode IKU terpetakan</span>
                    </div>
                </article>
            @endif

            <article class="ds-card p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-on-surface-variant">
                        {{ $adalahTendik ? 'Ekosistem Bukti Tendik' : 'Ekosistem Bukti Digital' }}
                    </span>
                    <x-lucide-database class="w-5 h-5 text-tertiary shrink-0" aria-hidden="true" />
                </div>
                <div class="flex flex-col gap-0.5">
                    <span class="font-title text-title-md text-on-surface truncate" data-kpi-sistem>
                        {{ implode(' · ', $stats['sistem_ringkas']) ?: 'Belum diisi' }}
                    </span>
                    <span class="font-body text-body-sm text-on-surface-variant" data-kpi-sistem-total>
                        {{ $stats['jumlah_sistem'] }} sistem sumber bukti
                    </span>
                </div>
            </article>
        </div>

        {{-- Banner Info Periode --}}
        <div class="px-4 py-3 rounded-xl bg-primary-container/50 border border-outline-variant flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 font-body text-body-sm text-on-surface">
                <span class="ds-badge ds-badge-primary font-mono">{{ $tahunLabel }}</span>
                <span class="font-label text-label-md text-on-primary-container">Pedoman BLU 2026–2029</span>
                <span class="text-on-surface-variant" aria-hidden="true">•</span>
                <span class="text-on-surface-variant">
                    {{ $adalahTendik
                        ? 'Kepatuhan SKP, mutu layanan prima, kompetensi profesional, dan kepakaran Tendik.'
                        : 'Penyelarasan klaster Tridharma IKI Dosen dengan kode IKU.UINSU, SISTER, dan SIAKAD.' }}
                </span>
            </div>
            <span class="font-body text-body-sm text-on-surface-variant">
                Klik tombol <strong>Lihat</strong> untuk rincian kriteria &amp; pemetaan IKU
            </span>
        </div>

        {{-- Tabel 6 Kolom + Aksi + Footer Total --}}
        <x-table-shell id="tabel-iki" :caption="$judulHalaman">
            <thead>
                <tr>
                    <th>{{ $adalahTendik ? 'Kode & Klaster Tendik' : 'Kode & Klaster IKI' }}</th>
                    <th>Sifat Komponen</th>
                    <th>{{ $adalahTendik ? 'Kriteria & Target Layanan' : 'Kriteria Penilaian & Standar Kinerja' }}</th>
                    <th>Pemetaan Kode IKU</th>
                    <th>Sistem Bukti</th>
                    <th>Bobot</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tfoot>
                <tr class="bg-primary-container/40 border-t border-outline-variant">
                    <td colspan="5" class="px-4 py-3 text-right font-title text-title-md text-on-primary-container">
                        {{ $adalahTendik
                            ? 'Total Akumulasi Bobot Maksimal IKI Tendik (IKI-T1 s.d. IKI-T5)'
                            : 'Total Akumulasi Bobot Maksimal IKI Dosen (IKI-1 s.d. IKI-5)' }}
                    </td>
                    <td class="px-4 py-3 text-right font-headline text-title-lg text-primary tabular-nums whitespace-nowrap" data-footer-total-bobot>
                        {{ $plafonTeks }}
                    </td>
                    <td class="px-4 py-3"></td>
                </tr>
            </tfoot>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    @include('iki.daftar.partials.modal-detail')
    @include('iki.daftar.partials.modal-simulasi')
@endpush

@section('script')
    <script src="{{ asset_v('js/iki/daftar.js') }}"></script>
@endsection
