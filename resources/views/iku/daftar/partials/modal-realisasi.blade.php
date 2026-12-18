{{--
    Realisasi & Simulasi. "Hitung Capaian" hanya menghitung (tidak menyimpan); "Simpan Realisasi" menyimpan.
    Isi dan perilaku diatur public/js/iku/daftar.js dari JSON `iku.daftar.show`.
--}}
<x-modal id="modal-realisasi" title="Realisasi dan Simulasi" size="lg">
    <form novalidate data-form-realisasi>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>

            <input type="hidden" name="updated_at">

            <div class="flex flex-col gap-1">
                <span class="font-mono text-mono-md text-primary" data-r="kode"></span>
                <p class="font-title text-title-md text-on-surface" data-r="indikator"></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="p-4 rounded-lg bg-surface-container-low border border-outline-variant flex flex-col gap-1">
                    <span class="font-label text-label-md text-on-surface-variant">Target tahun {{ $tahun->tahun }}</span>
                    <span class="font-headline text-headline-md text-primary tabular-nums" data-r="target">–</span>
                </div>
                <div class="p-4 rounded-lg bg-surface-container-low border border-outline-variant flex flex-col gap-1">
                    <span class="font-label text-label-md text-on-surface-variant">Realisasi tersimpan</span>
                    <span class="font-headline text-headline-md text-primary tabular-nums" data-r="tersimpan">–</span>
                </div>
            </div>

            <p class="font-body text-body-md text-on-surface-variant" data-r="rumus"></p>
            <p class="hidden px-4 py-3 rounded-md bg-warning-container text-on-warning-container font-body text-body-md" data-r="catatan-rumus"></p>

            <details class="rounded-md border border-outline-variant px-4 py-3">
                <summary class="font-label text-label-lg text-on-surface cursor-pointer min-h-11 flex items-center">Cara menghitung realisasi menurut SK</summary>
                <p class="mt-2 font-body text-body-md text-on-surface whitespace-pre-line" data-r="formula"></p>
            </details>

            <x-form.field name="realisasi" label="Realisasi"
                helper="Angka pencapaian sebenarnya. Gunakan koma untuk desimal, mis. 3,5. Kosongkan lalu simpan untuk menghapus realisasi yang tersimpan.">
                <input id="realisasi" name="realisasi" type="text" inputmode="decimal" autocomplete="off" data-numeric
                    placeholder="Contoh: 85 atau 3,5" class="ds-input tabular-nums" aria-describedby="realisasi-helper realisasi-error">
            </x-form.field>

            <x-form.field name="target_simulasi" label="Target untuk simulasi (opsional)"
                helper="Isi bila ingin mencoba target lain. Hanya dipakai untuk menghitung di sini, tidak disimpan.">
                <input id="target_simulasi" name="target_simulasi" type="text" inputmode="decimal" autocomplete="off" data-numeric
                    placeholder="Kosongkan untuk memakai target IKU" class="ds-input tabular-nums" aria-describedby="target_simulasi-helper target_simulasi-error">
            </x-form.field>

            <x-form.field name="catatan" label="Catatan realisasi" helper="Opsional. Keterangan singkat tentang angka realisasi ini.">
                <textarea id="catatan" name="catatan" rows="2" maxlength="2000" class="ds-input" aria-describedby="catatan-helper catatan-error"></textarea>
            </x-form.field>

            <div data-hasil hidden aria-live="polite" class="rounded-xl border border-primary bg-primary-container p-5 flex flex-col gap-3">
                <span class="font-label text-label-md text-on-primary-container">Hasil simulasi (tidak disimpan)</span>
                <span class="font-headline text-display-lg-mobile text-on-primary-container tabular-nums" data-hasil-angka>–</span>
                <div class="h-3 rounded-full bg-surface-container-lowest overflow-hidden" aria-hidden="true">
                    <div class="h-3 rounded-full bg-primary" data-hasil-bar></div>
                </div>
                <p class="font-body text-body-md text-on-primary-container" data-hasil-teks></p>
                <p class="hidden font-body text-body-md text-on-warning-container bg-warning-container rounded-md px-3 py-2" data-hasil-catatan></p>
            </div>
        </div>

        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Tutup</x-button>
            <x-button variant="secondary" icon="calculator" data-action="hitung">Hitung Capaian</x-button>
            @unless ($tahun->terkunci)
                <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Realisasi</x-button>
            @endunless
        </div>
    </form>
</x-modal>
