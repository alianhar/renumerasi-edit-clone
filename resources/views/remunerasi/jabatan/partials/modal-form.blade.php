<x-modal id="modal-jabatan-remun" title="Tambah Jabatan Remunerasi" size="md">
    <form novalidate data-form-jabatan-remun>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md"
                role="alert" data-form-error></p>

            <input type="hidden" name="updated_at">

            <x-form.field name="aktor" label="Kategori pegawai" required
                helper="Kategori menentukan skema IKI yang digunakan.">
                <select id="aktor" name="aktor" required class="ds-input"
                    aria-describedby="aktor-helper aktor-error">
                    @foreach ($aktorList as $aktor)
                        <option value="{{ $aktor->value }}">{{ $aktor->label() }}</option>
                    @endforeach
                </select>
            </x-form.field>

            <x-form.field name="nama_jabatan" label="Nama jabatan" required
                helper="Nama jabatan yang tampil pada rubrik remunerasi. Maksimal 150 karakter.">
                <input id="nama_jabatan" name="nama_jabatan" type="text" maxlength="150" required autocomplete="off"
                    placeholder="Contoh: Lektor" class="ds-input"
                    aria-describedby="nama_jabatan-helper nama_jabatan-error">
            </x-form.field>
        </div>

        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Jabatan</x-button>
        </div>
    </form>
</x-modal>
