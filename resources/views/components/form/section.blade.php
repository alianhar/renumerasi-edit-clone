@props([
    'title',
    'description' => null,
])

{{-- Bagian bertitel pada halaman form besar (DESIGN.md §3.1). --}}
<section {{ $attributes->class(['ds-card p-5 sm:p-6 flex flex-col gap-5']) }}>
    <div class="flex flex-col gap-1 pb-4 border-b border-outline-variant">
        <h2 class="font-headline text-headline-md text-on-surface">{{ $title }}</h2>
        @if ($description)
            <p class="font-body text-body-md text-on-surface-variant text-pretty">{{ $description }}</p>
        @endif
    </div>
    {{ $slot }}
</section>
