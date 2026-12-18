@props([
    // primary | secondary | danger
    'variant' => 'primary',
    // nama ikon Lucide (opsional). Teks tombol SELALU tampil (DESIGN.md §2).
    'icon' => null,
    'type' => 'button',
    // bila diisi, dirender sebagai tautan <a> bergaya tombol (mis. menuju halaman form)
    'href' => null,
])

@php
    $kelas = match ($variant) {
        'secondary' => 'bg-surface-container-lowest text-on-surface border border-surface-container-high hover:bg-surface-container-low',
        'danger' => 'bg-error text-on-error hover:bg-on-error-container',
        default => 'bg-primary text-on-primary hover:bg-on-primary-container',
    };
    $dasar = 'inline-flex items-center justify-center gap-2 min-h-12 px-5 rounded-md font-label text-label-lg transition-colors duration-state-change disabled:opacity-60 disabled:cursor-wait';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class([$dasar, $kelas]) }}>
        @if ($icon)
            <x-dynamic-component :component="'lucide-'.$icon" class="w-5 h-5 shrink-0" aria-hidden="true" />
        @endif
        <span data-button-label>{{ $slot }}</span>
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class([$dasar, $kelas]) }}>
        @if ($icon)
            <x-dynamic-component :component="'lucide-'.$icon" class="w-5 h-5 shrink-0" aria-hidden="true" />
        @endif
        <span data-button-label>{{ $slot }}</span>
    </button>
@endif
