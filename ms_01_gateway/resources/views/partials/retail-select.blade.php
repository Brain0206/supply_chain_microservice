<x-field label="Retail">
    <select class="select w-full" wire:model.live="retailId" @disabled($locked)>
        @unless ($locked) <option value="">{{ $allLabel ?? 'Semua retail' }}</option> @endunless
        @foreach ($retails as $retail) <option value="{{ $retail['id'] }}">{{ $retail['name'] }}</option> @endforeach
    </select>
</x-field>
