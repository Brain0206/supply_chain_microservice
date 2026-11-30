<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-xl font-bold sm:text-2xl">Kelola Produk</h1>
        <button type="button" class="btn btn-primary" wire:click="openForm">Tambah produk</button>
    </div>
    @include('partials.messages')
    <x-card>
        <x-table>
            <thead><tr><th>SKU</th><th>Produk</th><th>Satuan</th><th>Harga jual</th><th>Harga modal</th><th></th></tr></thead>
            <tbody>
                @foreach ($products as $product)
                    <tr wire:key="product-{{ $product['id'] }}">
                        <td data-label="SKU">{{ $product['sku'] }}</td><td data-label="Produk">{{ $product['name'] }}</td><td data-label="Satuan">{{ $product['unit'] }}</td>
                        <td data-label="Harga jual">{{ rp($product['selling_price']) }}</td><td data-label="Harga modal">{{ rp($product['cost_price']) }}</td>
                        <td><button class="btn btn-sm" wire:click="edit('{{ $product['id'] }}')">Ubah</button></td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    </x-card>

    @if ($showForm)
        <x-modal :title="$editingId ? 'Ubah produk' : 'Tambah produk'" wire:key="form-modal">
            @include('partials.messages')
            <form class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2" wire:submit="save">
                <x-field label="SKU"> <input class="input w-full" wire:model="form.sku"></x-field>
                <x-field label="Nama"> <input class="input w-full" wire:model="form.name"></x-field>
                <x-field label="Satuan"> <input class="input w-full" wire:model="form.unit"></x-field>
                <x-field label="Harga jual"> <input class="input w-full" type="number" step="0.01" min="0" wire:model="form.selling_price"></x-field>
                <x-field label="Harga modal"> <input class="input w-full" type="number" step="0.01" min="0" wire:model="form.cost_price"></x-field>
                <div class="modal-action col-span-full">
                    <button type="button" class="btn" wire:click="closeForm">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
