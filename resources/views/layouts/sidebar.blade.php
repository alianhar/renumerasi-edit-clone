{{-- Menu dibangun dari config/menu.php oleh App\View\Composers\LayoutComposer. --}}
<aside id="app-sidebar"
    class="fixed inset-y-0 left-0 z-50 w-72 shrink-0 bg-surface-container-lowest border-r border-outline-variant flex flex-col justify-between -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen overflow-y-auto transition-transform duration-surface-enter ease-surface-enter"
    aria-label="Navigasi utama">
    <div class="flex flex-col gap-5 p-4">
        <div class="flex items-center justify-between gap-3 px-2 py-2 border-b border-outline-variant">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0 rounded-md">
                <span class="w-10 h-10 rounded-md bg-primary text-on-primary flex items-center justify-center shrink-0">
                    <x-lucide-landmark class="w-5 h-5" aria-hidden="true" />
                </span>
                <span class="min-w-0">
                    <span class="block font-headline text-title-lg text-on-surface leading-tight truncate">{{ config('app.name') }}</span>
                    <span class="block font-label text-label-sm text-on-surface-variant">UIN Sumatera Utara Medan</span>
                </span>
            </a>
            <button id="mobile-close" type="button" aria-label="Tutup menu"
                class="lg:hidden inline-flex items-center justify-center w-11 h-11 rounded-md text-on-surface-variant hover:bg-surface-container-low shrink-0">
                <x-lucide-x class="w-5 h-5" aria-hidden="true" />
            </button>
        </div>

        <nav aria-label="Menu utama" class="flex flex-col gap-5">
            @foreach ($menu as $grup)
                <div class="flex flex-col gap-1">
                    @if ($grup['label'])
                        <p class="px-3 pb-1 font-label text-label-sm text-on-surface-variant">{{ $grup['label'] }}</p>
                    @endif

                    @foreach ($grup['items'] as $item)
                        @if (! empty($item['children']))
                            <details class="group" @if ($item['aktif']) open @endif>
                                <summary
                                    class="flex items-center gap-3 px-3 min-h-11 rounded-md font-label text-label-lg cursor-pointer select-none list-none [&::-webkit-details-marker]:hidden {{ $item['aktif'] ? 'bg-primary-container/60 text-on-primary-container' : 'text-on-surface hover:bg-surface-container-low' }}">
                                    <x-dynamic-component :component="'lucide-'.$item['icon']" class="w-5 h-5 shrink-0" aria-hidden="true" />
                                    <span class="flex-1">{{ $item['label'] }}</span>
                                    <x-lucide-chevron-down class="w-4 h-4 shrink-0 transition-transform duration-150 group-open:rotate-180" aria-hidden="true" />
                                </summary>
                                <div class="mt-1 ml-4 pl-3 border-l border-outline-variant flex flex-col gap-1">
                                    @foreach ($item['children'] as $child)
                                        @if ($child['segera_hadir'])
                                            <span aria-disabled="true"
                                                class="flex items-center gap-3 px-3 min-h-11 rounded-md text-outline font-label text-label-md cursor-not-allowed">
                                                <x-dynamic-component :component="'lucide-'.$child['icon']" class="w-4 h-4 shrink-0" aria-hidden="true" />
                                                <span class="flex-1">{{ $child['label'] }}</span>
                                                <span class="ds-badge ds-badge-neutral">Segera hadir</span>
                                            </span>
                                        @else
                                            <a href="{{ $child['url'] }}" @if ($child['aktif']) aria-current="page" @endif
                                                class="flex items-center gap-3 px-3 min-h-11 rounded-md font-label text-label-md {{ $child['aktif'] ? 'bg-primary-container text-on-primary-container' : 'text-on-surface hover:bg-surface-container-low' }}">
                                                <x-dynamic-component :component="'lucide-'.$child['icon']" class="w-4 h-4 shrink-0" aria-hidden="true" />
                                                <span>{{ $child['label'] }}</span>
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            </details>
                        @elseif ($item['segera_hadir'])
                            <span aria-disabled="true"
                                class="flex items-center gap-3 px-3 min-h-11 rounded-md text-outline font-label text-label-lg cursor-not-allowed">
                                <x-dynamic-component :component="'lucide-'.$item['icon']" class="w-5 h-5 shrink-0" aria-hidden="true" />
                                <span class="flex-1">{{ $item['label'] }}</span>
                                <span class="ds-badge ds-badge-neutral">Segera hadir</span>
                            </span>
                        @else
                            <a href="{{ $item['url'] }}" @if ($item['aktif']) aria-current="page" @endif
                                class="flex items-center gap-3 px-3 min-h-11 rounded-md font-label text-label-lg {{ $item['aktif'] ? 'bg-primary-container text-on-primary-container' : 'text-on-surface hover:bg-surface-container-low' }}">
                                <x-dynamic-component :component="'lucide-'.$item['icon']" class="w-5 h-5 shrink-0" aria-hidden="true" />
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endif
                    @endforeach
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
    <div class="p-4 border-t border-outline-variant">
        <div class="flex items-center gap-3 px-2.5 py-2 rounded-md bg-surface-container-low">
            <span class="w-10 h-10 rounded-full bg-primary text-on-primary flex items-center justify-center font-headline text-label-lg shrink-0" aria-hidden="true">
                {{ $authInitials ?: 'U' }}
            </span>
            <span class="min-w-0">
                <span class="block font-title text-title-md text-on-surface truncate">{{ $authName }}</span>
                <span class="block font-mono text-mono-sm text-on-surface-variant truncate">{{ $authUser?->username ?? $authUser?->email }}</span>
            </span>
        </div>
    </div>
</aside>
