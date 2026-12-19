@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-tahun-anggaran-page
        data-url-data="{{ route('master.tahun-anggaran.data') }}"
        data-url-store="{{ route('master.tahun-anggaran.store') }}"
        data-url-hapus-banyak="{{ route('master.tahun-anggaran.hapus-banyak') }}"
        data-url-item="{{ route('master.tahun-anggaran.update', ['tahunAnggaran' => '__ID__']) }}">

        <x-page-header title="Tahun Anggaran"
            description="Periode tahun anggaran untuk target dan realisasi IKU. Tahun aktif menjadi pilihan awal filter tahun di bagian atas."
            :breadcrumbs="[['label' => 'Data Master'], ['label' => 'Tahun Anggaran']]">
            <x-slot:actions>
                <x-button icon="plus" data-action="create">Tambah Tahun Anggaran</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table-shell id="tabel-tahun-anggaran" caption="Daftar tahun anggaran">
            <thead>
                <tr>
                    <th>Tahun</th>
                    <th>Status</th>
                    <th>Periode</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    @include('master.tahun-anggaran.partials.modal-form')
@endpush

@section('script')
    <script src="{{ asset_v('js/master/tahun-anggaran.js') }}"></script>
@endsection
