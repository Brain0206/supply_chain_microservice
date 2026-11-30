<div>
    <h1>Pembelian &amp; Penerimaan</h1>
    @include('partials.messages')

    <div class="card">
        <h2>Purchase request baru</h2>
        <form class="row" wire:submit="add">
            <label>ID produk <input wire:model="productId" list="products"></label>
            <datalist id="products">@foreach ($products as $product) <option value="{{ $product }}"></option> @endforeach</datalist>
            <label>Jumlah <input type="number" min="1" wire:model="quantity"></label>
            <button type="submit" class="secondary">Tambah item</button>
        </form>
        @foreach ($items as $id => $qty)
            <p wire:key="draft-{{ $id }}">{{ short_id($id) }} &times; {{ $qty }} <button class="small secondary" wire:click="remove('{{ $id }}')">Hapus</button></p>
        @endforeach
        <div class="row">
            <label>ID supplier <input wire:model="supplierId" placeholder="UUID atau kode supplier"></label>
            <button wire:click="createRequest">Kirim purchase request</button>
        </div>
    </div>

    @if ($receivingId)
        <form class="card" wire:submit="receive">
            <h2>Terima barang untuk {{ short_id($receivingId) }}</h2>
            <div class="row">
                @foreach ($received as $productId => $qty)
                    <label wire:key="receive-{{ $productId }}">{{ short_id($productId) }} <input type="number" min="0" wire:model="received.{{ $productId }}"></label>
                @endforeach
                <button type="submit">Catat penerimaan</button>
                <button type="button" class="secondary" wire:click="$set('receivingId', null)">Batal</button>
            </div>
        </form>
    @endif

    <div class="card">
        <table>
            <thead><tr><th>Dibuat</th><th>ID</th><th>Supplier</th><th>Item (diterima/dipesan)</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($requests as $request)
                    <tr wire:key="request-{{ $request['id'] }}">
                        <td>{{ $request['created_at'] }}</td><td title="{{ $request['id'] }}">{{ short_id($request['id']) }}</td><td>{{ short_id($request['supplier_id']) }}</td>
                        <td>@foreach ($request['items'] as $item) <div>{{ short_id($item['product_id']) }}: {{ $item['received_quantity'] }}/{{ $item['quantity'] }}</div> @endforeach</td>
                        <td><span class="pill">{{ $request['status'] }}</span></td>
                        <td>
                            @if (in_array($request['status'], \App\Livewire\Warehouse\Purchasing::RECEIVABLE))
                                <button class="small" wire:click="startReceipt('{{ $request['id'] }}')">Terima barang</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">Belum ada purchase request.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
