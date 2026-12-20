@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-pangkat-page
        data-url-data="{{ route('kepegawaian.pangkat.data') }}"
        data-url-store="{{ route('kepegawaian.pangkat.store') }}"
        data-url-hapus-banyak="{{ route('kepegawaian.pangkat.hapus-banyak') }}"
        data-url-item="{{ route('kepegawaian.pangkat.update', ['pangkatGolongan' => '__ID__']) }}">

        <x-page-header title="Pangkat & Golongan"
            description="Master referensi kode golongan ruang dan nama pangkat ASN."
            :breadcrumbs="[['label' => 'Data Master'], ['label' => 'Pangkat & Golongan']]">
            <x-slot:actions>
                <x-button icon="plus" data-action="create">Tambah Pangkat</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table-shell id="tabel-pangkat" caption="Daftar pangkat dan golongan">
            <thead>
                <tr>
                    <th>Kode Golongan</th>
                    <th>Nama Pangkat</th>
                    <th>Dipakai Pegawai</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    <x-modal id="modal-pangkat" title="Tambah Pangkat & Golongan" size="sm">
        <form novalidate data-form-pangkat>
            <div class="ds-modal__body flex flex-col gap-4">
                <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container text-body-md" role="alert" data-form-error></p>
                <input type="hidden" name="updated_at">
                <x-form.field name="kode" label="Kode Golongan" required>
                    <input id="kode" name="kode" type="text" maxlength="15" required placeholder="Contoh: III/d" class="ds-input font-mono">
                </x-form.field>
                <x-form.field name="nama_pangkat" label="Nama Pangkat" required>
                    <input id="nama_pangkat" name="nama_pangkat" type="text" maxlength="100" required placeholder="Contoh: Penata Tk. I" class="ds-input">
                </x-form.field>
            </div>
            <div class="ds-modal__footer">
                <x-button variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Pangkat</x-button>
            </div>
        </form>
    </x-modal>
@endpush

@section('script')
    <script src="{{ asset_v('js/kepegawaian/pangkat-golongan.js') }}"></script>
@endsection
