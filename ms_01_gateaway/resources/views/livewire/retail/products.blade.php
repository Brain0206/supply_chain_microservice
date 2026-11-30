<div>
    <h1>Kelola Produk</h1>
    @include('partials.messages')
    <form class="card row" wire:submit="save">
        <label>SKU <input wire:model="form.sku"></label>
        <label>Nama <input wire:model="form.name"></label>
        <label>Satuan <input wire:model="form.unit"></label>
        <label>Harga jual <input type="number" step="0.01" min="0" wire:model="form.selling_price"></label>
        <label>Harga modal <input type="number" step="0.01" min="0" wire:model="form.cost_price"></label>
        <button type="submit">{{ $editingId ? 'Simpan perubahan' : 'Tambah produk' }}</button>
        @if ($editingId) <button type="button" class="secondary" wire:click="cancelEdit">Batal</button> @endif
    </form>
    <div class="card">
        <table>
            <thead><tr><th>SKU</th><th>Produk</th><th>Satuan</th><th>Harga jual</th><th>Harga modal</th><th></th></tr></thead>
            <tbody>
                @foreach ($products as $product)
                    <tr wire:key="product-{{ $product['id'] }}">
                        <td>{{ $product['sku'] }}</td><td>{{ $product['name'] }}</td><td>{{ $product['unit'] }}</td>
                        <td>{{ rp($product['selling_price']) }}</td><td>{{ rp($product['cost_price']) }}</td>
                        <td><button class="small secondary" wire:click="edit('{{ $product['id'] }}')">Ubah</button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
