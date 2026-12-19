@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-page-root
        data-url-data="{{ route('master.sasaran-indikator.data') }}"
        data-url-store="{{ route('master.sasaran-indikator.store') }}"
        data-url-hapus-banyak="{{ route('master.sasaran-indikator.hapus-banyak') }}"
        data-url-item="{{ route('master.sasaran-indikator.update', ['sasaranIndikator' => '__ID__']) }}">

        <x-page-header title="Sasaran Indikator"
            description="Sasaran strategis atau indikator induk Kontrak Kinerja (KONKIN) yang menaungi satu atau beberapa IKU."
            :breadcrumbs="[['label' => 'Data Master'], ['label' => 'Sasaran Indikator']]">
            <x-slot:actions>
                <x-button icon="plus" data-action="create">Tambah Sasaran Indikator</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table-shell id="tabel-sasaran-indikator" caption="Daftar sasaran indikator">
            <thead>
                <tr>
                    <th>Kelompok indikator</th>
                    <th>Sasaran / indikator induk KONKIN</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    @include('master.sasaran-indikator.partials.modal-form')
@endpush

@section('script')
    <script src="{{ asset_v('js/master/sasaran-indikator.js') }}"></script>
@endsection
