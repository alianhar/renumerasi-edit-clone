@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-sub-iki-page
        data-plafon="{{ (float) $iki->bobot }}"
        data-kode-berikutnya="{{ $kodeBerikutnya }}"
        data-url-data="{{ route('iki.sub.data', $iki) }}"
        data-url-store="{{ route('iki.sub.store', $iki) }}"
        data-url-item="{{ route('iki.sub.update', ['iki' => $iki, 'subIki' => '__ID__']) }}">

        <x-page-header :title="'Sub IKI — '.$iki->kode"
            description="Komponen turunan di bawah klaster {{ $iki->kode }} ({{ $iki->aktor?->label() }}). Jumlah bobot seluruh Sub IKI tidak boleh melebihi plafon klaster induk."
            :breadcrumbs="[['label' => 'Indikator Kinerja Individu'], ['label' => 'Daftar IKI', 'url' => route('iki.index')], ['label' => 'Sub IKI '.$iki->kode]]">
            <x-slot:actions>
                <x-button variant="secondary" icon="arrow-left" :href="route('iki.index')">Kembali ke Daftar IKI</x-button>
                <x-button icon="plus" data-action="create">Tambah Sub IKI</x-button>
            </x-slot:actions>
        </x-page-header>

        <div class="ds-card p-5 flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-col gap-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-mono-md text-primary">{{ $iki->kode }}</span>
                    <span class="ds-badge ds-badge-primary">{{ $iki->aktor?->label() }}</span>
                </div>
                <p class="font-title text-title-lg text-on-surface">{{ $iki->klaster }}</p>
            </div>
            <div class="p-4 rounded-lg bg-surface-container-low border border-outline-variant flex flex-col gap-1 min-w-52">
                <span class="font-label text-label-md text-on-surface-variant">Kuota Bobot Sub IKI</span>
                <span class="font-headline text-headline-md text-primary tabular-nums" data-kuota-bobot>
                    – / {{ number_format((float) $iki->bobot, 2, ',', '.') }}%
                </span>
            </div>
        </div>

        <x-table-shell id="tabel-sub-iki" caption="Daftar Sub IKI">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Komponen</th>
                    <th>Bobot</th>
                    <th>Sifat</th>
                    <th>Skala Tier</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    @include('iki.sub.partials.modal-form')
@endpush

@section('script')
    <script src="{{ asset_v('js/iki/sub.js') }}"></script>
@endsection
