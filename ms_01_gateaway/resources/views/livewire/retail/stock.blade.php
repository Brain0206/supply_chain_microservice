<div>
    <h1>Stok Retail</h1>
    @include('partials.messages')
    <div class="card row">@include('partials.retail-select')</div>

    @if ($canSet)
        <form class="card row" wire:submit="save">
            <label>Barang
                <select wire:model="commodityId">
                    <option value="">- pilih -</option>
                    @foreach ($commodities as $commodity) <option value="{{ $commodity['id'] }}">{{ $commodity['name'] }}</option> @endforeach
                </select>
            </label>
            <label>Jumlah <input type="number" min="0" wire:model="quantity"></label>
            <label>Minimum <input type="number" min="0" wire:model="minStock" placeholder="tetap"></label>
            <button type="submit">Atur stok</button>
        </form>
    @endif

    <div class="card">
        <table>
            <thead><tr><th>Retail</th><th>Barang</th><th>Jumlah</th><th>Dipesan</th><th>Tersedia</th><th>Minimum</th><th>Harga</th></tr></thead>
            <tbody>
                @forelse ($stocks as $stock)
                    <tr wire:key="stock-{{ $stock['id'] }}">
                        <td>{{ $stock['retail_name'] }}</td><td>{{ $stock['commodity_name'] }}</td><td>{{ $stock['quantity'] }}</td><td>{{ $stock['reserved'] }}</td>
                        <td>{{ $stock['available'] }} @if ($stock['quantity'] <= $stock['min_stock']) <span class="pill">menipis</span> @endif</td>
                        <td>{{ $stock['min_stock'] }}</td><td>{{ rp($stock['selling_price']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">Belum ada stok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
