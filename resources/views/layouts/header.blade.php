@php
    $authUser = auth()->user();
    $authName = $authUser?->name ?? 'Pengguna';
    $authUsername = $authUser?->username ?? $authUser?->email ?? '';
    $authInitials = strtoupper(
        implode('', array_map(fn ($word) => mb_substr($word, 0, 1), array_slice(preg_split('/\s+/', trim($authName)) ?: [], 0, 2))),
    );
@endphp

<header class="app-header">
    <div class="app-header__left">
        <button id="mobile-open" type="button" aria-label="Buka menu" aria-controls="app-sidebar" aria-expanded="false"
            class="app-mobile-menu">
            <x-lucide-menu class="w-5 h-5" aria-hidden="true" />
            <span>Menu</span>
        </button>

        @if ($daftarTahun->isNotEmpty())
            {{-- Pilih tahun anggaran: setiap tombol mengirim POST (perubahan state wajib POST + CSRF). --}}
            <form method="POST" action="{{ route('tahun-anggaran.pilih') }}" class="flex items-center">
                @csrf
                <div class="app-year__group" role="group" aria-label="Pilih tahun anggaran">
                    @foreach ($daftarTahun as $tahun)
                        @php $dipilih = $tahunTerpilih?->is($tahun); @endphp
                        <button type="submit" name="tahun_anggaran_id" value="{{ $tahun->id }}" class="app-year__btn"
                            @if ($dipilih) aria-pressed="true" @else aria-pressed="false" @endif>
                            {{ $tahun->tahun }}
                        </button>
                    @endforeach
                </div>
            </form>
        @endif

        <div class="app-search" data-search data-url="{{ route('pencarian.index') }}">
            <form class="app-search__box" role="search" data-search-form autocomplete="off">
                <span class="app-search__icon" aria-hidden="true">
                    <x-lucide-search class="w-5 h-5" aria-hidden="true" />
                </span>
                <label for="pencarian-global" class="sr-only">Cari menu atau IKU</label>
                <input id="pencarian-global" class="app-search__input" type="search" name="q"
                    placeholder="Cari menu, IKU…" data-search-input role="combobox"
                    aria-autocomplete="list" aria-controls="pencarian-hasil" aria-expanded="false">
                <button type="submit" class="app-search__submit">Cari</button>
            </form>
            <div id="pencarian-hasil" class="app-search__panel" data-search-results role="listbox" hidden></div>
        </div>
    </div>

    <div class="app-header__right">
        <div class="app-profile" data-profile>
            <button type="button" class="app-profile__trigger" data-profile-toggle
                aria-haspopup="menu" aria-expanded="false" aria-controls="menu-profil"
                aria-label="Menu pengguna {{ $authName }}">
                <span class="app-profile__avatar" aria-hidden="true">{{ $authInitials ?: 'U' }}</span>
                <span class="app-profile__identity">
                    <span class="app-profile__name">{{ $authName }}</span>
                    <span class="app-profile__role">{{ $authUser?->isSuperAdmin() ? 'Administrator' : 'Pegawai' }}</span>
                </span>
                <x-lucide-chevron-down class="app-profile__chevron" aria-hidden="true" />
            </button>

            <div id="menu-profil" class="app-profile__panel" role="menu" aria-label="Menu pengguna">
                <div class="app-profile__meta">
                    <span class="app-profile__avatar" aria-hidden="true">{{ $authInitials ?: 'U' }}</span>
                    <span class="min-w-0">
                        <span class="app-profile__meta-name">{{ $authName }}</span>
                        <span class="app-profile__meta-username">{{ $authUsername }}</span>
                    </span>
                </div>

                <div class="app-profile__list">
                    @can('admin')
                        <a href="{{ route('pengguna.aktivitas.index') }}" class="app-profile__item" role="menuitem">
                            <x-lucide-history class="w-5 h-5" aria-hidden="true" />
                            <span>Riwayat Aktivitas</span>
                        </a>
                        <a href="{{ route('pengaturan.index') }}" class="app-profile__item" role="menuitem">
                            <x-lucide-settings class="w-5 h-5" aria-hidden="true" />
                            <span>Pengaturan</span>
                        </a>
                    @endcan

                    <button type="button" class="app-profile__item" data-theme-toggle role="menuitemcheckbox" aria-checked="false">
                        <x-lucide-moon class="app-theme-icon app-theme-icon--moon" aria-hidden="true" />
                        <x-lucide-sun class="app-theme-icon app-theme-icon--sun" aria-hidden="true" />
                        <span data-theme-label>Mode Gelap</span>
                        <span class="app-switch" aria-hidden="true"><span class="app-switch__dot"></span></span>
                    </button>

                    <button type="button" class="app-profile__item" data-shortcut-open role="menuitem">
                        <x-lucide-keyboard class="w-5 h-5" aria-hidden="true" />
                        <span>Panel Shortcut</span>
                    </button>

                    <button type="button" class="app-profile__item" data-fullscreen-toggle role="menuitem" aria-pressed="false">
                        <x-lucide-maximize class="w-5 h-5" aria-hidden="true" />
                        <span data-fullscreen-label>Layar Penuh</span>
                    </button>

                    <form method="POST" action="{{ route('logout') }}" class="app-profile__form" role="none">
                        @csrf
                        <button type="submit" class="app-profile__item app-profile__item--danger" role="menuitem">
                            <x-lucide-log-out class="w-5 h-5" aria-hidden="true" />
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
