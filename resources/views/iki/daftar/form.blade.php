{{--
    Halaman form Tambah/Ubah IKI (pengecualian modal-first yang disetujui DESIGN.md §3.1).
    Saat Tambah: admin dapat membuat klaster baru (kode otomatis IKI-N) ATAU memilih klaster induk
    yang sudah ada untuk otomatis menambah Sub IKI (kode otomatis prefix induk + suffix A/B/C...).
--}}
@extends('layouts.template')

@php
    $edit = $iki !== null;
    $aktorBawaan = $aktorBawaan ?? ($iki?->aktor ?? \App\Enums\AktorIki::Dosen);
    $routeKembali = route($aktorBawaan->routeIndex());
    $labelKembali = $aktorBawaan === \App\Enums\AktorIki::Tendik ? 'IKI Tendik' : 'IKI Dosen';
    $nilai = $nilai ?? [];
    $jumlahSub = (int) ($nilai['jumlah_sub'] ?? 0);
    $v = fn (string $kolom, $bawaan = null) => $iki?->{$kolom} ?? $bawaan;

    $itemSumber = $opsi['sumber']->map(fn ($s) => ['id' => $s->id, 'label' => $s->nama])->all();
@endphp

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-5xl w-full mx-auto flex flex-col gap-6">
        <x-page-header :title="$edit ? 'Ubah IKI' : 'Tambah IKI'"
            :description="$edit ? 'Ubah klaster IKI '.$aktorBawaan->formatKode((string) $iki->kode).' ('.$iki->aktor?->label().').' : 'Tambahkan klaster IKI baru atau pilih klaster induk untuk menambahkan Sub IKI (seperti 2A, 2B, 2C).'"
            :breadcrumbs="[['label' => 'Indikator Kinerja Individu'], ['label' => $labelKembali, 'url' => $routeKembali], ['label' => $edit ? 'Ubah IKI' : 'Tambah IKI']]" />

        <form novalidate data-form-iki class="flex flex-col gap-6"
            data-url="{{ $edit ? route('iki.update', $iki) : route('iki.store') }}"
            data-method="{{ $edit ? 'PUT' : 'POST' }}"
            data-kode-dosen="{{ $opsi['kode_berikutnya']['dosen'] ?? 'IKI-1' }}"
            data-kode-tendik="{{ $opsi['kode_berikutnya']['tendik'] ?? 'IKI-1' }}"
            data-mode="{{ $edit ? 'edit' : 'create' }}">

            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>

            @if ($edit)
                <input type="hidden" name="updated_at" value="{{ $iki->updated_at->toJSON() }}">
            @endif

            {{-- 1. Identitas --}}
            <x-form.section title="1. Identitas IKI" description="Pilih kategori pegawai; untuk Dosen dapat menambahkan klaster baru (IKI-N) atau Sub IKI (A/B/C), sedangkan Tendik langsung berupa klaster (IKI-TN).">
                @unless ($edit)
                    <div data-tab-jenis-wrap class="inline-flex items-center gap-1 p-1 rounded-xl bg-surface-container-low border border-outline-variant w-fit"
                        role="tablist" aria-label="Jenis data IKI yang ditambahkan">
                        <button type="button" role="tab" data-tab-jenis="klaster" aria-selected="true"
                            class="min-h-11 px-4 rounded-lg font-label text-label-lg bg-primary text-on-primary transition-colors">
                            Klaster IKI Baru
                        </button>
                        <button type="button" role="tab" data-tab-jenis="sub" aria-selected="false"
                            class="min-h-11 px-4 rounded-lg font-label text-label-lg text-on-surface hover:bg-surface-container transition-colors">
                            Sub IKI (A / B / C)
                        </button>
                    </div>
                @endunless

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-form.field name="aktor" label="Kategori pegawai" required
                        helper="{{ $jumlahSub > 0 ? 'Terkunci karena klaster ini sudah memiliki Sub IKI.' : 'Skema Dosen dan Tendik dipisahkan.' }}">
                        <select id="aktor" name="aktor" required class="ds-input" @disabled($jumlahSub > 0)
                            aria-describedby="aktor-helper aktor-error">
                            @foreach (\App\Enums\AktorIki::cases() as $aktor)
                                <option value="{{ $aktor->value }}" @selected($aktorBawaan === $aktor)>{{ $aktor->label() }}</option>
                            @endforeach
                        </select>
                        @if ($jumlahSub > 0)
                            <input type="hidden" name="aktor" value="{{ $iki->aktor->value }}">
                        @endif
                    </x-form.field>

                    @unless ($edit)
                        <div data-wrap-induk hidden>
                            <x-form.field name="parent_iki_id" label="Pilih klaster induk" required
                                helper="Wajib pilih klaster induk agar otomatis menjadi Sub IKI (mis. IKI-2 → IKI-2C).">
                                <select id="parent_iki_id" name="parent_iki_id" disabled class="ds-input" aria-describedby="parent_iki_id-helper parent_iki_id-error">
                                    <option value="">Pilih klaster…</option>
                                    @foreach ($opsi['klaster_induk'] as $induk)
                                        <option value="{{ $induk['id'] }}"
                                            data-aktor="{{ $induk['aktor'] }}"
                                            data-next-kode="{{ $induk['kode_sub_berikutnya'] }}"
                                            data-plafon="{{ $induk['bobot'] }}"
                                            data-sisa="{{ $induk['sisa_bobot'] }}">{{ $induk['kode'] }}</option>
                                    @endforeach
                                </select>
                            </x-form.field>
                        </div>
                    @endunless
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-form.field name="kode" label="Kode IKI (Otomatis)"
                        helper="{{ $edit ? 'Kode ditetapkan otomatis saat dibuat.' : 'Otomatis mengikuti klaster baru (IKI-N) atau prefix klaster induk + huruf (mis. IKI-2C).' }}">
                        <input id="kode" type="text" readonly tabindex="-1" data-kode-preview
                            value="{{ $edit ? $aktorBawaan->formatKode((string) $v('kode')) : ($opsi['kode_berikutnya'][$aktorBawaan->value] ?? 'IKI-1') }}"
                            class="ds-input font-mono bg-surface-container-low text-on-surface-variant cursor-default">
                    </x-form.field>

                    <x-form.field name="bobot" label="Bobot (%)" required
                        helper="Dalam persen (0–200). Untuk Sub IKI, tidak boleh melebihi sisa bobot klaster induk.">
                        <input id="bobot" name="bobot" type="text" inputmode="decimal" required autocomplete="off" data-numeric
                            data-raw="{{ $iki?->bobot }}" placeholder="Contoh: 15" class="ds-input tabular-nums"
                            aria-describedby="bobot-helper bobot-error">
                    </x-form.field>
                </div>

                <p data-info-sub hidden class="px-4 py-3 rounded-md bg-primary-container text-on-primary-container font-body text-body-md"></p>

                <x-form.field name="klaster" label="Nama klaster / komponen IKI" required
                    helper="Nama klaster utama atau nama komponen Sub IKI (mis. Publikasi Bereputasi, Kehadiran Fisik).">
                    <input id="klaster" name="klaster" type="text" maxlength="255" required autocomplete="off"
                        value="{{ $v('klaster') }}" placeholder="Contoh: Inovasi Pembelajaran OBE"
                        class="ds-input" aria-describedby="klaster-helper klaster-error">
                </x-form.field>

                @if ($edit && $jumlahSub > 0)
                    <p class="px-4 py-3 rounded-md bg-primary-container text-on-primary-container font-body text-body-md">
                        Klaster ini memiliki <strong>{{ $jumlahSub }} Sub IKI</strong>. Kriteria &amp; skala penilaian dikelola pada masing-masing Sub IKI di halaman
                        <a href="{{ route('iki.sub.index', $iki) }}" class="underline font-semibold">Kelola Sub IKI {{ $iki->kode }}</a>.
                    </p>
                @endif
            </x-form.section>

            {{-- 2. Kriteria, Skala Pengukuran & Sistem Bukti (tampil saat tambah klaster/sub atau edit klaster tanpa sub) --}}
            @if (! $edit || $jumlahSub === 0)
                <x-form.section title="2. Kriteria, Skala Pengukuran &amp; Sistem Bukti"
                    description="Uraian syarat penilaian, skala bertingkat (opsional), dan sistem sumber bukti.">
                    <x-form.field name="sifat_komponen_id" label="Sifat komponen" helper="Opsional. Kelola pilihannya di menu Indikator Kinerja Individu › Sifat Komponen.">
                        <select id="sifat_komponen_id" name="sifat_komponen_id" class="ds-input" aria-describedby="sifat_komponen_id-helper sifat_komponen_id-error">
                            <option value="">Tidak ditentukan</option>
                            @foreach ($opsi['sifat'] as $item)
                                <option value="{{ $item->id }}" @selected($v('sifat_komponen_id') === $item->id)>{{ $item->nama_komponen }}</option>
                            @endforeach
                        </select>
                    </x-form.field>

                    <x-form.field name="kriteria" label="Kriteria penilaian" helper="Wajib diisi bila menambahkan Sub IKI; opsional bila klaster ini nanti akan dipecah ke Sub IKI.">
                        <textarea id="kriteria" name="kriteria" rows="4" maxlength="5000" class="ds-input"
                            aria-describedby="kriteria-helper kriteria-error">{{ $v('kriteria') }}</textarea>
                    </x-form.field>

                    <div class="flex flex-col gap-3">
                        <span class="font-label text-label-lg text-on-surface">Skala pengukuran bertingkat (opsional, maks 3 tingkat)</span>
                        <p class="font-body text-body-sm text-on-surface-variant">Kosongkan seluruh tingkat bila komponen ini dinilai langsung tanpa tier. Skor (%) terisi otomatis dari Nilai maks dan tetap dapat diubah manual.</p>

                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                            @foreach ([1, 2, 3] as $n)
                                <div class="p-4 rounded-lg border border-outline-variant bg-surface-container-low/50 flex flex-col gap-3">
                                    <span class="font-title text-title-md text-on-surface">Tingkat {{ $n }}</span>
                                    <x-form.field name="label_pengukuran_{{ $n }}" label="Label tingkat">
                                        <input id="label_pengukuran_{{ $n }}" name="label_pengukuran_{{ $n }}" type="text" maxlength="255"
                                            value="{{ $v("label_pengukuran_{$n}") }}" placeholder="Contoh: Skor >= 80%" class="ds-input">
                                    </x-form.field>
                                    <x-form.field name="deskripsi_pengukuran_{{ $n }}" label="Keterangan tingkat"
                                        helper="Ditampilkan pada rubrik. Jika dikosongkan, label tingkat digunakan sebagai keterangan.">
                                        <textarea id="deskripsi_pengukuran_{{ $n }}" name="deskripsi_pengukuran_{{ $n }}" rows="3" maxlength="2000"
                                            class="ds-input">{{ $v("deskripsi_pengukuran_{$n}") }}</textarea>
                                    </x-form.field>
                                    <div class="grid grid-cols-2 gap-3">
                                        <x-form.field name="nilai_pengukuran_{{ $n }}_min" label="Nilai min">
                                            <input id="nilai_pengukuran_{{ $n }}_min" name="nilai_pengukuran_{{ $n }}_min" type="text" inputmode="decimal"
                                                data-numeric data-raw="{{ $v("nilai_pengukuran_{$n}_min") }}" class="ds-input tabular-nums">
                                        </x-form.field>
                                        <x-form.field name="nilai_pengukuran_{{ $n }}_max" label="Nilai maks">
                                            <input id="nilai_pengukuran_{{ $n }}_max" name="nilai_pengukuran_{{ $n }}_max" type="text" inputmode="decimal"
                                                data-numeric data-raw="{{ $v("nilai_pengukuran_{$n}_max") }}" class="ds-input tabular-nums">
                                        </x-form.field>
                                    </div>
                                    <x-form.field name="skor_pengukuran_{{ $n }}" label="Skor (%)">
                                        <input id="skor_pengukuran_{{ $n }}" name="skor_pengukuran_{{ $n }}" type="text" inputmode="decimal"
                                            data-numeric data-raw="{{ $v("skor_pengukuran_{$n}") }}" placeholder="Contoh: 15" class="ds-input tabular-nums">
                                    </x-form.field>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <x-form.checklist name="sumber_sistem_ids[]" label="Sistem bukti" :items="$itemSumber"
                        :selected="$nilai['sumber_sistem_ids'] ?? []"
                        helper="Aplikasi/dokumen sumber bukti capaian komponen ini." />
                </x-form.section>
            @endif

            {{-- 3. Pemetaan ke IKU (hanya untuk klaster induk; otomatis disembunyikan bila memilih Sub IKI) --}}
            <div data-bagian-iku>
                <x-form.section title="3. Pemetaan ke IKU" description="Pilih kode IKU yang didukung oleh klaster IKI ini (otomatis terhubung ke seluruh tahun anggaran dengan kode sama).">
                    <x-form.checklist name="kode_iku[]" label="Kode IKU terkait" :items="$opsi['iku']"
                        :selected="$nilai['kode_iku'] ?? []"
                        helper="Opsional. Kosongkan bila klaster ini berlaku umum (mis. IKI-1 SKP)." />
                </x-form.section>
            </div>

            <div class="sticky bottom-0 z-20 -mx-4 sm:-mx-6 lg:-mx-8 px-4 sm:px-6 lg:px-8 py-3 bg-surface-container-lowest border-t border-outline-variant flex flex-wrap justify-end gap-3">
                <x-button variant="secondary" :href="$routeKembali">Batal</x-button>
                <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan IKI</x-button>
            </div>
        </form>
    </section>
@endsection

@section('script')
    <script src="{{ asset_v('js/iki/iki-form.js') }}"></script>
@endsection
