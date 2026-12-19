@extends('layouts.template')

@php($terkunci = (bool) $tahun->terkunci)

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-katalog-page
        data-terkunci="{{ $terkunci ? '1' : '0' }}"
        data-url-data="{{ route('iku.katalog.data') }}"
        data-url-store="{{ route('iku.katalog.store') }}"
        data-url-item="{{ route('iku.katalog.update', ['katalogKegiatan' => '__ID__']) }}">

        <x-page-header title="Katalog Kegiatan"
            description="Kegiatan yang mendukung tiap IKU pada tahun anggaran yang dipilih di bagian atas halaman."
            :breadcrumbs="[['label' => 'Indikator Kinerja Utama'], ['label' => 'Katalog Kegiatan']]">
            <x-slot:actions>
                @unless ($terkunci)
                    <x-button icon="plus" data-action="create">Tambah Kegiatan</x-button>
                @endunless
            </x-slot:actions>
        </x-page-header>

        <div class="flex flex-wrap items-center gap-3">
            <span class="ds-badge ds-badge-primary">Tahun anggaran {{ $tahun->tahun }}</span>
            @if ($terkunci)
                <span class="ds-badge ds-badge-warning"><x-lucide-lock class="w-4 h-4" aria-hidden="true" /> Terkunci</span>
            @endif
        </div>

        @if ($terkunci)
            <div role="status" class="flex items-start gap-3 px-4 py-3 rounded-md bg-warning-container text-on-warning-container">
                <x-lucide-lock class="w-5 h-5 mt-0.5 shrink-0" aria-hidden="true" />
                <p class="font-body text-body-md">
                    Tahun anggaran {{ $tahun->tahun }} sedang terkunci, jadi katalog hanya dapat dilihat.
                    Buka kunci di Data Master › Tahun Anggaran bila perubahan memang diperlukan.
                </p>
            </div>
        @endif

        <div class="flex flex-col gap-1.5 max-w-xl">
            <label for="filter-iku" class="font-label text-label-md text-on-surface-variant">Tampilkan kegiatan untuk IKU</label>
            <select id="filter-iku" class="ds-input">
                <option value="">Semua IKU</option>
                @foreach ($iku as $item)
                    <option value="{{ $item['kode'] }}">{{ $item['kode'] }} — {{ \Illuminate\Support\Str::limit($item['indikator'], 70) }}</option>
                @endforeach
            </select>
        </div>

        <x-table-shell id="tabel-katalog" caption="Daftar katalog kegiatan">
            <thead>
                <tr>
                    <th>IKU</th>
                    <th>Kode Kegiatan</th>
                    <th>Nama Kegiatan</th>
                    <th>Output</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@unless ($terkunci)
    @push('modals')
        <x-modal id="modal-katalog" title="Tambah Kegiatan" size="lg">
            <form novalidate data-form-katalog>
                <div class="ds-modal__body flex flex-col gap-5">
                    <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>

                    <input type="hidden" name="updated_at">

                    <x-form.field name="iku_id" label="IKU" required
                        helper="IKU yang dibantu oleh kegiatan ini. Tidak dapat diganti setelah disimpan.">
                        <select id="iku_id" name="iku_id" required class="ds-input" aria-describedby="iku_id-helper iku_id-error">
                            <option value="">Pilih IKU…</option>
                            @foreach ($iku as $item)
                                <option value="{{ $item['id'] }}" data-kode="{{ $item['kode_berikutnya'] }}">{{ $item['kode'] }} — {{ \Illuminate\Support\Str::limit($item['indikator'], 80) }}</option>
                            @endforeach
                        </select>
                    </x-form.field>

                    <x-form.field name="kode_kegiatan" label="Kode kegiatan" required
                        helper="Dibuat otomatis dari kode IKU yang dipilih, format: {kode IKU}-KEG-XX. Contoh: IKU.UINSU.01-KEG-01">
                        <input id="kode_kegiatan" name="kode_kegiatan" type="text" maxlength="50" required autocomplete="off"
                            placeholder="Pilih IKU terlebih dahulu" class="ds-input font-mono" aria-describedby="kode_kegiatan-helper kode_kegiatan-error">
                    </x-form.field>

                    <x-form.field name="nama_kegiatan" label="Nama kegiatan" required helper="Maksimal 2.000 karakter.">
                        <textarea id="nama_kegiatan" name="nama_kegiatan" rows="3" maxlength="2000" required
                            class="ds-input" aria-describedby="nama_kegiatan-helper nama_kegiatan-error"></textarea>
                    </x-form.field>

                    <x-form.field name="output" label="Output" helper="Opsional. Hasil yang dihasilkan kegiatan ini.">
                        <textarea id="output" name="output" rows="2" maxlength="2000"
                            class="ds-input" aria-describedby="output-helper output-error"></textarea>
                    </x-form.field>
                </div>

                <div class="ds-modal__footer">
                    <x-button variant="secondary" data-modal-close>Batal</x-button>
                    <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan Kegiatan</x-button>
                </div>
            </form>
        </x-modal>
    @endpush
@endunless

@section('script')
    <script src="{{ asset_v('js/iku/katalog.js') }}"></script>
@endsection
