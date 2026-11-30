<div>
    <h1>Stok Gudang</h1>
    @include('partials.messages')

    @if ($canAdjust)
        <form class="card row" wire:submit="adjust">
            <label>ID produk <input wire:model="productId" list="products"></label>
            <datalist id="products">@foreach ($stocks as $stock) <option value="{{ $stock['product_id'] }}"></option> @endforeach</datalist>
            <label>Perubahan (+/-) <input type="number" wire:model="delta"></label>
            <label>Stok minimum <input type="number" min="0" wire:model="minStock" placeholder="tetap"></label>
            <label>Alasan <input wire:model="reason"></label>
            <button type="submit">Sesuaikan</button>
        </form>
    @endif

    <div class="card">
        <table>
            <thead><tr><th>Gudang</th><th>Produk</th><th>Jumlah</th><th>Dipesan</th><th>Tersedia</th><th>Minimum</th></tr></thead>
            <tbody>
                @forelse ($stocks as $stock)
                    <tr wire:key="stock-{{ $stock['warehouse_id'] }}-{{ $stock['product_id'] }}">
                        <td>{{ $stock['warehouse_name'] }}</td><td title="{{ $stock['product_id'] }}">{{ short_id($stock['product_id']) }}</td>
                        <td>{{ $stock['quantity'] }}</td><td>{{ $stock['reserved'] }}</td>
                        <td>{{ $stock['available'] }} @if ($stock['available'] <= $stock['min_stock']) <span class="pill">menipis</span> @endif</td>
                        <td>{{ $stock['min_stock'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">Belum ada stok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
