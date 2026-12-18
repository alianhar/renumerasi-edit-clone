@props([
    'name',
    'label',
    'helper' => null,
    'required' => false,
    // id input; default sama dengan name. Pakai id berbeda bila nama sama muncul di beberapa form.
    'for' => null,
])

@php($inputId = $for ?? $name)

{{--
    Pembungkus field: label tampak, helper text, dan tempat pesan error 422
    ([data-error-for] diisi public/js/core/form.js). Slot default = elemen input
    dengan id="{{ $inputId }}", name="{{ $name }}", aria-describedby="{{ $inputId }}-helper {{ $inputId }}-error".
--}}
<div class="flex flex-col gap-1.5">
    <label for="{{ $inputId }}" class="font-label text-label-lg text-on-surface">
        {{ $label }}
        @if ($required)
            <span class="text-error" aria-hidden="true">*</span>
            <span class="sr-only">(wajib diisi)</span>
        @endif
    </label>
    {{ $slot }}
    @if ($helper)
        <p id="{{ $inputId }}-helper" class="font-body text-body-sm text-on-surface-variant">{{ $helper }}</p>
    @endif
    <p id="{{ $inputId }}-error" class="font-body text-body-sm text-error font-medium" data-error-for="{{ $name }}" hidden></p>
</div>
