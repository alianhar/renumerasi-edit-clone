{{-- Satu modal dipakai untuk tambah dan ubah; judul & isi diatur public/js/master/unit-kerja.js. --}}
<x-modal id="modal-unit-kerja" title="Tambah Unit Kerja" size="sm">
    <form novalidate data-form-unit-kerja>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>

            <input type="hidden" name="updated_at">

            <x-form.field name="kode_unit" label="Kode unit" required
                helper="Kode singkat unit, maksimal 30 karakter. Contoh: BIRO-AUPK.">
                <input id="kode_unit" name="kode_unit" type="text" maxlength="30" required autocomplete="off"
                    placeholder="Contoh: BIRO-AUPK" class="ds-input" aria-describedby="kode_unit-helper kode_unit-error">
            </x-form.field>

            <x-form.field name="nama_unit" label="Nama unit" required
                helper="Nama lengkap unit kerja, maksimal 150 karakter. Contoh: Biro Administrasi Umum dan Keuangan.">
                <input id="nama_unit" name="nama_unit" type="text" maxlength="150" required autocomplete="off"
                    placeholder="Contoh: Biro Administrasi Umum dan Keuangan" class="ds-input" aria-describedby="nama_unit-helper nama_unit-error">
            </x-form.field>
        </div>

        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Unit Kerja</x-button>
        </div>
    </form>
</x-modal>
