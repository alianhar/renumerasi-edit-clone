@extends('layouts.template')

@section('content')
    <section class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col gap-6"
        data-aktivitas-page
        data-url-data="{{ route('pengguna.aktivitas.data') }}"
        data-url-show="{{ route('pengguna.aktivitas.show', ['auditLog' => '__ID__']) }}"
        data-maks-hari="{{ $maksHari }}">

        <x-page-header title="Riwayat Aktivitas"
            description="Catatan aksi perubahan data (tambah, ubah, hapus) beserta pengguna dan perannya. Pilih rentang tanggal maksimal {{ $maksHari }} hari."
            :breadcrumbs="[['label' => 'Pengguna'], ['label' => 'Riwayat Aktivitas']]" />

        <form novalidate data-form-filter class="ds-card p-4 sm:p-5 flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <span class="font-title text-title-md text-on-surface">Saring Riwayat</span>
                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Rentang tanggal cepat">
                    <button type="button" data-rentang-hari="7"
                        class="min-h-11 px-3.5 rounded-md border border-outline-variant bg-surface-container-lowest font-label text-label-md text-on-surface hover:bg-surface-container-low">
                        7 Hari
                    </button>
                    <button type="button" data-rentang-hari="30" aria-pressed="true"
                        class="min-h-11 px-3.5 rounded-md border border-primary bg-primary-container font-label text-label-md text-on-primary-container">
                        30 Hari
                    </button>
                    <button type="button" data-rentang-hari="90"
                        class="min-h-11 px-3.5 rounded-md border border-outline-variant bg-surface-container-lowest font-label text-label-md text-on-surface hover:bg-surface-container-low">
                        90 Hari
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                <div class="flex flex-col gap-1.5">
                    <label for="filter-dari" class="font-label text-label-md text-on-surface-variant">Dari tanggal</label>
                    <input id="filter-dari" name="dari" type="date" value="{{ $opsi['default_dari'] }}" class="ds-input">
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="filter-sampai" class="font-label text-label-md text-on-surface-variant">Sampai tanggal</label>
                    <input id="filter-sampai" name="sampai" type="date" value="{{ $opsi['default_sampai'] }}" class="ds-input">
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="filter-aksi" class="font-label text-label-md text-on-surface-variant">Jenis aktivitas</label>
                    <select id="filter-aksi" name="aksi" class="ds-input">
                        <option value="">Semua aktivitas</option>
                        @foreach ($opsi['aksi'] as $item)
                            <option value="{{ $item['value'] }}">{{ $item['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="filter-entitas" class="font-label text-label-md text-on-surface-variant">Jenis data</label>
                    <select id="filter-entitas" name="entitas_tabel" class="ds-input">
                        <option value="">Semua data</option>
                        @foreach ($opsi['entitas'] as $tabel => $label)
                            <option value="{{ $tabel }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="filter-user" class="font-label text-label-md text-on-surface-variant">Pengguna</label>
                    <select id="filter-user" name="user_id" class="ds-input">
                        <option value="">Semua pengguna</option>
                        @foreach ($opsi['pengguna'] as $user)
                            <option value="{{ $user['id'] }}">{{ $user['nama'] }}{{ $user['username'] ? ' ('.$user['username'].')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <p data-filter-error hidden role="alert"
                class="px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md"></p>

            <div class="flex flex-wrap items-center justify-end gap-3">
                <x-button variant="secondary" icon="rotate-ccw" data-action="reset-filter">Atur Ulang</x-button>
                <x-button type="submit" icon="search">Tampilkan</x-button>
            </div>
        </form>

        <x-table-shell id="tabel-aktivitas" caption="Daftar riwayat aktivitas">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pengguna</th>
                    <th>Aktivitas</th>
                    <th>Data</th>
                    <th>Rincian</th>
                </tr>
            </thead>
        </x-table-shell>
    </section>
@endsection

@push('modals')
    @include('pengguna.aktivitas.partials.modal-detail')
@endpush

@section('script')
    <script src="{{ asset_v('js/pengguna/aktivitas.js') }}"></script>
@endsection
