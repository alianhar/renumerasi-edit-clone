@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-jabatan-page
        data-url-data="{{ route('master.jabatan.data') }}"
        data-url-store="{{ route('master.jabatan.store') }}"
        data-url-hapus-banyak="{{ route('master.jabatan.hapus-banyak') }}"
        data-url-item="{{ route('master.jabatan.update', ['jabatan' => '__ID__']) }}">

        <x-page-header title="Jabatan"
            description="Data jabatan untuk penanggung jawab IKU dan dasar perhitungan remunerasi."
            :breadcrumbs="[['label' => 'Data Master'], ['label' => 'Jabatan']]">
            <x-slot:actions>
                <x-button icon="plus" data-action="create">Tambah Jabatan</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table-shell id="tabel-jabatan" caption="Daftar jabatan">
            <thead>
                <tr>
                    <th>Kode Jabatan</th>
                    <th>Nama Jabatan</th>
                    <th>Klasifikasi</th>
                    <th>Grade</th>
                    <th>Nilai JV</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    @include('master.jabatan.partials.modal-form')
@endpush

@section('script')
    <script src="{{ asset_v('js/master/jabatan.js') }}"></script>
@endsection
