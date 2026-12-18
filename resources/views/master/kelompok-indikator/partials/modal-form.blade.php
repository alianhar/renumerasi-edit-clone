{{-- Satu modal dipakai untuk tambah dan ubah; judul & isi diatur public/js/master/kelompok-indikator.js. --}}
<x-modal id="modal-kelompok-indikator" title="Tambah Kelompok Indikator" size="md">
    <form novalidate data-form-kelompok-indikator>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>

            <input type="hidden" name="updated_at">

            <x-form.field name="nama" label="Nama kelompok indikator" required
                helper="Contoh: Perjanjian Kinerja (Perkin - Kemenag). Maksimal 150 karakter.">
                <input id="nama" name="nama" type="text" maxlength="150" required autocomplete="off"
                    placeholder="Contoh: Perjanjian Kinerja (Perkin - Kemenag)" class="ds-input" aria-describedby="nama-helper nama-error">
            </x-form.field>
        </div>

        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Kelompok Indikator</x-button>
        </div>
    </form>
</x-modal>
