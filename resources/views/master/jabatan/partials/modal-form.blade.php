{{-- Satu modal dipakai untuk tambah dan ubah; judul & isi diatur public/js/master/jabatan.js. --}}
<x-modal id="modal-jabatan" title="Tambah Jabatan" size="md">
    <form novalidate data-form-jabatan>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>

            <input type="hidden" name="updated_at">

            <x-form.field name="kodejab" label="Kode jabatan"
                helper="Opsional, kode jabatan maksimal 5 karakter. Contoh: J001.">
                <input id="kodejab" name="kodejab" type="text" maxlength="5" autocomplete="off"
                    placeholder="Contoh: J001" class="ds-input font-mono" aria-describedby="kodejab-helper kodejab-error">
            </x-form.field>

            <x-form.field name="namajab" label="Nama jabatan" required
                helper="Nama lengkap jabatan, maksimal 100 karakter. Contoh: Wakil Rektor Bidang AUPK.">
                <input id="namajab" name="namajab" type="text" maxlength="100" required autocomplete="off"
                    placeholder="Contoh: Wakil Rektor Bidang AUPK" class="ds-input" aria-describedby="namajab-helper namajab-error">
            </x-form.field>

            <x-form.field name="klasifikasi" label="Klasifikasi"
                helper="Opsional, klasifikasi jabatan maksimal 50 karakter. Contoh: Struktural.">
                <input id="klasifikasi" name="klasifikasi" type="text" maxlength="50" autocomplete="off"
                    placeholder="Contoh: Struktural" class="ds-input" aria-describedby="klasifikasi-helper klasifikasi-error">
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
