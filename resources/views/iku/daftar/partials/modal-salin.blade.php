{{-- Salin seluruh IKU dari tahun lain ke tahun yang sedang ditampilkan. --}}
<x-modal id="modal-salin" title="Salin IKU dari tahun lain" size="md">
    <form novalidate data-form-salin>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>

            <p class="font-body text-body-md text-on-surface">
                Semua IKU dari tahun yang dipilih akan disalin ke <strong>tahun anggaran {{ $tahun->tahun }}</strong>.
            </p>

            <x-form.field name="sumber_tahun_anggaran_id" label="Salin dari tahun" required
                helper="Yang ikut disalin: definisi IKU, PIC 1/2/3, sumber sistem, verifikator, dokumen bukti, dan katalog kegiatan.">
                <select id="sumber_tahun_anggaran_id" name="sumber_tahun_anggaran_id" required class="ds-input"
                    aria-describedby="sumber_tahun_anggaran_id-helper sumber_tahun_anggaran_id-error">
                    <option value="">Pilih tahun…</option>
                    @foreach ($tahunLain as $item)
                        <option value="{{ $item->id }}">Tahun {{ $item->tahun }}</option>
                    @endforeach
                </select>
            </x-form.field>

            <ul class="list-disc pl-5 font-body text-body-md text-on-surface-variant flex flex-col gap-1">
                <li>Target, realisasi, dan catatan <strong>dikosongkan</strong> agar diisi ulang untuk tahun ini.</li>
                <li>IKU dengan kode yang sudah ada di tahun {{ $tahun->tahun }} dilewati.</li>
            </ul>
        </div>

        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit" icon="copy" data-loading-text="Menyalin…">Salin IKU</x-button>
        </div>
    </form>
</x-modal>
