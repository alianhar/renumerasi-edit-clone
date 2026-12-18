{{-- Satu modal dipakai untuk tambah dan ubah; judul & isi diatur public/js/master/tahun-anggaran.js. --}}
<x-modal id="modal-tahun-anggaran" title="Tambah Tahun Anggaran" size="sm">
    <form novalidate data-form-tahun-anggaran>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>

            <input type="hidden" name="updated_at">

            <x-form.field name="tahun" label="Tahun anggaran" required
                helper="Empat digit tahun, misalnya 2026. Rentang yang diterima 2000–2100.">
                <input id="tahun" name="tahun" type="number" inputmode="numeric" min="2000" max="2100" step="1" required
                    autocomplete="off" placeholder="Contoh: 2026" class="ds-input" aria-describedby="tahun-helper tahun-error">
            </x-form.field>

            <div class="flex flex-col gap-1.5">
                <label for="aktif" class="inline-flex items-center gap-3 min-h-11 font-label text-label-lg text-on-surface cursor-pointer">
                    <input id="aktif" name="aktif" type="checkbox"
                        class="w-5 h-5 accent-primary" aria-describedby="aktif-helper aktif-error">
                    <span>Jadikan tahun anggaran aktif</span>
                </label>
                <p id="aktif-helper" class="font-body text-body-sm text-on-surface-variant">
                    Tahun aktif dipakai sebagai pilihan awal filter tahun. Hanya satu tahun yang dapat aktif.
                </p>
                <p id="aktif-error" class="font-body text-body-sm text-error font-medium" data-error-for="aktif" hidden></p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="terkunci" class="inline-flex items-center gap-3 min-h-11 font-label text-label-lg text-on-surface cursor-pointer">
                    <input id="terkunci" name="terkunci" type="checkbox"
                        class="w-5 h-5 accent-primary" aria-describedby="terkunci-helper terkunci-error">
                    <span>Kunci periode tahun ini</span>
                </label>
                <p id="terkunci-helper" class="font-body text-body-sm text-on-surface-variant">
                    Jika dikunci, data IKU dan IKI pada tahun ini tidak dapat diubah.
                </p>
                <p id="terkunci-error" class="font-body text-body-sm text-error font-medium" data-error-for="terkunci" hidden></p>
            </div>
        </div>

        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Tahun Anggaran</x-button>
        </div>
    </form>
</x-modal>
