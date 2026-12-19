{{--
    Halaman form IKU (tambah & ubah). Pengecualian modal-first yang disetujui (DESIGN.md §3.1):
    ±20 field dan 4 daftar berulang. Dikirim via AJAX oleh public/js/iku/iku-form.js.
--}}
@extends('layouts.template')

@php
    $edit = $iku !== null;
    $nilai = $nilai ?? [];
    $terkunci = (bool) $tahun->terkunci;
    $v = fn (string $kolom, $bawaan = null) => $iku?->{$kolom} ?? $bawaan;

    $itemJabatan = $opsi['jabatan']->map(fn ($j) => ['id' => $j->id, 'label' => $j->nama_jabatan])->all();
    $itemSumber = $opsi['sumber']->map(fn ($s) => ['id' => $s->id, 'label' => $s->nama])->all();
    $itemUnit = $opsi['unit']->map(fn ($u) => ['id' => $u->id, 'label' => $u->nama_unit])->all();
@endphp

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-5xl w-full mx-auto flex flex-col gap-6">
        <x-page-header :title="$edit ? 'Ubah IKU' : 'Tambah IKU'"
            :description="$edit ? 'Ubah definisi IKU '.$iku->kode_iku.'. Target dan rumus berlaku untuk tahun anggaran '.$tahun->tahun.'.' : 'Isi definisi IKU baru untuk tahun anggaran '.$tahun->tahun.'. Kolom bertanda * wajib diisi.'"
            :breadcrumbs="[['label' => 'Indikator Kinerja Utama'], ['label' => 'Daftar IKU', 'url' => route('iku.daftar.index')], ['label' => $edit ? 'Ubah IKU' : 'Tambah IKU']]" />

        <div class="flex flex-wrap items-center gap-3">
            <span class="ds-badge ds-badge-primary">Tahun anggaran {{ $tahun->tahun }}</span>
            @if ($terkunci)
                <span class="ds-badge ds-badge-warning"><x-lucide-lock class="w-4 h-4" aria-hidden="true" /> Terkunci</span>
            @endif
        </div>

        @if ($terkunci)
            <div role="alert" class="flex items-start gap-3 px-4 py-3 rounded-md bg-warning-container text-on-warning-container">
                <x-lucide-lock class="w-5 h-5 mt-0.5 shrink-0" aria-hidden="true" />
                <p class="font-body text-body-md">
                    Tahun anggaran {{ $tahun->tahun }} terkunci, jadi IKU tidak dapat disimpan.
                    Buka kunci di Data Master › Tahun Anggaran bila perubahan memang diperlukan.
                </p>
            </div>
        @endif

        <form novalidate data-form-iku class="flex flex-col gap-6"
            data-url="{{ $edit ? route('iku.daftar.update', $iku) : route('iku.daftar.store') }}"
            data-method="{{ $edit ? 'PUT' : 'POST' }}">

            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>

            @if ($edit)
                <input type="hidden" name="updated_at" value="{{ $iku->updated_at->toJSON() }}">
            @endif

            {{-- 1. Identitas --}}
            <x-form.section title="1. Identitas IKU" description="Kode, satuan, dan sasaran yang menaungi IKU ini.">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-form.field name="kode_iku" label="Kode IKU" required helper="Unik pada satu tahun anggaran. Contoh: IKU.UINSU.01">
                        <input id="kode_iku" name="kode_iku" type="text" maxlength="30" required autocomplete="off"
                            value="{{ $v('kode_iku') }}" placeholder="Contoh: IKU.UINSU.01" class="ds-input font-mono"
                            aria-describedby="kode_iku-helper kode_iku-error">
                    </x-form.field>

                    <x-form.field name="satuan_id" label="Satuan" required helper="Satuan ukur target dan realisasi. Kelola di Data Master › Satuan.">
                        <select id="satuan_id" name="satuan_id" required class="ds-input" aria-describedby="satuan_id-helper satuan_id-error">
                            <option value="">Pilih satuan…</option>
                            @foreach ($opsi['satuan'] as $item)
                                <option value="{{ $item->id }}" @selected($v('satuan_id') === $item->id)>{{ $item->nama_satuan }}</option>
                            @endforeach
                        </select>
                    </x-form.field>
                </div>

                <x-form.field name="sasaran_indikator_id" label="Sasaran / indikator induk KONKIN" required
                    helper="Pilih sasaran strategis yang menaungi IKU ini. Kelompok indikator mengikuti sasaran secara otomatis.">
                    <select id="sasaran_indikator_id" name="sasaran_indikator_id" required class="ds-input"
                        aria-describedby="sasaran_indikator_id-helper sasaran_indikator_id-error">
                        <option value="">Pilih sasaran…</option>
                        @foreach ($opsi['kelompok'] as $kelompok)
                            @if ($kelompok->sasaranIndikator->isNotEmpty())
                                <optgroup label="{{ $kelompok->nama }}">
                                    @foreach ($kelompok->sasaranIndikator as $item)
                                        <option value="{{ $item->id }}" data-kelompok-nama="{{ $kelompok->nama }}"
                                            @selected($v('sasaran_indikator_id') === $item->id)>{{ $item->nama }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                    <p class="mt-1 font-body text-body-sm text-on-surface-variant" data-kelompok-preview hidden>
                        Kelompok indikator: <span class="font-medium text-on-surface" data-kelompok-preview-nama></span>
                    </p>
                </x-form.field>

                <x-form.field name="indikator_sasaran_program" label="Indikator Kinerja Utama (IKU)" required
                    helper="Nama lengkap IKU seperti tertulis di SK Rektor. Maksimal 1.000 karakter.">
                    <textarea id="indikator_sasaran_program" name="indikator_sasaran_program" rows="3" maxlength="1000" required
                        placeholder="Contoh: Persentase lulusan yang terserap di dunia kerja" class="ds-input"
                        aria-describedby="indikator_sasaran_program-helper indikator_sasaran_program-error">{{ $v('indikator_sasaran_program') }}</textarea>
                </x-form.field>

                <x-form.field name="deskripsi_indikator_sasaran_program" label="Deskripsi IKU"
                    helper="Opsional. Definisi operasional dan kriteria validitas dari SK.">
                    <textarea id="deskripsi_indikator_sasaran_program" name="deskripsi_indikator_sasaran_program" rows="4" maxlength="5000"
                        placeholder="Tuliskan definisi operasional dan kriteria validitas IKU dari SK…" class="ds-input"
                        aria-describedby="deskripsi_indikator_sasaran_program-helper deskripsi_indikator_sasaran_program-error">{{ $v('deskripsi_indikator_sasaran_program') }}</textarea>
                </x-form.field>

                <fieldset class="flex flex-col gap-1.5">
                    <legend class="font-label text-label-lg text-on-surface">Status <span class="text-error" aria-hidden="true">*</span></legend>
                    <div class="flex flex-wrap gap-3">
                        @foreach (\App\Enums\StatusIku::cases() as $status)
                            <label class="inline-flex items-center gap-3 min-h-11 px-4 rounded-md border border-surface-container-high bg-surface-container-lowest cursor-pointer">
                                <input type="radio" name="status" value="{{ $status->value }}" class="w-5 h-5 accent-primary"
                                    @checked(($iku?->status?->value ?? 'aktif') === $status->value)>
                                <span class="font-body text-body-md text-on-surface">{{ $status->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="font-body text-body-sm text-on-surface-variant">Pilih Nonaktif bila IKU ini sudah tidak dipakai, tanpa menghapus datanya.</p>
                    <p id="status-error" class="font-body text-body-sm text-error font-medium" data-error-for="status" hidden></p>
                </fieldset>
            </x-form.section>

            {{-- 2. Pengukuran --}}
            <x-form.section title="2. Pengukuran" description="Target, arah capaian, dan rumus perhitungan.">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-form.field name="target" label="Target tahun {{ $tahun->tahun }} (level universitas)"
                        helper="Boleh dikosongkan dulu. Gunakan koma untuk desimal, mis. 3,5. Contoh Rupiah: 200.269.125.000">
                        <input id="target" name="target" type="text" inputmode="decimal" autocomplete="off" data-numeric
                            data-raw="{{ $iku?->target }}" placeholder="Contoh: 85 atau 3,5" class="ds-input tabular-nums"
                            aria-describedby="target-helper target-error">
                    </x-form.field>

                    <x-form.field name="periode_waktu" label="Periode pelaporan" required helper="Seberapa sering capaian IKU ini dilaporkan.">
                        <select id="periode_waktu" name="periode_waktu" required class="ds-input" aria-describedby="periode_waktu-helper periode_waktu-error">
                            @foreach (\App\Enums\PeriodeWaktu::cases() as $periode)
                                <option value="{{ $periode->value }}" @selected(($iku?->periode_waktu?->value ?? 'triwulan') === $periode->value)>{{ $periode->label() }}</option>
                            @endforeach
                        </select>
                    </x-form.field>
                </div>

                <fieldset class="flex flex-col gap-1.5">
                    <legend class="font-label text-label-lg text-on-surface">Arah capaian <span class="text-error" aria-hidden="true">*</span></legend>
                    <div class="flex flex-wrap gap-3">
                        @foreach (\App\Enums\Polaritas::cases() as $polaritas)
                            <label class="inline-flex items-center gap-3 min-h-11 px-4 rounded-md border border-surface-container-high bg-surface-container-lowest cursor-pointer">
                                <input type="radio" name="polaritas" value="{{ $polaritas->value }}" class="w-5 h-5 accent-primary"
                                    @checked(($iku?->polaritas?->value ?? 'naik') === $polaritas->value)>
                                <span class="font-body text-body-md text-on-surface">{{ $polaritas->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="font-body text-body-sm text-on-surface-variant">
                        Menentukan rumus capaian. Semakin besar semakin baik: Realisasi ÷ Target × 100%. Semakin kecil semakin baik (mis. masa tunggu, peringkat): Target ÷ Realisasi × 100%.
                    </p>
                    <p id="polaritas-error" class="font-body text-body-sm text-error font-medium" data-error-for="polaritas" hidden></p>
                </fieldset>

                <x-form.field name="formula_perhitungan" label="Formula perhitungan"
                    helper="Opsional. Tulis cara menghitung realisasi dan capaian dari SK. Gunakan tombol rumus matematika di toolbar editor untuk menyisipkan formula.">
                    <textarea id="formula_perhitungan" name="formula_perhitungan" rows="5" maxlength="5000"
                        placeholder="Contoh: Capaian = (Realisasi / Target) × 100%" class="ds-input"
                        aria-describedby="formula_perhitungan-helper formula_perhitungan-error">{{ $v('formula_perhitungan') }}</textarea>
                </x-form.field>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-form.field name="deskripsi_pembilang" label="Deskripsi pembilang" helper="Opsional, informasi saja. Apa yang dihitung sebagai pembilang.">
                        <textarea id="deskripsi_pembilang" name="deskripsi_pembilang" rows="3" maxlength="1000"
                            placeholder="Contoh: Jumlah lulusan yang terserap di dunia kerja" class="ds-input"
                            aria-describedby="deskripsi_pembilang-helper deskripsi_pembilang-error">{{ $v('deskripsi_pembilang') }}</textarea>
                    </x-form.field>
                    <x-form.field name="deskripsi_penyebut" label="Deskripsi penyebut" helper="Opsional, informasi saja. Apa yang dihitung sebagai penyebut.">
                        <textarea id="deskripsi_penyebut" name="deskripsi_penyebut" rows="3" maxlength="1000"
                            placeholder="Contoh: Jumlah lulusan" class="ds-input"
                            aria-describedby="deskripsi_penyebut-helper deskripsi_penyebut-error">{{ $v('deskripsi_penyebut') }}</textarea>
                    </x-form.field>
                </div>

                <x-form.field name="catatan" label="Catatan" helper="Opsional. Catatan untuk IKU pada tahun ini; juga tampil di isian realisasi dan dikosongkan saat IKU disalin ke tahun lain.">
                    <textarea id="catatan" name="catatan" rows="3" maxlength="2000"
                        placeholder="Contoh: Catatan untuk IKU tahun ini (opsional)" class="ds-input"
                        aria-describedby="catatan-helper catatan-error">{{ $v('catatan') }}</textarea>
                </x-form.field>
            </x-form.section>

            {{-- 3. PIC --}}
            <x-form.section title="3. Penanggung jawab (PIC)" description="Pilih satu jabatan untuk setiap tingkat. Jabatan yang sudah dipilih di satu tingkat tidak dapat dipilih di tingkat lain.">
                <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                    <x-form.checklist name="pic_1[]" label="PIC 1" :items="$itemJabatan" :selected="$nilai['pic_1'] ?? []" :single="true" group="pic" />
                    <x-form.checklist name="pic_2[]" label="PIC 2" :items="$itemJabatan" :selected="$nilai['pic_2'] ?? []" :single="true" group="pic" />
                    <x-form.checklist name="pic_3[]" label="PIC 3" :items="$itemJabatan" :selected="$nilai['pic_3'] ?? []" :single="true" group="pic" />
                </div>
            </x-form.section>

            {{-- 4. Sumber & bukti --}}
            <x-form.section title="4. Sumber data dan bukti" description="Dari mana data IKU diambil, siapa yang memverifikasi, dan dokumen apa yang menjadi bukti.">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <x-form.checklist name="sumber_sistem_ids[]" label="Sumber sistem" :items="$itemSumber" :selected="$nilai['sumber_sistem_ids'] ?? []"
                        helper="Aplikasi atau dashboard asal data. Kelola di Data Master › Sumber Sistem." />
                    <x-form.checklist name="verifikator_ids[]" label="Unit verifikator" :items="$itemUnit" :selected="$nilai['verifikator_ids'] ?? []"
                        helper="Unit kerja yang memverifikasi data IKU ini." />
                </div>

                <div class="flex flex-col gap-2">
                    <span class="font-label text-label-lg text-on-surface">Dokumen bukti</span>
                    <p class="font-body text-body-sm text-on-surface-variant">Nama dokumen yang wajib dilampirkan sebagai bukti capaian. Baris yang dikosongkan diabaikan.</p>

                    <div data-repeater class="flex flex-col gap-3">
                        <div data-repeater-list class="flex flex-col gap-3">
                            @php($dokumenBukti = $nilai['dokumen_bukti'] ?? [])
                            @if (empty($dokumenBukti))
                                <div data-repeater-row class="flex flex-wrap items-center gap-3">
                                    <input type="text" name="dokumen_bukti[]" value="" maxlength="255" autocomplete="off"
                                        aria-label="Nama dokumen bukti" class="ds-input flex-1 min-w-64" placeholder="Contoh: Laporan Keuangan Audited">
                                    <x-button variant="secondary" icon="trash-2" data-repeater-remove>Hapus baris</x-button>
                                </div>
                            @else
                                @foreach ($dokumenBukti as $nama)
                                    <div data-repeater-row class="flex flex-wrap items-center gap-3">
                                        <input type="text" name="dokumen_bukti[]" value="{{ $nama }}" maxlength="255" autocomplete="off"
                                            aria-label="Nama dokumen bukti" class="ds-input flex-1 min-w-64" placeholder="Contoh: Laporan Keuangan Audited">
                                        <x-button variant="secondary" icon="trash-2" data-repeater-remove>Hapus baris</x-button>
                                    </div>
                                @endforeach
                            @endif
                        </div>
                        <template data-repeater-template>
                            <div data-repeater-row class="flex flex-wrap items-center gap-3">
                                <input type="text" name="dokumen_bukti[]" value="" maxlength="255" autocomplete="off"
                                    aria-label="Nama dokumen bukti" class="ds-input flex-1 min-w-64" placeholder="Contoh: Laporan Keuangan Audited">
                                <x-button variant="secondary" icon="trash-2" data-repeater-remove>Hapus baris</x-button>
                            </div>
                        </template>
                        <div>
                            <x-button variant="secondary" icon="plus" data-repeater-add>Tambah dokumen bukti</x-button>
                        </div>
                        <p id="dokumen_bukti-error" class="font-body text-body-sm text-error font-medium" data-error-for="dokumen_bukti" hidden></p>
                    </div>
                </div>
            </x-form.section>

            {{-- Tombol menempel di bawah layar --}}
            <div class="sticky bottom-0 z-20 -mx-4 sm:-mx-6 lg:-mx-8 px-4 sm:px-6 lg:px-8 py-3 bg-surface-container-lowest border-t border-outline-variant flex flex-wrap justify-end gap-3">
                <x-button variant="secondary" :href="route('iku.daftar.index')">Batal</x-button>
                <x-button type="submit" icon="check" data-loading-text="Menyimpan…" :disabled="$terkunci">Simpan IKU</x-button>
            </div>
        </form>
    </section>
@endsection

@section('style')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/ckeditor5@49.3.1/dist/browser/ckeditor5.css"
        integrity="sha384-3Zl8xHfwf9Antk/qapcW/utRZ/6tf60kKGDzP50RxM8twU5f9z8HgPIiWlyDkVhd" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@isaul32/ckeditor5-math@49.2.0/dist/browser/index.css"
        integrity="sha384-4oSl+53Ons61qULGAM4yVLgzgJQ/tVzlFpDYVQpsVg3w5EUKUYBs1JhhKodOEsw6" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.19.1/dist/katex.min.css"
        integrity="sha384-WwGtaC6ywCHxA5cstpj/3+xIZvTez8dq2IcBQaXRkenHZ7FVVq1ZROtURwfbtTlG" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset_v('css/iku/formula.css') }}">
@endsection

@section('script')
    <script src="https://cdn.jsdelivr.net/npm/katex@0.19.1/dist/katex.min.js"
        integrity="sha384-a1WQdjRj162i159OYq041X6I4K8NenkrI09LlPmiHg0YOb7CR+wJOraXwK9abpnE" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/ckeditor5@49.3.1/dist/browser/ckeditor5.umd.js"
        integrity="sha384-9wqm2BjD+zA4qASdB/iYiBgvwdjUpuA6IwM2Fm9o9z8ocEMykAZirWzHYm1h/aWA" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/ckeditor5@49.3.1/dist/translations/id.umd.js"
        integrity="sha384-I15ougRBN4d7WH6UDDngaEq4RPMyjE2IZsl25py6DKlwzuHGt+//Vp0d5Pi7CTPR" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@isaul32/ckeditor5-math@49.2.0/dist/browser/index.umd.js"
        integrity="sha384-pOL7GYMJy3IXQCDIsq+Q93e2kKiy9Sgcts5fUz73X0GrP0hwmx2NVrmFIEnK3rVK" crossorigin="anonymous"></script>
    <script src="{{ asset_v('js/iku/iku-form.js') }}"></script>
    <script src="{{ asset_v('js/iku/formula-editor.js') }}"></script>
@endsection
