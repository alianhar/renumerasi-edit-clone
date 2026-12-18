@props([
    // success | warning | error | primary | neutral
    'tone' => 'neutral',
    'icon' => null,
])

{{-- Status selalu teks (+ ikon opsional), tidak hanya warna (DESIGN.md §2). --}}
<span {{ $attributes->class(['ds-badge', 'ds-badge-'.$tone]) }}>
    @if ($icon)
        <x-dynamic-component :component="'lucide-'.$icon" class="w-4 h-4" aria-hidden="true" />
    @endif
    {{ $slot }}
</span>
