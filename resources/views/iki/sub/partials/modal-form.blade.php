@php
    $itemSumber = $opsi['sumber']->map(fn ($s) => ['id' => $s->id, 'label' => $s->nama])->all();
@endphp

<x-modal id="modal-sub-iki" title="Tambah Sub IKI" size="lg">
    <form novalidate data-form-sub-iki>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>

            <input type="hidden" name="updated_at">

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-form.field name="kode" label="Kode Sub IKI (Otomatis)" helper="Otomatis dari prefix klaster {{ $iki->kode }} + suffix huruf (A, B, C…).">
                    <input id="sub-kode" type="text" readonly tabindex="-1" data-sub-kode-preview
                        value="{{ $kodeBerikutnya }}"
                        class="ds-input font-mono bg-surface-container-low text-on-surface-variant cursor-default">
                </x-form.field>

                <x-form.field name="bobot" label="Bobot (%)" required helper="Maks sesuai sisa klaster.">
                    <input id="sub-bobot" name="bobot" type="text" inputmode="decimal" required autocomplete="off" data-numeric
                        placeholder="Contoh: 10" class="ds-input tabular-nums">
                </x-form.field>

                <x-form.field name="sifat_komponen_id" label="Sifat komponen" helper="Opsional.">
                    <select id="sub-sifat" name="sifat_komponen_id" class="ds-input">
                        <option value="">Tidak ditentukan</option>
                        @foreach ($opsi['sifat'] as $item)
                            <option value="{{ $item->id }}">{{ $item->nama_komponen }}</option>
                        @endforeach
                    </select>
                </x-form.field>
            </div>

            <x-form.field name="klaster" label="Nama komponen" required helper="Contoh: Publikasi Bereputasi, Kehadiran Fisik.">
                <input id="sub-klaster" name="klaster" type="text" maxlength="255" required autocomplete="off"
                    placeholder="Contoh: Publikasi Bereputasi" class="ds-input">
            </x-form.field>

            <x-form.field name="kriteria" label="Kriteria penilaian" required helper="Uraian syarat pencapaian Sub IKI ini.">
                <textarea id="sub-kriteria" name="kriteria" rows="3" maxlength="5000" required class="ds-input"></textarea>
            </x-form.field>

            <details class="rounded-lg border border-outline-variant px-4 py-3">
                <summary class="font-label text-label-lg text-on-surface cursor-pointer min-h-11 flex items-center">
                    Skala pengukuran bertingkat (opsional, maks 3 tingkat)
                </summary>
                <p class="mt-2 font-body text-body-sm text-on-surface-variant">Skor (%) terisi otomatis dari Nilai maks dan tetap dapat diubah manual.</p>
                <div class="mt-3 grid grid-cols-1 md:grid-cols-3 gap-3">
                    @foreach ([1, 2, 3] as $n)
                        <div class="p-3 rounded-md bg-surface-container-low border border-outline-variant flex flex-col gap-2.5">
                            <span class="font-label text-label-md text-on-surface">Tingkat {{ $n }}</span>
                            <x-form.field name="label_pengukuran_{{ $n }}" label="Label">
                                <input name="label_pengukuran_{{ $n }}" type="text" maxlength="255" class="ds-input" placeholder="Label tier">
                            </x-form.field>
                            <x-form.field name="deskripsi_pengukuran_{{ $n }}" label="Keterangan tingkat"
                                helper="Ditampilkan pada rubrik. Jika dikosongkan, label tingkat digunakan sebagai keterangan.">
                                <textarea name="deskripsi_pengukuran_{{ $n }}" rows="3" maxlength="2000" class="ds-input"></textarea>
                            </x-form.field>
                            <div class="grid grid-cols-2 gap-2">
                                <x-form.field name="nilai_pengukuran_{{ $n }}_min" label="Min">
                                    <input name="nilai_pengukuran_{{ $n }}_min" type="text" inputmode="decimal" data-numeric class="ds-input tabular-nums">
                                </x-form.field>
                                <x-form.field name="nilai_pengukuran_{{ $n }}_max" label="Maks">
                                    <input name="nilai_pengukuran_{{ $n }}_max" type="text" inputmode="decimal" data-numeric class="ds-input tabular-nums">
                                </x-form.field>
                            </div>
                            <x-form.field name="skor_pengukuran_{{ $n }}" label="Skor (%)">
                                <input name="skor_pengukuran_{{ $n }}" type="text" inputmode="decimal" data-numeric class="ds-input tabular-nums">
                            </x-form.field>
                        </div>
                    @endforeach
                </div>
            </details>

            <x-form.checklist name="sumber_sistem_ids[]" label="Sistem bukti" :items="$itemSumber" :selected="[]"
                helper="Opsional. Sumber data atau dokumen bukti Sub IKI ini." />
        </div>

        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Sub IKI</x-button>
        </div>
    </form>
</x-modal>
