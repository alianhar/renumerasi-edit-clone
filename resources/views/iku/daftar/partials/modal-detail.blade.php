{{-- Detail IKU (read-only). Isi dibangun public/js/iku/daftar.js dari JSON `iku.daftar.show`. --}}
<x-modal id="modal-detail" title="Detail IKU" size="xl" placement="right">
    <div class="ds-modal__body flex flex-col gap-6" data-detail-body>
        <p class="font-body text-body-md text-on-surface-variant">Memuat detail…</p>
    </div>

    <div class="ds-modal__footer iku-detail-footer">
        <div class="iku-detail-footer__group">
            <a data-detail-unit href="#"
                class="inline-flex items-center justify-center gap-2 min-h-12 px-4 rounded-md border border-surface-container-high bg-surface-container-lowest text-on-surface font-label text-label-lg hover:bg-surface-container-low">
                <x-lucide-building-2 class="w-5 h-5" aria-hidden="true" />
                <span>Target per unit kerja</span>
            </a>
            <button type="button" data-detail-realisasi hidden
                class="inline-flex items-center justify-center gap-2 min-h-12 px-4 rounded-md border border-surface-container-high bg-surface-container-lowest text-on-surface font-label text-label-lg hover:bg-surface-container-low">
                <x-lucide-gauge class="w-5 h-5" aria-hidden="true" />
                <span>{{ $tahun->terkunci ? 'Simulasi Capaian' : 'Realisasi & Simulasi' }}</span>
            </button>
            <button type="button" data-detail-delete hidden
                class="inline-flex items-center justify-center gap-2 min-h-12 px-4 rounded-md border border-error bg-error-container text-on-error-container font-label text-label-lg hover:opacity-90">
                <x-lucide-trash-2 class="w-5 h-5" aria-hidden="true" />
                <span>Hapus IKU</span>
            </button>
        </div>
        <div class="iku-detail-footer__group iku-detail-footer__group--primary">
            <button type="button" data-modal-close
                class="inline-flex items-center justify-center gap-2 min-h-12 px-4 rounded-md border border-surface-container-high bg-surface-container-lowest text-on-surface font-label text-label-lg hover:bg-surface-container-low">
                <span>Tutup</span>
            </button>
            <a data-detail-edit hidden href="#"
                class="inline-flex items-center justify-center gap-2 min-h-12 px-4 rounded-md bg-primary text-on-primary font-label text-label-lg hover:bg-on-primary-container">
                <x-lucide-pencil class="w-5 h-5" aria-hidden="true" />
                <span>Edit IKU</span>
            </a>
        </div>
    </div>
</x-modal>
