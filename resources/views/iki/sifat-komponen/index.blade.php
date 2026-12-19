@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-sifat-komponen-page
        data-url-data="{{ route('iki.sifat-komponen.data') }}"
        data-url-store="{{ route('iki.sifat-komponen.store') }}"
        data-url-item="{{ route('iki.sifat-komponen.update', ['sifatKomponen' => '__ID__']) }}">

        <x-page-header title="Sifat Komponen"
            description="Kategori sifat komponen pada Indikator Kinerja Individu (IKI), misalnya Wajib Dasar, Wajib, Opsional, atau Pilihan Strategis."
            :breadcrumbs="[['label' => 'Indikator Kinerja Individu'], ['label' => 'Sifat Komponen']]">
            <x-slot:actions>
                <x-button icon="plus" data-action="create">Tambah Sifat Komponen</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table-shell id="tabel-sifat-komponen" caption="Daftar sifat komponen IKI">
            <thead>
                <tr>
                    <th>Nama Sifat Komponen</th>
                    <th>Dipakai</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    @include('iki.sifat-komponen.partials.modal-form')
@endpush

@section('script')
    <script src="{{ asset_v('js/iki/sifat-komponen.js') }}"></script>
@endsection
