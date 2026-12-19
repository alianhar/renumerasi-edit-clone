@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-grade-remun-page
        data-url-data="{{ route('remunerasi.grade.data') }}"
        data-url-store="{{ route('remunerasi.grade.store') }}"
        data-url-item="{{ route('remunerasi.grade.update', ['gradeRemunerasi' => '__ID__']) }}">

        <x-page-header title="Master Grade Remunerasi"
            description="Kelola grade atau rentang grade yang dipakai sebagai acuan rubrik remunerasi."
            :breadcrumbs="[['label' => 'Remunerasi'], ['label' => 'Master Grade Remunerasi']]">
            <x-slot:actions>
                <x-button icon="plus" data-action="create">Tambah Grade</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table-shell id="tabel-grade-remunerasi" caption="Daftar grade remunerasi">
            <thead>
                <tr>
                    <th>Nama Grade</th>
                    <th>Rentang Nilai</th>
                    <th>Jumlah Tarif</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    @include('remunerasi.grade.partials.modal-form')
@endpush

@section('script')
    <script src="{{ asset_v('js/remunerasi/grade.js') }}"></script>
@endsection
