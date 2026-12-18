{{-- Satu modal dipakai untuk tambah dan ubah; judul & isi diatur public/js/master/satuan.js. --}}
<x-modal id="modal-satuan" title="Tambah Satuan" size="md">
    <form novalidate data-form-satuan>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>

            <input type="hidden" name="updated_at">

            <x-form.field name="nama_satuan" label="Nama satuan" required
                helper="Contoh: Persen (%), Rupiah (Rp), Orang. Maksimal 50 karakter.">
                <input id="nama_satuan" name="nama_satuan" type="text" maxlength="50" required autocomplete="off"
                    placeholder="Contoh: Persen (%), Rupiah (Rp)" class="ds-input" aria-describedby="nama_satuan-helper nama_satuan-error">
            </x-form.field>

            <x-form.field name="keterangan" label="Keterangan"
                helper="Opsional. Penjelasan singkat, misalnya cara membaca nilai atau arah capaian.">
                <textarea id="keterangan" name="keterangan" rows="3" maxlength="500"
                    placeholder="Contoh: Persentase capaian (0-100%), semakin tinggi semakin baik" class="ds-input" aria-describedby="keterangan-helper keterangan-error"></textarea>
            </x-form.field>
        </div>

        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Satuan</x-button>
        </div>
    </form>
</x-modal>
