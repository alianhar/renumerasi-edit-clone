@extends('layouts.template')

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

        <x-page-header title="Struktur Indikator Kinerja Individu (IKI)"
            description="Pemetaan klaster dan sub-komponen IKI, kode IKU terkait, sistem bukti digital, serta plafon bobot maksimal 150% (80% SKP + 70% insentif)."
            :breadcrumbs="[['label' => 'Indikator Kinerja Individu'], ['label' => 'Daftar IKI']]">
            <x-slot:actions>
                <x-button variant="secondary" icon="calculator" data-action="buka-simulasi">Input Capaian / Simulasi</x-button>
                <x-button icon="plus" :href="route('iki.create')">Tambah IKI</x-button>
            </x-slot:actions>
        </x-page-header>

        {{-- Baris Tab Skema Pegawai (Dosen / Tendik) + Pill Filter Klaster --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-surface-container-low border border-outline-variant"
                role="tablist" aria-label="Skema pegawai IKI">
                @foreach ($aktorList as $aktor)
                    @php $aktif = $aktor === $aktorAktif; @endphp
                    <button type="button" role="tab" data-tab-aktor="{{ $aktor->value }}"
                        aria-selected="{{ $aktif ? 'true' : 'false' }}"
                        class="min-h-11 px-4 rounded-lg font-label text-label-lg transition-colors {{ $aktif ? 'bg-primary text-on-primary' : 'text-on-surface hover:bg-surface-container' }}">
                        {{ $aktor === \App\Enums\AktorIki::Dosen ? 'IKI Dosen' : 'IKI Tendik' }}
                    </button>
                @endforeach
            </div>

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
        </div>

        {{-- 4 Kartu KPI Ringkasan (mengikuti tata letak prototipe AI Studio, token warna aplikasi) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <article class="ds-card p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-on-surface-variant">Plafon Skor Maksimal</span>
                    <x-lucide-gauge class="w-5 h-5 text-primary shrink-0" aria-hidden="true" />
                </div>
                <div class="flex items-baseline gap-2 flex-wrap">
                    <span class="font-headline text-display-lg-mobile text-primary tabular-nums" data-kpi-plafon>
                        {{ number_format($stats['plafon_bobot'], 0, ',', '.') }}%
                    </span>
                    <span class="font-body text-body-sm text-on-surface-variant">80% SKP + 70% Insentif</span>
                </div>
            </article>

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

            <article class="ds-card p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-on-surface-variant">Ekosistem Bukti Digital</span>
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

        {{-- Tabel 6 Kolom + Aksi: menampilkan seluruh komponen (mandiri + sub IKI) langsung --}}
        <x-table-shell id="tabel-iki" caption="Daftar Indikator Kinerja Individu">
            <thead>
                <tr>
                    <th>Kode &amp; Klaster IKI</th>
                    <th>Sifat Komponen</th>
                    <th>Kriteria Penilaian &amp; Standar Kinerja</th>
                    <th>Pemetaan Kode IKU</th>
                    <th>Sistem Bukti</th>
                    <th>Bobot</th>
                    <th>Aksi</th>
                </tr>
            </thead>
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
