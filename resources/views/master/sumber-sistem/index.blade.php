@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-sumber-sistem-page
        data-url-data="{{ route('master.sumber-sistem.data') }}"
        data-url-store="{{ route('master.sumber-sistem.store') }}"
        data-url-hapus-banyak="{{ route('master.sumber-sistem.hapus-banyak') }}"
        data-url-item="{{ route('master.sumber-sistem.update', ['sumberSistem' => '__ID__']) }}">

        <x-page-header title="Sumber Sistem"
            description="Sistem atau sumber data tempat bukti dukung IKU dan IKI diambil, misalnya SIAKAD atau laporan keuangan."
            :breadcrumbs="[['label' => 'Data Master'], ['label' => 'Sumber Sistem']]">
            <x-slot:actions>
                <x-button icon="plus" data-action="create">Tambah Sumber Sistem</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table-shell id="tabel-sumber-sistem" caption="Daftar sumber sistem">
            <thead>
                <tr>
                    <th>Nama Sumber Sistem</th>
                    <th>Tautan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    @include('master.sumber-sistem.partials.modal-form')
@endpush

@section('script')
    <script src="{{ asset_v('js/master/sumber-sistem.js') }}"></script>
@endsection
