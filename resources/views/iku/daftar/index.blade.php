@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-iku-page
        data-terkunci="{{ $tahun->terkunci ? '1' : '0' }}"
        data-tahun="{{ $tahun->tahun }}"
        data-url-data="{{ route('iku.daftar.data') }}"
        data-url-show="{{ route('iku.daftar.show', ['iku' => '__ID__']) }}"
        data-url-edit="{{ route('iku.daftar.edit', ['iku' => '__ID__']) }}"
        data-url-item="{{ route('iku.daftar.update', ['iku' => '__ID__']) }}"
        data-url-salin="{{ route('iku.daftar.salin') }}"
        data-url-simulasi="{{ route('iku.daftar.simulasi', ['iku' => '__ID__']) }}"
        data-url-realisasi="{{ route('iku.daftar.realisasi', ['iku' => '__ID__']) }}"
        data-url-unit="{{ route('iku.unit.index', ['iku' => '__ID__']) }}">

        <x-page-header title="Daftar IKU"
            description="Indikator Kinerja Utama untuk tahun anggaran yang dipilih di bagian atas halaman. Ganti tahun lewat tombol tahun di pojok kiri atas."
            :breadcrumbs="[['label' => 'Indikator Kinerja Utama'], ['label' => 'Daftar IKU']]">
            <x-slot:actions>
                @unless ($tahun->terkunci)
                    @if ($tahunLain->isNotEmpty())
                        <x-button variant="secondary" icon="copy" data-action="salin">Salin dari tahun lain</x-button>
                    @endif
                    <x-button icon="plus" :href="route('iku.daftar.create')">Tambah IKU</x-button>
                @endunless
            </x-slot:actions>
        </x-page-header>

        <div class="flex flex-wrap items-center gap-3">
            <span class="ds-badge ds-badge-primary">Tahun anggaran {{ $tahun->tahun }}</span>
            @if ($tahun->terkunci)
                <span class="ds-badge ds-badge-warning"><x-lucide-lock class="w-4 h-4" aria-hidden="true" /> Terkunci</span>
            @endif
        </div>

        @if ($tahun->terkunci)
            <div role="status" class="flex items-start gap-3 px-4 py-3 rounded-md bg-warning-container text-on-warning-container">
                <x-lucide-lock class="w-5 h-5 mt-0.5 shrink-0" aria-hidden="true" />
                <p class="font-body text-body-md">
                    Tahun anggaran {{ $tahun->tahun }} sedang terkunci, jadi data IKU hanya dapat dilihat.
                    Buka kunci di Data Master › Tahun Anggaran bila perubahan memang diperlukan.
                </p>
            </div>
        @endif

        <div class="flex flex-wrap items-end gap-4">
            <div class="flex flex-col gap-1.5">
                <label for="filter-kelompok" class="font-label text-label-md text-on-surface-variant">Kelompok indikator</label>
                <select id="filter-kelompok" class="ds-input min-w-64">
                    <option value="">Semua kelompok</option>
                    @foreach ($kelompok as $item)
                        <option value="{{ $item->nama }}">{{ $item->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="filter-status" class="font-label text-label-md text-on-surface-variant">Status</label>
                <select id="filter-status" class="ds-input min-w-44">
                    <option value="">Semua status</option>
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
            </div>
        </div>

        <x-table-shell id="tabel-iku" caption="Daftar IKU">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Kelompok Indikator</th>
                    <th>Sasaran Indikator</th>
                    <th>Deskripsi Indikator Sasaran Program</th>
                    <th>Satuan</th>
                    <th class="hidden">Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    @include('iku.daftar.partials.modal-detail')
    @include('iku.daftar.partials.modal-realisasi')
    @unless ($tahun->terkunci)
        @include('iku.daftar.partials.modal-salin')
    @endunless
@endpush

@section('style')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.19.1/dist/katex.min.css"
        integrity="sha384-WwGtaC6ywCHxA5cstpj/3+xIZvTez8dq2IcBQaXRkenHZ7FVVq1ZROtURwfbtTlG" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset_v('css/iku/formula.css') }}">
    <link rel="stylesheet" href="{{ asset_v('css/iku/daftar.css') }}">
@endsection

@section('script')
    <script src="https://cdn.jsdelivr.net/npm/katex@0.19.1/dist/katex.min.js"
        integrity="sha384-a1WQdjRj162i159OYq041X6I4K8NenkrI09LlPmiHg0YOb7CR+wJOraXwK9abpnE" crossorigin="anonymous"></script>
    <script src="{{ asset_v('js/core/formula.js') }}"></script>
    <script src="{{ asset_v('js/iku/daftar.js') }}"></script>
@endsection
