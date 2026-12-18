@props([
    // primary | secondary | danger
    'variant' => 'primary',
    // nama ikon Lucide (opsional). Teks tombol SELALU tampil (DESIGN.md §2).
    'icon' => null,
    'type' => 'button',
])

@php
    $kelas = match ($variant) {
        'secondary' => 'bg-surface-container-lowest text-on-surface border border-surface-container-high hover:bg-surface-container-low',
        'danger' => 'bg-error text-on-error hover:bg-on-error-container',
        default => 'bg-primary text-on-primary hover:bg-on-primary-container',
    };
@endphp

<button type="{{ $type }}"
    {{ $attributes->class(['inline-flex items-center justify-center gap-2 min-h-12 px-5 rounded-md font-label text-label-lg transition-colors duration-state-change disabled:opacity-60 disabled:cursor-wait', $kelas]) }}>
    @if ($icon)
        <x-dynamic-component :component="'lucide-'.$icon" class="w-5 h-5 shrink-0" aria-hidden="true" />
    @endif
    <span data-button-label>{{ $slot }}</span>
</button>
