{{-- Satu modal dipakai untuk tambah dan ubah; judul & isi diatur public/js/master/sumber-sistem.js. --}}
<x-modal id="modal-sumber-sistem" title="Tambah Sumber Sistem" size="sm">
    <form novalidate data-form-sumber-sistem>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>

            <input type="hidden" name="updated_at">

            <x-form.field name="nama" label="Nama sumber sistem" required
                helper="Nama sistem atau sumber data, maksimal 150 karakter. Contoh: SIAKAD.">
                <input id="nama" name="nama" type="text" maxlength="150" required autocomplete="off"
                    placeholder="Contoh: SIAKAD" class="ds-input" aria-describedby="nama-helper nama-error">
            </x-form.field>

            <x-form.field name="link" label="Tautan"
                helper="Opsional. Alamat web diawali http:// atau https://, maksimal 255 karakter.">
                <input id="link" name="link" type="url" maxlength="255" autocomplete="off" placeholder="https://"
                    class="ds-input" aria-describedby="link-helper link-error">
            </x-form.field>
        </div>

        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Sumber Sistem</x-button>
        </div>
    </form>
</x-modal>
