<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-xl font-bold sm:text-2xl">Permintaan Restock</h1>
        @if ($canRequest) <button type="button" class="btn btn-primary" wire:click="openForm">Buat permintaan</button> @endif
    </div>
    @include('partials.messages')
    <x-card><div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">@include('partials.retail-select')</div></x-card>

    <x-card>
        <x-table>
            <thead><tr><th>Tanggal</th><th>Retail</th><th>Status</th><th>Item</th><th>Total</th><th></th></tr></thead>
            <tbody>
                @forelse ($requests as $request)
                    <tr wire:key="request-{{ $request['id'] }}">
                        <td data-label="Tanggal">{{ $request['created_at'] }}</td><td data-label="Retail">{{ $request['retail_name'] }}</td><td data-label="Status"><span class="badge badge-soft badge-primary">{{ $request['status'] }}</span></td>
                        <td data-label="Item">{{ $request['item_count'] }}</td><td data-label="Total">{{ $request['total_quantity'] }}</td>
                        <td>
                            <div class="flex gap-1">
                            @foreach (\App\Livewire\Retail\Restock::STEPS[$request['status']] ?? [] as $next => $roles)
                                @if (in_array($role, $roles))
                                    <button @class(['btn btn-sm', 'btn-error' => $next === 'CANCELLED', 'btn-primary' => ! ($next === 'CANCELLED')]) wire:click="move('{{ $request['id'] }}', '{{ $next }}')">{{ $next }}</button>
                                @endif
                            @endforeach
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-base-content/60">Belum ada permintaan.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </x-card>

    @if ($canRequest && $showForm)
        <x-modal title="Buat permintaan" wire:key="form-modal">
            @include('partials.messages')
            <form class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2" wire:submit="add">
                <x-field label="Barang">
                    <select class="select w-full" wire:model="commodityId">
                        <option value="">- pilih -</option>
                        @foreach ($commodities as $commodity) <option value="{{ $commodity['id'] }}">{{ $commodity['name'] }}</option> @endforeach
                    </select>
                </x-field>
                <x-field label="Jumlah"> <input class="input w-full" type="number" min="1" wire:model="quantity"></x-field>
                <button class="btn" type="submit">Tambah item</button>
            </form>
            @foreach ($items as $id => $qty)
                <p wire:key="draft-{{ $id }}">{{ $commodities[$id]['name'] ?? $id }} &times; {{ $qty }} <button class="btn btn-sm" type="button" data-confirm="Hapus item ini?" wire:click="remove('{{ $id }}')">Hapus</button></p>
            @endforeach
            <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2">
                <x-field label="Catatan"> <input class="input w-full" wire:model="note"></x-field>
            </div>
            <div class="modal-action">
                <button type="button" class="btn" wire:click="closeForm">Batal</button>
                <button type="button" class="btn btn-primary" wire:click="submit">Kirim permintaan</button>
            </div>
        </x-modal>
    @endif
</div>
