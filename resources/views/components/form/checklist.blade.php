@props([
    // nama field larik, mis. "pic_1[]" (dikirim sebagai larik "pic_1")
    'name',
    'label',
    // [['id' => ..., 'label' => ...], ...]
    'items' => [],
    // id yang sudah dipilih
    'selected' => [],
    'helper' => null,
    // true = hanya boleh satu pilihan; pilihan lain dinonaktifkan sampai pilihan dicabut.
    'single' => false,
    // nama grup untuk membatasi pilihan yang sama antar-checklist single (mis. PIC 1/2/3).
    'group' => null,
])

@php
    $dasar = rtrim($name, '[]');
    $dipilih = collect($selected)->flip();
@endphp

{{--
    Daftar centang dengan kotak cari (public/js/core/checklist.js). Dikirim App.form sebagai larik.
    Teks pilihan dirender dengan {{ }} (aman dari XSS).
--}}
<fieldset class="flex flex-col gap-2" data-checklist
    @if ($single) data-checklist-single @endif
    @if ($group) data-checklist-group="{{ $group }}" @endif>
    <legend class="font-label text-label-lg text-on-surface">{{ $label }}</legend>
    @if ($helper)
        <p id="{{ $dasar }}-helper" class="font-body text-body-sm text-on-surface-variant">{{ $helper }}</p>
    @endif

    <input type="search" data-checklist-filter class="ds-input" placeholder="Ketik untuk mencari…" aria-label="Cari di daftar {{ $label }}"
        autocomplete="off">

    <div class="max-h-64 overflow-y-auto rounded-md border border-surface-container-high divide-y divide-outline-variant bg-surface-container-lowest">
        @forelse ($items as $item)
            <label data-checklist-item class="flex items-start gap-3 px-3 py-2.5 min-h-11 cursor-pointer hover:bg-surface-container-low">
                <input type="checkbox" name="{{ $name }}" value="{{ $item['id'] }}" class="w-5 h-5 mt-0.5 accent-primary shrink-0"
                    @checked($dipilih->has($item['id']))>
                <span class="font-body text-body-md text-on-surface">{{ $item['label'] }}</span>
            </label>
        @empty
            <p class="px-3 py-3 font-body text-body-md text-on-surface-variant">Belum ada data pilihan. Tambahkan dulu di menu Data Master.</p>
        @endforelse
        <p data-checklist-empty hidden class="px-3 py-3 font-body text-body-md text-on-surface-variant">Tidak ada yang cocok dengan pencarian.</p>
    </div>

    <p class="font-label text-label-md text-on-surface-variant" data-checklist-count aria-live="polite">Belum ada yang dipilih</p>
    <p id="{{ $dasar }}-error" class="font-body text-body-sm text-error font-medium" data-error-for="{{ $dasar }}" hidden></p>
</fieldset>
