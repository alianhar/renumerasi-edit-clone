@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-remun-rubrik-page
        data-url-data="{{ route('remunerasi.data') }}">

        <x-page-header title="Rubrik Remunerasi Dosen"
            description="Lihat tarif P1 dan P2 berdasarkan jabatan dan grade BLU pada tahun anggaran terpilih."
            :breadcrumbs="[['label' => 'Remunerasi'], ['label' => 'Rubrik Remunerasi Dosen']]">
        </x-page-header>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <article class="ds-card p-5 flex flex-col gap-2">
                <h2 class="font-title text-title-md text-on-surface">Tahun anggaran</h2>
                <p class="font-headline text-headline-md text-primary" data-periode-remun>{{ $tahun ?? 'Belum dipilih' }}</p>
                <p class="font-body text-body-md text-on-surface-variant">
                    Indeks penyesuaian P2:
                    <span class="font-mono tabular-nums" data-indeks-remun>{{ $indeks ? number_format((float) $indeks, 2, ',', '.') . '×' : 'Belum tersedia' }}</span>
                </p>
            </article>
            <article class="ds-card p-5 flex flex-col gap-2 bg-warning-container">
                <h2 class="font-title text-title-md text-on-warning-container">Catatan rubrik</h2>
                <p class="font-body text-body-md text-on-warning-container">
                    Target IKI-3A dan ketentuan BKD merupakan panduan dari data yang tersedia. Target publikasi belum menjadi syarat otomatis dalam perhitungan.
                </p>
                <p class="font-body text-body-md text-on-warning-container">
                    Batas simulasi saat ini 150%. Pengali 200% tetap terkunci sampai syarat resmi ditetapkan.
                </p>
            </article>
        </div>

        <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Kategori rubrik">
            @foreach ($aktorList as $aktor)
                <button type="button" role="tab" data-tab-aktor="{{ $aktor->value }}"
                    aria-selected="{{ $aktor->value === 'dosen' ? 'true' : 'false' }}"
                    class="min-h-11 px-4 rounded-lg border font-label text-label-lg transition-colors {{ $aktor->value === 'dosen' ? 'border-primary bg-primary text-on-primary' : 'border-outline-variant bg-surface-container-lowest text-on-surface hover:bg-surface-container-low' }}">
                    {{ $aktor->label() }}
                </button>
            @endforeach
        </div>

        <section class="ds-card p-5 flex flex-col gap-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-headline text-headline-md text-on-surface">Tarif remunerasi</h2>
                    <p class="font-body text-body-sm text-on-surface-variant">
                        Dasar remunerasi dihitung dari Nilai Jabatan (JV) × Price Index Rupiah (PIR). P1 adalah 30% dari dasar; P2 mengikuti skor IKI dan status BKD.
                    </p>
                </div>
                <p class="font-body text-body-sm text-on-surface-variant" data-rubrik-state aria-live="polite">
                    Memuat rubrik…
                </p>
            </div>

            <x-table-shell id="tabel-rubrik-remunerasi" caption="Rubrik tarif remunerasi">
                <thead>
                    <tr>
                        <th>Jabatan</th>
                        <th>Grade BLU</th>
                        <th>Nilai JV</th>
                        <th>PIR</th>
                        <th>Jumlah remun 100%</th>
                        <th>P1 tetap / bulan</th>
                        <th>P2 dasar</th>
                        <th>P2 plafon 150%</th>
                        <th>Target IKI-3A</th>
                        <th>Syarat BKD</th>
                        <th>Batas P2</th>
                    </tr>
                </thead>
            </x-table-shell>
        </section>
    </section>
@endsection

@section('script')
    <script src="{{ asset_v('js/remunerasi/rubrik.js') }}"></script>
@endsection
