@props([
    'title',
    'description' => null,
    // [['label' => 'Data Master'], ['label' => 'Satuan']] — item terakhir = halaman ini.
    'breadcrumbs' => [],
])

<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex flex-col gap-1 min-w-0">
        @if ($breadcrumbs)
            <nav aria-label="Lokasi halaman">
                <ol class="flex flex-wrap items-center gap-2 font-body text-body-sm text-on-surface-variant">
                    <li><a href="{{ route('dashboard') }}" class="underline-offset-4 hover:underline">Dashboard</a></li>
                    @foreach ($breadcrumbs as $crumb)
                        <li aria-hidden="true">/</li>
                        <li @if ($loop->last) aria-current="page" class="text-on-surface font-medium" @endif>
                            @if (! $loop->last && isset($crumb['url']))
                                <a href="{{ $crumb['url'] }}" class="underline-offset-4 hover:underline">{{ $crumb['label'] }}</a>
                            @else
                                {{ $crumb['label'] }}
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif
        <h1 class="font-headline text-headline-lg text-on-surface text-balance">{{ $title }}</h1>
        @if ($description)
            <p class="font-body text-body-md text-on-surface-variant text-pretty">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
