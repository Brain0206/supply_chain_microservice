<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-xl font-bold sm:text-2xl">Stok Gudang</h1>
        @if ($canAdjust) <button type="button" class="btn btn-primary" wire:click="openForm">Sesuaikan stok</button> @endif
    </div>
    @include('partials.messages')

    <x-card>
        <x-table>
            <thead><tr><th>Gudang</th><th>Produk</th><th>Jumlah</th><th>Dipesan</th><th>Tersedia</th><th>Minimum</th></tr></thead>
            <tbody>
                @forelse ($stocks as $stock)
                    <tr wire:key="stock-{{ $stock['warehouse_id'] }}-{{ $stock['product_id'] }}">
                        <td data-label="Gudang">{{ $stock['warehouse_name'] }}</td><td data-label="Produk" title="{{ $stock['product_id'] }}">{{ short_id($stock['product_id']) }}</td>
                        <td data-label="Jumlah">{{ $stock['quantity'] }}</td><td data-label="Dipesan">{{ $stock['reserved'] }}</td>
                        <td data-label="Tersedia">{{ $stock['available'] }} @if ($stock['available'] <= $stock['min_stock']) <span class="badge badge-soft badge-primary">menipis</span> @endif</td>
                        <td data-label="Minimum">{{ $stock['min_stock'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-base-content/60">Belum ada stok.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </x-card>

    @if ($canAdjust && $showForm)
        <x-modal title="Sesuaikan stok" wire:key="form-modal">
            @include('partials.messages')
            <form class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2" wire:submit="adjust">
                <x-field label="ID produk"> <input class="input w-full" wire:model="productId" list="products"></x-field>
                <datalist id="products">@foreach ($stocks as $stock) <option value="{{ $stock['product_id'] }}"></option> @endforeach</datalist>
                <x-field label="Perubahan (+/-)"> <input class="input w-full" type="number" wire:model="delta"></x-field>
                <x-field label="Stok minimum"> <input class="input w-full" type="number" min="0" wire:model="minStock" placeholder="tetap"></x-field>
                <x-field label="Alasan"> <input class="input w-full" wire:model="reason"></x-field>
                <div class="modal-action col-span-full">
                    <button type="button" class="btn" wire:click="closeForm">Batal</button>
                    <button type="submit" class="btn btn-primary">Sesuaikan</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
