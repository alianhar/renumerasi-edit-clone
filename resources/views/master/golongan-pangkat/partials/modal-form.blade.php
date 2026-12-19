<x-modal id="modal-golongan-pangkat" title="Tambah Golongan" size="sm">
    <form novalidate data-form-golongan>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md"
                role="alert" data-form-error></p>
            <input type="hidden" name="updated_at">
            <x-form.field name="kode_golongan" label="Kode golongan" required
                helper="Contoh: III/a. Maksimal 30 karakter.">
                <input id="kode_golongan" name="kode_golongan" type="text" maxlength="30" required
                    autocomplete="off" class="ds-input" aria-describedby="kode_golongan-helper kode_golongan-error">
            </x-form.field>
        </div>
        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Golongan</x-button>
        </div>
    </form>
</x-modal>
