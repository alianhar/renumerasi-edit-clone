{{-- Panel shortcut keyboard global (dibuka dari menu profil atau Alt+P). --}}
<x-modal id="modal-shortcut" title="Panel Shortcut" size="md">
    <div class="ds-modal__body flex flex-col gap-4">
        <p class="font-body text-body-md text-on-surface-variant">
            Gunakan pintasan keyboard berikut untuk mempercepat navigasi. Di Mac, gunakan tombol Command (⌘) sebagai pengganti Ctrl.
        </p>
        <ul class="flex flex-col gap-2">
            <li class="app-shortcut-row">
                <span class="font-body text-body-md text-on-surface">Fokus ke pencarian umum</span>
                <span class="app-kbd">Ctrl/⌘ + K</span>
            </li>
            <li class="app-shortcut-row">
                <span class="font-body text-body-md text-on-surface">Ganti mode terang / gelap</span>
                <span class="app-kbd">Alt + M</span>
            </li>
            <li class="app-shortcut-row">
                <span class="font-body text-body-md text-on-surface">Aktifkan / keluar layar penuh</span>
                <span class="app-kbd">Alt + F</span>
            </li>
            <li class="app-shortcut-row">
                <span class="font-body text-body-md text-on-surface">Buka panel shortcut</span>
                <span class="app-kbd">Alt + P</span>
            </li>
            <li class="app-shortcut-row">
                <span class="font-body text-body-md text-on-surface">Tutup menu atau hasil pencarian</span>
                <span class="app-kbd">Esc</span>
            </li>
        </ul>
    </div>
    <div class="ds-modal__footer">
        <x-button data-modal-close>Tutup</x-button>
    </div>
</x-modal>
