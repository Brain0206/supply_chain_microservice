<div>
    <h1>Kasir (POS)</h1>
    @include('partials.messages')

    <form class="card row" wire:submit="add">
        <label>Barang
            <select wire:model="commodityId">
                <option value="">- pilih -</option>
                @foreach ($stocks as $stock)
                    <option value="{{ $stock['commodity_id'] }}">{{ $stock['commodity_name'] }} - {{ rp($stock['selling_price']) }} (tersedia {{ $stock['available'] }})</option>
                @endforeach
            </select>
        </label>
        <label>Jumlah <input type="number" min="1" wire:model="quantity"></label>
        <button type="submit">Tambah ke keranjang</button>
    </form>

    <div class="card">
        <h2>Keranjang</h2>
        <table>
            <thead><tr><th>Barang</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th><th></th></tr></thead>
            <tbody>
                @forelse ($lines as $line)
                    <tr wire:key="line-{{ $line['id'] }}">
                        <td>{{ $line['name'] }}</td><td>{{ $line['qty'] }}</td><td>{{ rp($line['price']) }}</td><td>{{ rp($line['qty'] * $line['price']) }}</td>
                        <td><button class="small secondary" wire:click="remove('{{ $line['id'] }}')">Hapus</button></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">Keranjang kosong.</td></tr>
                @endforelse
            </tbody>
        </table>
        <p><strong>Total {{ rp($total) }}</strong></p>
        <div class="row">
            <label>Metode bayar <select wire:model="paymentMethod"><option value="CASH">Tunai</option><option value="QRIS">QRIS (simulasi)</option></select></label>
            <label><input type="checkbox" wire:model="pending"> Simpan sebagai pending</label>
            <button wire:click="checkout" wire:loading.attr="disabled">Proses transaksi</button>
        </div>
    </div>
</div>
