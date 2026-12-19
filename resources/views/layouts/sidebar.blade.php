{{-- Menu dibangun dari config/menu.php oleh App\View\Composers\LayoutComposer. --}}
<aside id="app-sidebar"
    class="app-sidebar fixed inset-y-0 left-0 z-50 w-72 shrink-0 flex flex-col justify-between -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen overflow-y-auto transition-transform duration-surface-enter ease-surface-enter"
    aria-label="Navigasi utama">
    <div class="app-sidebar__main">
        <div class="app-brand">
            <a href="{{ route('dashboard') }}" class="app-brand__link">
                <span class="app-brand__logo">
                    @if (! empty($pengaturan['logo_url']))
                        <img src="{{ $pengaturan['logo_url'] }}" alt="" width="40" height="40" loading="lazy">
                    @else
                        <x-lucide-landmark class="w-5 h-5" aria-hidden="true" />
                    @endif
                </span>
                <span class="min-w-0">
                    <span class="app-brand__name">{{ $pengaturan['nama_aplikasi'] ?? config('app.name') }}</span>
                    <span class="app-brand__org">{{ $pengaturan['nama_instansi'] ?? 'UIN Sumatera Utara Medan' }}</span>
                </span>
            </a>
            <button id="mobile-close" type="button" aria-label="Tutup menu" class="app-brand__close">
                <x-lucide-x class="w-5 h-5" aria-hidden="true" />
            </button>
        </div>

        <nav aria-label="Menu utama" class="app-nav">
            @foreach ($menu as $grup)
                <div class="app-nav__group">
                    @if ($grup['label'])
                        <p class="app-nav__label">{{ $grup['label'] }}</p>
                    @endif

                    <div class="app-nav__items">
                        @foreach ($grup['items'] as $item)
                            @if (! empty($item['children']))
                                <details class="app-subgroup group" @if ($item['aktif']) open @endif>
                                    <summary
                                        class="flex items-center gap-3 px-3 min-h-11 app-link app-link--summary {{ $item['aktif'] ? 'is-active' : '' }}">
                                        <span class="app-link__icon">
                                            <x-dynamic-component :component="'lucide-'.$item['icon']" class="w-5 h-5" aria-hidden="true" />
                                        </span>
                                        <span class="flex-1">{{ $item['label'] }}</span>
                                        <x-lucide-chevron-down class="app-link__chevron" aria-hidden="true" />
                                    </summary>
                                    <div class="app-subnav">
                                        @foreach ($item['children'] as $child)
                                            @if ($child['segera_hadir'])
                                                <span aria-disabled="true"
                                                    class="flex items-center gap-3 px-3 min-h-11 app-link app-link--child app-link--disabled">
                                                    <span class="app-link__icon">
                                                        <x-dynamic-component :component="'lucide-'.$child['icon']" class="w-4 h-4" aria-hidden="true" />
                                                    </span>
                                                    <span class="flex-1">{{ $child['label'] }}</span>
                                                    <span class="ds-badge ds-badge-neutral">Segera hadir</span>
                                                </span>
                                            @else
                                                <a href="{{ $child['url'] }}" @if ($child['aktif']) aria-current="page" @endif
                                                    class="flex items-center gap-3 px-3 min-h-11 app-link app-link--child {{ $child['aktif'] ? 'is-active' : '' }}">
                                                    <span class="app-link__icon">
                                                        <x-dynamic-component :component="'lucide-'.$child['icon']" class="w-4 h-4" aria-hidden="true" />
                                                    </span>
                                                    <span>{{ $child['label'] }}</span>
                                                </a>
                                            @endif
                                        @endforeach
                                    </div>
                                </details>
                            @elseif ($item['segera_hadir'])
                                <span aria-disabled="true"
                                    class="flex items-center gap-3 px-3 min-h-11 app-link app-link--disabled">
                                    <span class="app-link__icon">
                                        <x-dynamic-component :component="'lucide-'.$item['icon']" class="w-5 h-5" aria-hidden="true" />
                                    </span>
                                    <span class="flex-1">{{ $item['label'] }}</span>
                                    <span class="ds-badge ds-badge-neutral">Segera hadir</span>
                                </span>
                            @else
                                <a href="{{ $item['url'] }}" @if ($item['aktif']) aria-current="page" @endif
                                    class="flex items-center gap-3 px-3 min-h-11 app-link {{ $item['aktif'] ? 'is-active' : '' }}">
                                    <span class="app-link__icon">
                                        <x-dynamic-component :component="'lucide-'.$item['icon']" class="w-5 h-5" aria-hidden="true" />
                                    </span>
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>
    </div>

    @php
        $authUser = auth()->user();
        $authName = $authUser?->name ?? 'Pengguna';
        $authInitials = strtoupper(
            implode('', array_map(fn ($word) => mb_substr($word, 0, 1), array_slice(preg_split('/\s+/', trim($authName)) ?: [], 0, 2))),
        );
    @endphp
    <div class="app-sidebar__footer">
        <div class="app-user">
            <span class="app-user__avatar" aria-hidden="true">
                {{ $authInitials ?: 'U' }}
            </span>
            <span class="min-w-0">
                <span class="app-user__name">{{ $authName }}</span>
                <span class="app-user__username">{{ $authUser?->username ?? $authUser?->email }}</span>
            </span>
        </div>
    </div>
</aside>
