@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-unit-kerja-page
        data-url-data="{{ route('master.unit-kerja.data') }}"
        data-url-store="{{ route('master.unit-kerja.store') }}"
        data-url-hapus-banyak="{{ route('master.unit-kerja.hapus-banyak') }}"
        data-url-item="{{ route('master.unit-kerja.update', ['unitKerja' => '__ID__']) }}">

        <x-page-header title="Unit Kerja"
            description="Data unit kerja di lingkungan kampus meliputi sub komponen, nama unit, pejabat, NIP, alamat, dan jabatan."
            :breadcrumbs="[['label' => 'Data Master'], ['label' => 'Unit Kerja']]">
            <x-slot:actions>
                <x-button icon="plus" data-action="create">Tambah Unit Kerja</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table-shell id="tabel-unit-kerja" caption="Daftar unit kerja">
            <thead>
                <tr>
                    <th>Sub Komponen</th>
                    <th>Nama Unit</th>
                    <th>NIP</th>
                    <th>Nama Pejabat</th>
                    <th>Alamat</th>
                    <th>Jabatan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    @include('master.unit-kerja.partials.modal-form')
@endpush

@section('script')
    <script src="{{ asset_v('js/master/unit-kerja.js') }}"></script>
@endsection
