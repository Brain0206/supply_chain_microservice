<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-xl font-bold sm:text-2xl">Stok Retail</h1>
        @if ($canSet) <button type="button" class="btn btn-primary" wire:click="openForm">Atur stok</button> @endif
    </div>
    @include('partials.messages')
    <x-card><div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">@include('partials.retail-select')</div></x-card>

    <x-card>
        <x-table>
            <thead><tr><th>Retail</th><th>Barang</th><th>Jumlah</th><th>Dipesan</th><th>Tersedia</th><th>Minimum</th><th>Harga</th></tr></thead>
            <tbody>
                @forelse ($stocks as $stock)
                    <tr wire:key="stock-{{ $stock['id'] }}">
                        <td data-label="Retail">{{ $stock['retail_name'] }}</td><td data-label="Barang">{{ $stock['commodity_name'] }}</td><td data-label="Jumlah">{{ $stock['quantity'] }}</td><td data-label="Dipesan">{{ $stock['reserved'] }}</td>
                        <td data-label="Tersedia">{{ $stock['available'] }} @if ($stock['quantity'] <= $stock['min_stock']) <span class="badge badge-soft badge-primary">menipis</span> @endif</td>
                        <td data-label="Minimum">{{ $stock['min_stock'] }}</td><td data-label="Harga">{{ rp($stock['selling_price']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-base-content/60">Belum ada stok.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </x-card>

    @if ($canSet && $showForm)
        <x-modal title="Atur stok" wire:key="form-modal">
            @include('partials.messages')
            <form class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2" wire:submit="save">
                <x-field label="Barang">
                    <select class="select w-full" wire:model="commodityId">
                        <option value="">- pilih -</option>
                        @foreach ($commodities as $commodity) <option value="{{ $commodity['id'] }}">{{ $commodity['name'] }}</option> @endforeach
                    </select>
                </x-field>
                <x-field label="Jumlah"> <input class="input w-full" type="number" min="0" wire:model="quantity"></x-field>
                <x-field label="Minimum"> <input class="input w-full" type="number" min="0" wire:model="minStock" placeholder="tetap"></x-field>
                <div class="modal-action col-span-full">
                    <button type="button" class="btn" wire:click="closeForm">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
