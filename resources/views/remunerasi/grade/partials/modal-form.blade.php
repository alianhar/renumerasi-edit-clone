<x-modal id="modal-grade-remun" title="Tambah Grade Remunerasi" size="md">
    <form novalidate data-form-grade-remun>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md"
                role="alert" data-form-error></p>

            <input type="hidden" name="updated_at">

            <x-form.field name="nama" label="Nama grade atau rentang" required
                helper="Contoh: Grade 13 atau Grade 13–14. Nama harus unik.">
                <input id="nama" name="nama" type="text" maxlength="50" required autocomplete="off"
                    placeholder="Contoh: Grade 13–14" class="ds-input"
                    aria-describedby="nama-helper nama-error">
            </x-form.field>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form.field name="nilai_min" label="Nilai grade terendah" required
                    helper="Masukkan angka grade terendah.">
                    <input id="nilai_min" name="nilai_min" type="number" min="1" max="99" required class="ds-input"
                        aria-describedby="nilai_min-helper nilai_min-error">
                </x-form.field>

                <x-form.field name="nilai_max" label="Nilai grade tertinggi" required
                    helper="Untuk satu grade, isikan nilai yang sama.">
                    <input id="nilai_max" name="nilai_max" type="number" min="1" max="99" required class="ds-input"
                        aria-describedby="nilai_max-helper nilai_max-error">
                </x-form.field>
            </div>
        </div>

        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Grade</x-button>
        </div>
    </form>
</x-modal>
