{{--
    Modal Kalkulator Simulasi Skor IKI (layout 2 kolom mengikuti prototipe AI Studio):
    Kiri: preset cepat + kontrol slider/tier/alpa per klaster & Sub IKI.
    Kanan: kartu ringkasan sticky Akumulasi Skor IKI sampai plafon 200%.
--}}
<x-modal id="modal-simulasi-iki" title="Simulator Input Capaian & Skor IKI" size="xl">
    <form novalidate data-form-simulasi-iki>
        <div class="ds-modal__body flex flex-col gap-5">
            <p class="hidden px-4 py-3 rounded-md bg-error-container text-on-error-container font-body text-body-md" role="alert" data-simulasi-error></p>

            {{-- Baris Pilih Skema + Preset Cepat --}}
            <div class="flex flex-wrap items-end justify-between gap-4 pb-4 border-b border-outline-variant">
                <div class="flex flex-col gap-1.5 min-w-60">
                    <label for="simulasi-aktor" class="font-label text-label-md text-on-surface-variant">Skema pegawai</label>
                    <select id="simulasi-aktor" name="aktor" class="ds-input">
                        @foreach ($aktorList as $aktor)
                            <option value="{{ $aktor->value }}">{{ $aktor->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Preset simulasi cepat">
                    <button type="button" data-sim-preset="baik"
                        class="min-h-11 px-3.5 rounded-lg border border-outline-variant bg-surface-container-lowest hover:bg-surface-container-low font-label text-label-md text-on-surface">
                        Target Baik (100%)
                    </button>
                    <button type="button" data-sim-preset="unggul"
                        class="min-h-11 px-3.5 rounded-lg border border-outline-variant bg-surface-container-lowest hover:bg-surface-container-low font-label text-label-md text-on-surface">
                        Profil Unggul (150%)
                    </button>
                    <button type="button" data-sim-preset="maksimal"
                        class="min-h-11 px-3.5 rounded-lg border border-primary bg-primary-container text-on-primary-container hover:bg-primary/15 font-label text-label-md">
                        Plafon Maksimal (200%)
                    </button>
                    <button type="button" data-sim-preset="reset"
                        class="min-h-11 px-3.5 rounded-lg border border-outline-variant bg-surface-container-lowest hover:bg-error-container font-label text-label-md text-error">
                        Reset 0%
                    </button>
                </div>
            </div>

            {{-- Layout 2 Kolom: Kiri (Kontrol Komponen) + Kanan (Akumulasi Skor Sticky) --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div data-simulasi-daftar class="lg:col-span-7 flex flex-col gap-3.5">
                    <p class="font-body text-body-md text-on-surface-variant">Memuat daftar komponen IKI…</p>
                </div>

                <aside class="lg:col-span-5 lg:sticky lg:top-0 flex flex-col gap-4 p-5 rounded-xl border border-outline-variant bg-surface-container-low/60"
                    data-simulasi-hasil aria-live="polite">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex flex-col gap-1">
                            <span class="font-label text-label-md text-on-surface-variant">Akumulasi Skor IKI</span>
                            <div class="flex items-baseline gap-2">
                                <span class="font-headline text-display-lg-mobile text-primary tabular-nums" data-simulasi-total>0%</span>
                                <span class="font-body text-body-sm text-on-surface-variant">/ 200% Maks.</span>
                            </div>
                        </div>
                        <span class="ds-badge ds-badge-neutral" data-simulasi-predikat>Belum dihitung</span>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <div class="h-3 rounded-full bg-surface-container-lowest border border-outline-variant overflow-hidden" aria-hidden="true">
                            <div class="h-full rounded-full bg-primary transition-all duration-150" data-simulasi-bar style="width: 0%"></div>
                        </div>
                        <div class="flex justify-between font-mono text-body-sm text-on-surface-variant tabular-nums">
                            <span>0%</span>
                            <span>{{ $skpTeks }} SKP</span>
                            <span>100%</span>
                            <span>200%</span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2.5 pt-3 border-t border-outline-variant">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-body text-body-md text-on-surface-variant">Skor SKP (IKI-1, maks {{ $skpTeks }})</span>
                            <span class="font-mono text-title-md text-on-surface tabular-nums" data-simulasi-skp>0%</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-body text-body-md text-on-surface-variant">Skor Insentif (IKI-2..5, maks {{ $insentifTeks }})</span>
                            <span class="font-mono text-title-md text-on-surface tabular-nums" data-simulasi-insentif>0%</span>
                        </div>
                    </div>

                    <div data-simulasi-rincian class="flex flex-col gap-1.5 pt-3 border-t border-outline-variant"></div>

                    <p class="font-body text-body-sm text-on-surface-variant">
                        Simulasi dihitung dari bobot resmi di database dan tidak disimpan.
                    </p>
                </aside>
            </div>
        </div>

        <div class="ds-modal__footer">
            <x-button variant="secondary" data-modal-close>Tutup</x-button>
            <x-button type="submit" icon="calculator" data-loading-text="Menghitung…">Hitung Ulang</x-button>
        </div>
    </form>
</x-modal>
