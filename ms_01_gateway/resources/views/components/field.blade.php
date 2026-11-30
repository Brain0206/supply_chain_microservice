@props(['label'])

{{-- The control goes inside the label, so it needs no id. --}}
<label {{ $attributes->class('flex min-w-0 flex-col gap-1') }}>
    <span class="label text-sm">{{ $label }}</span>
    {{ $slot }}
</label>
