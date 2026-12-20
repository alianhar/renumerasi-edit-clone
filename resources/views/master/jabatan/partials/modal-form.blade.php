{{-- Satu modal dipakai untuk tambah dan ubah; judul & isi diatur public/js/master/jabatan.js. --}}
<x-modal id="modal-jabatan" title="Tambah Jabatan" size="md">
    <form novalidate data-form-jabatan>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>

            <input type="hidden" name="updated_at">

            <x-form.field name="kode_jabatan" label="Kode jabatan" required
                helper="Kode singkat jabatan, maksimal 30 karakter. Contoh: JBT-001.">
                <input id="kode_jabatan" name="kode_jabatan" type="text" maxlength="30" required autocomplete="off"
                    placeholder="Contoh: JBT-001" class="ds-input" aria-describedby="kode_jabatan-helper kode_jabatan-error">
            </x-form.field>

            <x-form.field name="nama_jabatan" label="Nama jabatan" required
                helper="Nama lengkap jabatan, maksimal 150 karakter. Contoh: Wakil Rektor Bidang AUPK.">
                <input id="nama_jabatan" name="nama_jabatan" type="text" maxlength="150" required autocomplete="off"
                    placeholder="Contoh: Wakil Rektor Bidang AUPK" class="ds-input" aria-describedby="nama_jabatan-helper nama_jabatan-error">
            </x-form.field>

            <x-form.field name="klasifikasi" label="Klasifikasi"
                helper="Opsional. Pilih klasifikasi jabatan: STRUKTURAL atau FUNGSIONAL.">
                <select id="klasifikasi" name="klasifikasi" class="ds-input"
                    aria-describedby="klasifikasi-helper klasifikasi-error">
                    <option value="">Tidak diisi (opsional)</option>
                    @foreach (\App\Enums\KlasifikasiJabatan::cases() as $klasifikasi)
                        <option value="{{ $klasifikasi->value }}">{{ $klasifikasi->value }}</option>
                    @endforeach
                </select>
            </x-form.field>

            <x-form.field name="grade_remunerasi_id" label="Grade">
                <select id="grade_remunerasi_id" name="grade_remunerasi_id" class="ds-input"
                    aria-describedby="grade_remunerasi_id-error">
                    <option value="">Pilih grade (opsional)</option>
                    @foreach ($daftarGrade as $grade)
                        <option value="{{ $grade->id }}">{{ $grade->nama }}</option>
                    @endforeach
                </select>
            </x-form.field>

            <x-form.field name="jv" label="Nilai jabatan (JV)"
                helper="Isi nilai JV untuk perhitungan remunerasi, maksimal 100.000.">
                <input id="jv" name="jv" type="number" min="0" max="100000" step="0.0001" class="ds-input"
                    aria-describedby="jv-helper jv-error">
            </x-form.field>
        </div>

        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Jabatan</x-button>
        </div>
    </form>
</x-modal>
