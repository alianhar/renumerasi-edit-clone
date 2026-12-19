{{-- CONTOH RUJUKAN halaman daftar + modal (DESIGN.md §3–4). Salin pola ini untuk entitas lain. --}}
@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-satuan-page
        data-url-data="{{ route('master.satuan.data') }}"
        data-url-store="{{ route('master.satuan.store') }}"
        data-url-hapus-banyak="{{ route('master.satuan.hapus-banyak') }}"
        data-url-item="{{ route('master.satuan.update', ['satuan' => '__ID__']) }}">

        <x-page-header title="Satuan"
            description="Satuan ukur yang dipakai target dan realisasi IKU, misalnya Persen (%), Rupiah (Rp), atau Orang."
            :breadcrumbs="[['label' => 'Data Master'], ['label' => 'Satuan']]">
            <x-slot:actions>
                <x-button icon="plus" data-action="create">Tambah Satuan</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table-shell id="tabel-satuan" caption="Daftar satuan">
            <thead>
                <tr>
                    <th>Nama Satuan</th>
                    <th>Keterangan</th>
                    {{-- <th>Dipakai di IKU</th> --}}
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    @include('master.satuan.partials.modal-form')
@endpush

@section('script')
    <script src="{{ asset_v('js/master/satuan.js') }}"></script>
@endsection
