@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-golongan-page
        data-url-data="{{ route('master.golongan-pangkat.data') }}"
        data-url-store="{{ route('master.golongan-pangkat.store') }}"
        data-url-item="{{ route('master.golongan-pangkat.update', ['golonganPangkat' => '__ID__']) }}">

        <x-page-header title="Golongan Pangkat"
            description="Kelola kode golongan pangkat yang akan digunakan pada data pegawai."
            :breadcrumbs="[['label' => 'Data Master'], ['label' => 'Golongan Pangkat']]">
            <x-slot:actions>
                <x-button icon="plus" data-action="create">Tambah Golongan</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table-shell id="tabel-golongan-pangkat" caption="Daftar golongan pangkat">
            <thead>
                <tr>
                    <th>Kode Golongan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    @include('master.golongan-pangkat.partials.modal-form')
@endpush

@section('script')
    <script src="{{ asset_v('js/master/golongan-pangkat.js') }}"></script>
@endsection
