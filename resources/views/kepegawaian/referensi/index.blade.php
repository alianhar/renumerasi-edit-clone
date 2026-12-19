@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-referensi-page
        data-label="{{ $labelEntitas }}"
        data-url-data="{{ $urlData }}"
        data-url-store="{{ $urlStore }}"
        data-url-item="{{ $urlItem }}">

        <x-page-header :title="$pageTitle" :description="$deskripsi"
            :breadcrumbs="[['label' => 'Data Master'], ['label' => $pageTitle]]">
            <x-slot:actions>
                <x-button icon="plus" data-action="create">Tambah {{ $labelEntitas }}</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table-shell id="tabel-referensi" :caption="'Daftar ' . $labelEntitas">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Dipakai Pegawai</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    <x-modal id="modal-referensi" :title="'Tambah ' . $labelEntitas" size="sm">
        <form novalidate data-form-referensi>
            <div class="ds-modal__body flex flex-col gap-4">
                <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container text-body-md" role="alert" data-form-error></p>
                <input type="hidden" name="updated_at">
                <x-form.field name="nama" :label="'Nama ' . $labelEntitas" required>
                    <input id="nama" name="nama" type="text" maxlength="50" required placeholder="{{ $placeholderNama }}" class="ds-input">
                </x-form.field>
            </div>
            <div class="ds-modal__footer">
                <x-button variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan</x-button>
            </div>
        </form>
    </x-modal>
@endpush

@section('script')
    <script src="{{ asset_v('js/kepegawaian/referensi.js') }}"></script>
@endsection
