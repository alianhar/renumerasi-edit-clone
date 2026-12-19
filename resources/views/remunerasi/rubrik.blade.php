@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-remun-rubrik-page
        data-url-struktur="{{ route('remunerasi.struktur') }}"
        data-url-tarif="{{ route('remunerasi.data') }}"
        data-plafon="{{ $plafon ?? 200 }}">

        <x-page-header title="Rubrik Remunerasi"
            description="Lihat komponen IKI, skala predikat, serta Grade dan tarif remunerasi yang dihitung dari master."
            :breadcrumbs="[['label' => 'Remunerasi'], ['label' => 'Rubrik Remunerasi']]">
        </x-page-header>

        <article class="ds-card p-5 flex flex-col gap-2">
            <h2 class="font-title text-title-md text-on-surface">Dasar perhitungan</h2>
            <p class="font-body text-body-md text-on-surface">
                Bobot seluruh IKI dapat mencapai 200%. Skor IKI dibatasi oleh plafon pada Pengaturan Remunerasi.
                Predikat hanya menjadi keterangan; P2 tetap dihitung proporsional dari 70% dasar remunerasi dikalikan skor IKI ÷ 100.
            </p>
            <p class="font-body text-body-md text-on-surface">
                Status BKD Tidak Memenuhi (TM) menahan pembayaran P2, berapa pun skor IKI.
            </p>
        </article>

        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Bagian rubrik remunerasi">
            <button type="button" id="tab-struktur" role="tab" data-tab-view="struktur" aria-controls="panel-struktur"
                aria-selected="true"
                class="min-h-11 px-4 rounded-lg border border-primary bg-primary text-on-primary font-label text-label-lg">
                Struktur IKI
            </button>
            <button type="button" id="tab-predikat" role="tab" data-tab-view="predikat" aria-controls="panel-predikat"
                aria-selected="false"
                class="min-h-11 px-4 rounded-lg border border-outline-variant bg-surface-container-lowest text-on-surface font-label text-label-lg">
                Skala Predikat dan P2
            </button>
            <button type="button" id="tab-grade-tarif" role="tab" data-tab-view="grade-tarif" aria-controls="panel-grade-tarif"
                aria-selected="false"
                class="min-h-11 px-4 rounded-lg border border-outline-variant bg-surface-container-lowest text-on-surface font-label text-label-lg">
                Grade dan Tarif
            </button>
        </div>

        <section id="panel-struktur" role="tabpanel" aria-labelledby="tab-struktur" data-view-panel="struktur"
            class="flex flex-col gap-4">
            <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Kategori pegawai">
                @foreach ($aktorList as $aktor)
                    <button type="button" role="tab" data-tab-aktor="{{ $aktor->value }}"
                        aria-selected="{{ $aktor->value === 'dosen' ? 'true' : 'false' }}"
                        class="min-h-11 px-4 rounded-lg border font-label text-label-lg transition-colors {{ $aktor->value === 'dosen' ? 'border-primary bg-primary text-on-primary' : 'border-outline-variant bg-surface-container-lowest text-on-surface hover:bg-surface-container-low' }}">
                        {{ $aktor->label() }}
                    </button>
                @endforeach
            </div>
            <div class="flex flex-col gap-4" aria-live="polite">
                <p class="font-body text-body-md text-on-surface-variant" data-rubrik-state>Memuat rubrik…</p>
                <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 items-start" data-rubrik-list></div>
            </div>
        </section>

        <section id="panel-predikat" role="tabpanel" aria-labelledby="tab-predikat" data-view-panel="predikat"
            class="flex flex-col gap-4" hidden>
            <div class="px-4 py-3 rounded-lg border border-primary-container bg-primary-container text-on-primary-container">
                <p class="font-body text-body-md">
                    Pengali pada tabel menunjukkan skor IKI ÷ 100, bukan pengali kategori tetap. Predikat tidak mengubah formula.
                    Plafon aktif saat ini: <strong data-plafon-label>{{ number_format((float) ($plafon ?? 200), 2, ',', '.') }}%</strong>.
                    Pencairan P2 tetap mensyaratkan status BKD Memenuhi (M).
                </p>
            </div>
            <x-table-shell id="tabel-predikat-remunerasi" caption="Skala predikat dan pengali P2 remunerasi">
                <thead>
                    <tr>
                        <th>Predikat Kinerja</th>
                        <th>Rentang Skor IKI</th>
                        <th>Pengali P2 aktual</th>
                        <th>Keterangan dan dampak pencairan</th>
                    </tr>
                </thead>
            </x-table-shell>
        </section>

        <section id="panel-grade-tarif" role="tabpanel" aria-labelledby="tab-grade-tarif" data-view-panel="grade-tarif"
            class="flex flex-col gap-4" hidden>
            <p class="font-body text-body-md text-on-surface-variant">
                Tarif dihitung dari Nilai Jabatan (JV) × Price Index Rupiah (PIR). Daftar hanya memuat jabatan yang sudah memiliki Grade dan JV;
                ubah datanya melalui master Jabatan.
            </p>
            <x-table-shell id="tabel-grade-tarif-remunerasi" caption="Grade dan tarif jabatan remunerasi">
                <thead>
                    <tr>
                        <th>Jabatan</th>
                        <th>Grade</th>
                        <th>Nilai JV</th>
                        <th>P1 tetap / bulan</th>
                        <th>P2 dasar 100%</th>
                        <th>P2 pada plafon</th>
                    </tr>
                </thead>
            </x-table-shell>
        </section>
    </section>
@endsection

@section('script')
    <script src="{{ asset_v('js/remunerasi/rubrik.js') }}"></script>
@endsection
