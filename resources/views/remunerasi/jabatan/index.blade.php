@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-jabatan-remun-page
        data-url-data="{{ route('remunerasi.jabatan.data') }}"
        data-url-store="{{ route('remunerasi.jabatan.store') }}"
        data-url-item="{{ route('remunerasi.jabatan.update', ['jabatanRemunerasi' => '__ID__']) }}">

        <x-page-header title="Master Jabatan Remunerasi"
            description="Kelola daftar jabatan untuk rubrik Dosen dan Tendik. Master ini berbeda dari jabatan PIC IKU."
            :breadcrumbs="[['label' => 'Remunerasi'], ['label' => 'Master Jabatan Remunerasi']]">
            <x-slot:actions>
                <x-button icon="plus" data-action="create">Tambah Jabatan</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table-shell id="tabel-jabatan-remunerasi" caption="Daftar jabatan remunerasi">
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Nama Jabatan</th>
                    <th>Jumlah Tarif</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    @include('remunerasi.jabatan.partials.modal-form')
@endpush

@section('script')
    <script src="{{ asset_v('js/remunerasi/jabatan.js') }}"></script>
@endsection
