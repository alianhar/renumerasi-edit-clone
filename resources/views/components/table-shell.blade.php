@props([
    'id',
    // Teks untuk pembaca layar, mis. "Daftar satuan".
    'caption',
])

@once
    @push('table_styles')
        {{-- Library dari CDN: versi dikunci + integrity (SRI). Ubah versi = hitung ulang hash (SECURITY.md §4). --}}
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-dt@3.1.8/css/dataTables.dataTables.min.css"
            integrity="sha384-IkYzSBi8dm4Cg6IWFobByqhtleZ+PI1q8HYZXz9QgfRw+9LiJ3uVKcGDIWZFa+0k" crossorigin="anonymous">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-responsive-dt@4.1.1/css/responsive.dataTables.min.css"
            integrity="sha384-rD9iFEGdmnGBfe9oe/nZnuBTF91n27kh4fXP+vDi05QaEVQ/nLvsSmFIjeYbNJYS" crossorigin="anonymous">
        <link rel="stylesheet" href="{{ asset_v('css/core/datatables.css') }}">
    @endpush

    @push('table_scripts')
        <script src="https://cdn.jsdelivr.net/npm/datatables.net@3.1.8/js/dataTables.min.js"
            integrity="sha384-db9oumPM423EegB6BjeUhpz9Z4frvJn1awTYn6d+g4tWBZR2yCZJapTLThWOLHCd" crossorigin="anonymous"></script>
        <script src="https://cdn.jsdelivr.net/npm/datatables.net-dt@3.1.8/js/dataTables.dataTables.min.js"
            integrity="sha384-H4zc+2soi+YcUQHEEQ9UHIqnrW0SIGyMrLkKwc+b3yJctlfzJVY8I9mG8Pp4iigI" crossorigin="anonymous"></script>
        <script src="https://cdn.jsdelivr.net/npm/datatables.net-responsive@4.1.1/js/dataTables.responsive.min.js"
            integrity="sha384-PQkuArYpt1S0q5TqF/LnSkmadKwFyLBnPgdKgxfzpZy+h8UOk/jF3895MC6ZbHof" crossorigin="anonymous"></script>
        <script src="https://cdn.jsdelivr.net/npm/datatables.net-responsive-dt@4.1.1/js/responsive.dataTables.min.js"
            integrity="sha384-xQ1IllGX/29oWvRn+RBc5Rp/CjeK6VkoaDUb6YPEHiQrbD0kQiVv4fQoJS2290HV" crossorigin="anonymous"></script>
        <script src="{{ asset_v('js/core/datatable.js') }}"></script>
    @endpush
@endonce

{{--
    Wadah tabel DataTables. public/js/core/datatable.js (App.table.create) mengisi tabel,
    dan menampilkan [data-table-error] bila data gagal dimuat (tombol "Coba lagi" memanggil reload).
--}}
<div class="ds-card p-4 sm:p-5 flex flex-col gap-4">
    <div data-table-error hidden role="alert"
        class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 rounded-md bg-error-container text-on-error-container">
        <span class="flex items-center gap-2 font-body text-body-md">
            <x-lucide-circle-alert class="w-5 h-5 shrink-0" aria-hidden="true" />
            <span data-table-error-text>Data gagal dimuat.</span>
        </span>
        <x-button variant="secondary" icon="refresh-cw" data-table-retry>Coba lagi</x-button>
    </div>

    <div data-table-loading role="status" aria-live="polite"
        class="flex items-center justify-center min-h-64 px-4 py-12 font-body text-body-md text-on-surface-variant">
        Memuat data…
    </div>

    <div data-table-wrap class="overflow-x-auto" hidden>
        <table id="{{ $id }}" {{ $attributes->class(['row-border w-full']) }}>
            <caption class="sr-only">{{ $caption }}</caption>
            {{ $slot }}
        </table>
    </div>
</div>
