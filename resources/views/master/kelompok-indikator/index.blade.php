@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-page-root
        data-url-data="{{ route('master.kelompok-indikator.data') }}"
        data-url-store="{{ route('master.kelompok-indikator.store') }}"
        data-url-hapus-banyak="{{ route('master.kelompok-indikator.hapus-banyak') }}"
        data-url-item="{{ route('master.kelompok-indikator.update', ['kelompokIndikator' => '__ID__']) }}">

        <x-page-header title="Kelompok Indikator"
            description="Sumber kontrak kinerja sebuah IKU, misalnya Perjanjian Kinerja (Perkin - Kemenag) atau Kontrak Kinerja (KK - Kemenkeu)."
            :breadcrumbs="[['label' => 'Data Master'], ['label' => 'Kelompok Indikator']]">
            <x-slot:actions>
                <x-button icon="plus" data-action="create">Tambah Kelompok Indikator</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table-shell id="tabel-kelompok-indikator" caption="Daftar kelompok indikator">
            <thead>
                <tr>
                    <th>Nama kelompok indikator</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    @include('master.kelompok-indikator.partials.modal-form')
@endpush

@section('script')
    <script src="{{ asset_v('js/master/kelompok-indikator.js') }}"></script>
@endsection
