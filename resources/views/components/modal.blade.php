@props([
    'id',
    'title' => '',
    // sm (<=3 field), md (4-6), lg (7-10), xl (detail/tabel kecil). DESIGN.md §3.2
    'size' => 'md',
    // right = panel samping dari kanan (default); center = modal di tengah bila memang diperlukan.
    'placement' => 'right',
])

{{--
    Modal bersama. Dibuka/ditutup oleh public/js/core/modal.js (App.modal.open / App.modal.close).
    Slot default = isi modal. Untuk form: <form> berisi <div class="ds-modal__body"> dan <div class="ds-modal__footer">
    (lihat resources/views/master/satuan/partials/modal-form.blade.php).
    Tombol apa pun dengan [data-modal-close] menutup modal (dengan konfirmasi bila form sudah diubah).
--}}
<div id="{{ $id }}" class="ds-modal{{ $placement === 'right' ? ' ds-modal--right' : '' }}" hidden data-modal>
    <div class="ds-modal__dialog ds-modal__dialog--{{ $size }}" role="dialog" aria-modal="true"
        aria-labelledby="{{ $id }}-title" tabindex="-1">
        <div class="ds-modal__header">
            <h2 id="{{ $id }}-title" class="font-headline text-headline-md text-on-surface" data-modal-title>{{ $title }}</h2>
            <button type="button" data-modal-close aria-label="Tutup"
                class="inline-flex items-center justify-center w-11 h-11 rounded-md text-on-surface-variant hover:bg-surface-container-low shrink-0">
                <x-lucide-x class="w-6 h-6" aria-hidden="true" />
            </button>
        </div>
        {{ $slot }}
    </div>
</div>
