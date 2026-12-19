{{-- Satu modal dipakai untuk tambah dan ubah; judul & isi diatur public/js/master/sasaran-indikator.js. --}}
<x-modal id="modal-sasaran-indikator" title="Tambah Sasaran Indikator" size="md">
    <form novalidate data-form-sasaran-indikator>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>

            <input type="hidden" name="updated_at">

            <x-form.field name="kelompok_indikator_id" label="Kelompok indikator" required
                helper="Pilih kelompok indikator yang menaungi sasaran ini terlebih dahulu.">
                <select id="kelompok_indikator_id" name="kelompok_indikator_id" required class="ds-input"
                    aria-describedby="kelompok_indikator_id-helper kelompok_indikator_id-error">
                    <option value="">Pilih kelompok indikator…</option>
                    @foreach ($kelompok as $item)
                        <option value="{{ $item->id }}">{{ $item->nama }}</option>
                    @endforeach
                </select>
            </x-form.field>

            <x-form.field name="nama" label="Sasaran / indikator induk KONKIN" required
                helper="Contoh: Jumlah pendapatan PNBP operasional. Maksimal 255 karakter.">
                <textarea id="nama" name="nama" rows="3" maxlength="255" required
                    placeholder="Contoh: Jumlah pendapatan PNBP operasional" class="ds-input" aria-describedby="nama-helper nama-error"></textarea>
            </x-form.field>
        </div>

        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Sasaran Indikator</x-button>
        </div>
    </form>
</x-modal>
