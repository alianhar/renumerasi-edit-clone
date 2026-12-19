<x-modal id="modal-grade-remun" title="Tambah Grade" size="sm">
    <form novalidate data-form-grade-remun>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md"
                role="alert" data-form-error></p>

            <input type="hidden" name="updated_at">

            <x-form.field name="nama" label="Nama grade" required
                helper="Contoh: Grade 13. Nama harus unik.">
                <input id="nama" name="nama" type="text" maxlength="50" required autocomplete="off"
                    placeholder="Contoh: Grade 13" class="ds-input"
                    aria-describedby="nama-helper nama-error">
            </x-form.field>
        </div>

        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Grade</x-button>
        </div>
    </form>
</x-modal>
