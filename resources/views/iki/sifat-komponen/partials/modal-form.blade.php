<x-modal id="modal-sifat-komponen" title="Tambah Sifat Komponen" size="sm">
    <form novalidate data-form-sifat-komponen>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>

            <input type="hidden" name="updated_at">

            <x-form.field name="nama_komponen" label="Nama sifat komponen" required helper="Contoh: Wajib Dasar, Wajib, Opsional, Pilihan Strategis.">
                <input id="nama_komponen" name="nama_komponen" type="text" maxlength="100" required autocomplete="off"
                    placeholder="Contoh: Wajib Dasar" class="ds-input" aria-describedby="nama_komponen-helper nama_komponen-error">
            </x-form.field>
        </div>

        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan</x-button>
        </div>
    </form>
</x-modal>
