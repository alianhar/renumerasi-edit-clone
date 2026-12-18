@extends('layouts.template')

@php($terkunci = (bool) $tahun->terkunci)

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-unit-page
        data-terkunci="{{ $terkunci ? '1' : '0' }}"
        data-satuan="{{ $iku->satuan?->nama_satuan }}"
        data-url-data="{{ route('iku.unit.data', $iku) }}"
        data-url-store="{{ route('iku.unit.store', $iku) }}"
        data-url-item="{{ route('iku.unit.update', ['iku' => $iku, 'ikuUnitKerja' => '__ID__']) }}">

        <x-page-header title="Target per Unit Kerja"
            description="Target dan realisasi IKU ini untuk tiap unit kerja pada tahun anggaran {{ $tahun->tahun }}."
            :breadcrumbs="[['label' => 'Indikator Kinerja Utama'], ['label' => 'Daftar IKU', 'url' => route('iku.daftar.index')], ['label' => 'Target per Unit Kerja']]">
            <x-slot:actions>
                <x-button variant="secondary" icon="arrow-left" :href="route('iku.daftar.index')">Kembali ke Daftar IKU</x-button>
                @unless ($terkunci)
                    <x-button icon="plus" data-action="create">Tambah Unit Kerja</x-button>
                @endunless
            </x-slot:actions>
        </x-page-header>

        @if ($terkunci)
            <div role="status" class="flex items-start gap-3 px-4 py-3 rounded-md bg-warning-container text-on-warning-container">
                <x-lucide-lock class="w-5 h-5 mt-0.5 shrink-0" aria-hidden="true" />
                <p class="font-body text-body-md">
                    Tahun anggaran {{ $tahun->tahun }} sedang terkunci, jadi data hanya dapat dilihat.
                </p>
            </div>
        @endif

        <div class="ds-card p-5 flex flex-col gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-mono-md text-primary">{{ $iku->kode_iku }}</span>
                <span class="ds-badge ds-badge-primary">Tahun {{ $tahun->tahun }}</span>
                <span class="ds-badge ds-badge-neutral">Satuan: {{ $iku->satuan?->nama_satuan }}</span>
            </div>
            <p class="font-title text-title-lg text-on-surface">{{ $iku->indikator_sasaran_program }}</p>
            <p class="font-body text-body-md text-on-surface-variant">{{ $rumus }}</p>
        </div>

        <x-table-shell id="tabel-unit" caption="Target dan realisasi per unit kerja">
            <thead>
                <tr>
                    <th>Unit Kerja</th>
                    <th>Target</th>
                    <th>Realisasi</th>
                    <th>Capaian</th>
                    <th>Catatan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@unless ($terkunci)
@push('modals')
    <x-modal id="modal-unit" title="Tambah Unit Kerja" size="md">
        <form novalidate data-form-unit>
            <div class="ds-modal__body flex flex-col gap-5">
                <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-form-error></p>

                <input type="hidden" name="updated_at">

                <x-form.field name="unit_kerja_id" label="Unit kerja" required
                    helper="Unit yang sudah punya target untuk IKU ini tidak bisa dipilih lagi. Unit tidak dapat diganti setelah disimpan.">
                    <select id="unit_kerja_id" name="unit_kerja_id" required class="ds-input" aria-describedby="unit_kerja_id-helper unit_kerja_id-error">
                        <option value="">Pilih unit kerja…</option>
                        @foreach ($unit as $item)
                            <option value="{{ $item['id'] }}">{{ $item['nama'] }}</option>
                        @endforeach
                    </select>
                </x-form.field>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <x-form.field name="target" label="Target unit" helper="Boleh dikosongkan dulu. Gunakan koma untuk desimal, mis. 3,5.">
                        <input id="target" name="target" type="text" inputmode="decimal" autocomplete="off" data-numeric
                            placeholder="Contoh: 85 atau 3,5" class="ds-input tabular-nums" aria-describedby="target-helper target-error">
                    </x-form.field>
                    <x-form.field name="realisasi" label="Realisasi unit" helper="Boleh dikosongkan sampai ada hasilnya.">
                        <input id="realisasi" name="realisasi" type="text" inputmode="decimal" autocomplete="off" data-numeric
                            placeholder="Contoh: 85 atau 3,5" class="ds-input tabular-nums" aria-describedby="realisasi-helper realisasi-error">
                    </x-form.field>
                </div>

                <x-form.field name="catatan" label="Catatan" helper="Opsional.">
                    <textarea id="catatan" name="catatan" rows="2" maxlength="2000" class="ds-input" aria-describedby="catatan-helper catatan-error"></textarea>
                </x-form.field>
            </div>

            <div class="ds-modal__footer">
                <x-button variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit" icon="check" data-loading-text="Menyimpan…">Simpan</x-button>
            </div>
        </form>
    </x-modal>
@endpush
@endunless

@section('script')
    <script src="{{ asset_v('js/iku/unit.js') }}"></script>
@endsection
