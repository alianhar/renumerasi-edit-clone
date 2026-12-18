@props([
    'id',
    // Teks untuk pembaca layar, mis. "Daftar satuan".
    'caption',
])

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

    <div class="overflow-x-auto">
        <table id="{{ $id }}" {{ $attributes->class(['display stripe w-full']) }}>
            <caption class="sr-only">{{ $caption }}</caption>
            {{ $slot }}
        </table>
    </div>
</div>
