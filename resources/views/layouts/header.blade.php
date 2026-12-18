<header
    class="sticky top-0 z-30 bg-surface-container-lowest border-b border-outline-variant px-4 sm:px-6 lg:px-8 py-3 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-3">
        <button id="mobile-open" type="button" aria-label="Buka menu" aria-controls="app-sidebar" aria-expanded="false"
            class="lg:hidden inline-flex items-center justify-center gap-2 min-h-11 px-3 rounded-md border border-outline-variant text-on-surface hover:bg-surface-container-low">
            <x-lucide-menu class="w-5 h-5" aria-hidden="true" />
            <span class="font-label text-label-lg">Menu</span>
        </button>

        @if ($daftarTahun->isNotEmpty())
            {{-- Pilih tahun anggaran: setiap tombol mengirim POST (perubahan state wajib POST + CSRF). --}}
            <form method="POST" action="{{ route('tahun-anggaran.pilih') }}" class="flex items-center gap-2">
                @csrf
                <span id="label-tahun" class="hidden sm:inline font-label text-label-md text-on-surface-variant">Tahun anggaran</span>
                <div class="flex items-center gap-1 bg-surface-container-low p-1 rounded-full border border-outline-variant"
                    role="group" aria-labelledby="label-tahun">
                    @foreach ($daftarTahun as $tahun)
                        @php $dipilih = $tahunTerpilih?->is($tahun); @endphp
                        <button type="submit" name="tahun_anggaran_id" value="{{ $tahun->id }}"
                            @if ($dipilih) aria-pressed="true" @else aria-pressed="false" @endif
                            class="min-h-10 px-3 rounded-full font-label text-label-md tabular-nums {{ $dipilih ? 'bg-primary text-on-primary' : 'text-on-surface hover:bg-surface-container' }}">
                            {{ $tahun->tahun }}
                        </button>
                    @endforeach
                </div>
            </form>
        @endif
    </div>

    <form method="POST" action="{{ route('logout') }}" class="shrink-0">
        @csrf
        <button type="submit"
            class="inline-flex items-center justify-center gap-2 min-h-11 px-4 rounded-md border border-outline-variant text-on-surface hover:bg-surface-container-low">
            <x-lucide-log-out class="w-5 h-5 shrink-0" aria-hidden="true" />
            <span class="font-label text-label-lg">Keluar</span>
        </button>
    </form>
</header>
