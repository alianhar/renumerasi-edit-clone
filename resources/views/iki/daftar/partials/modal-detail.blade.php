{{-- Detail IKI (read-only). Isi dibangun public/js/iki/daftar.js dari JSON `iki.show`. --}}
<x-modal id="modal-detail-iki" title="Detail IKI" size="xl">
    <div class="ds-modal__body flex flex-col gap-6" data-detail-body>
        <p class="font-body text-body-md text-on-surface-variant">Memuat detail…</p>
    </div>

    <div class="ds-modal__footer">
        <a data-detail-sub href="#"
            class="inline-flex items-center justify-center gap-2 min-h-12 px-5 rounded-md border border-surface-container-high bg-surface-container-lowest text-on-surface font-label text-label-lg hover:bg-surface-container-low">
            <x-lucide-list-tree class="w-5 h-5" aria-hidden="true" />
            <span>Kelola Sub IKI</span>
        </a>
        <a data-detail-edit href="#"
            class="inline-flex items-center justify-center gap-2 min-h-12 px-5 rounded-md border border-surface-container-high bg-surface-container-lowest text-on-surface font-label text-label-lg hover:bg-surface-container-low">
            <x-lucide-pencil class="w-5 h-5" aria-hidden="true" />
            <span>Ubah IKI</span>
        </a>
        <x-button data-modal-close>Tutup</x-button>
    </div>
</x-modal>
