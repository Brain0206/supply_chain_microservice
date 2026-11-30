{{-- Rendered only while open; Livewire decides when it exists. `close` names the method that closes it. --}}
@props(['title', 'close' => 'closeForm'])

<dialog {{ $attributes->class('modal modal-bottom sm:modal-middle') }} wire:ignore.self x-data x-init="$el.showModal()" x-on:close="$wire.{{ $close }}()">
    <div class="modal-box flex flex-col gap-3 sm:max-w-2xl">
        <h2 class="text-lg font-bold">{{ $title }}</h2>
        {{ $slot }}
    </div>
</dialog>
