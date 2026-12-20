{{-- Satu modal dipakai untuk tambah dan ubah; judul & isi diatur public/js/master/unit-kerja.js. --}}
<x-modal id="modal-unit-kerja" title="Tambah Unit Kerja" size="md">
    <form novalidate data-form-unit-kerja>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>

            <input type="hidden" name="updated_at">

            <x-form.field name="sub_komponen" label="Sub komponen"
                helper="Opsional, kode sub komponen maksimal 4 karakter. Contoh: 1100.">
                <input id="sub_komponen" name="sub_komponen" type="text" maxlength="4" autocomplete="off"
                    placeholder="Contoh: 1100" class="ds-input font-mono" aria-describedby="sub_komponen-helper sub_komponen-error">
            </x-form.field>

            <x-form.field name="nama_unit" label="Nama unit" required
                helper="Nama lengkap unit kerja, maksimal 100 karakter. Contoh: Biro Administrasi Umum dan Keuangan.">
                <input id="nama_unit" name="nama_unit" type="text" maxlength="100" required autocomplete="off"
                    placeholder="Contoh: Biro Administrasi Umum dan Keuangan" class="ds-input" aria-describedby="nama_unit-helper nama_unit-error">
            </x-form.field>

            <x-form.field name="nip" label="NIP pejabat"
                helper="Opsional, maksimal 50 karakter.">
                <input id="nip" name="nip" type="text" maxlength="50" autocomplete="off"
                    placeholder="Contoh: 197208151999031002" class="ds-input font-mono" aria-describedby="nip-helper nip-error">
            </x-form.field>

            <x-form.field name="namapejabat" label="Nama pejabat"
                helper="Opsional, maksimal 100 karakter.">
                <input id="namapejabat" name="namapejabat" type="text" maxlength="100" autocomplete="off"
                    placeholder="Contoh: Dr. Nama Pejabat, M.A." class="ds-input" aria-describedby="namapejabat-helper namapejabat-error">
            </x-form.field>

            <x-form.field name="alamat" label="Alamat"
                helper="Opsional, maksimal 200 karakter.">
                <input id="alamat" name="alamat" type="text" maxlength="200" autocomplete="off"
                    placeholder="Contoh: Jl. Willem Iskandar Pasar V Medan" class="ds-input" aria-describedby="alamat-helper alamat-error">
            </x-form.field>

            <x-form.field name="jabatan" label="Jabatan"
                helper="Opsional, maksimal 50 karakter.">
                <input id="jabatan" name="jabatan" type="text" maxlength="50" autocomplete="off"
                    placeholder="Contoh: Kepala Biro AUPK" class="ds-input" aria-describedby="jabatan-helper jabatan-error">
            </x-form.field>
        </div>

        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Unit Kerja</x-button>
        </div>
    </form>
</x-modal>
