<div>
    <h1>Katalog Supplier</h1>
    @include('partials.messages')

    @if ($canManage)
        <form class="card row" wire:submit="save">
            @if ($isOwner && ! $editingId)
                <label>Supplier
                    <select wire:model="form.supplier_id">
                        <option value="">- pilih -</option>
                        @foreach ($suppliers as $supplier) <option value="{{ $supplier['id'] }}">{{ $supplier['name'] }}</option> @endforeach
                    </select>
                </label>
            @endif
            <label>ID komoditas <input wire:model="form.commodity_id"></label>
            <label>Harga <input type="number" step="0.01" min="0" wire:model="form.price"></label>
            <label>Lead time (hari) <input type="number" min="0" wire:model="form.lead_time_days"></label>
            <button type="submit">{{ $editingId ? 'Simpan perubahan' : 'Tambah ke katalog' }}</button>
            @if ($editingId) <button type="button" class="secondary" wire:click="cancelEdit">Batal</button> @endif
        </form>
    @endif

    <div class="card">
        <div class="row"><label>Cari ID komoditas <input wire:model.live.debounce.400ms="commodityFilter"></label></div>
        @if ($needsFilter)
            <p class="muted">Masukkan ID komoditas untuk melihat penawaran.</p>
        @else
            <table>
                <thead><tr><th>Supplier</th><th>Komoditas</th><th>Harga</th><th>Lead time</th><th></th></tr></thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr wire:key="product-{{ $product['id'] }}">
                            <td>{{ $product['supplier_name'] }}</td><td title="{{ $product['commodity_id'] }}">{{ short_id($product['commodity_id']) }}</td>
                            <td>{{ rp($product['price']) }}</td><td>{{ $product['lead_time_days'] }} hari</td>
                            <td class="actions">
                                @if ($canManage)
                                    <button class="small secondary" wire:click="edit('{{ $product['id'] }}')">Ubah</button>
                                    <button class="small danger" wire:click="delete('{{ $product['id'] }}')" wire:confirm="Hapus dari katalog?">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">Tidak ada produk.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    </div>
</div>
