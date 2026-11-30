<div class="space-y-4">
    <h1 class="text-xl font-bold sm:text-2xl">Kasir (POS)</h1>
    @include('partials.messages')

    <form wire:submit="add"><x-card><div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-field label="Barang">
            <select class="select w-full" wire:model="commodityId">
                <option value="">- pilih -</option>
                @foreach ($stocks as $stock)
                    <option value="{{ $stock['commodity_id'] }}">{{ $stock['commodity_name'] }} - {{ rp($stock['selling_price']) }} (tersedia {{ $stock['available'] }})</option>
                @endforeach
            </select>
        </x-field>
        <x-field label="Jumlah"> <input class="input w-full" type="number" min="1" wire:model="quantity"></x-field>
        <button class="btn btn-primary" type="submit">Tambah ke keranjang</button>
    </div></x-card></form>

    <x-card>
        <h2 class="card-title flex-wrap text-base">Keranjang</h2>
        <x-table>
            <thead><tr><th>Barang</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th><th></th></tr></thead>
            <tbody>
                @forelse ($lines as $line)
                    <tr wire:key="line-{{ $line['id'] }}">
                        <td data-label="Barang">{{ $line['name'] }}</td><td data-label="Jumlah">{{ $line['qty'] }}</td><td data-label="Harga">{{ rp($line['price']) }}</td><td data-label="Subtotal">{{ rp($line['qty'] * $line['price']) }}</td>
                        <td><button class="btn btn-sm" data-confirm="Hapus barang dari keranjang?" wire:click="remove('{{ $line['id'] }}')">Hapus</button></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-base-content/60">Keranjang kosong.</td></tr>
                @endforelse
            </tbody>
        </x-table>
        <p><strong>Total {{ rp($total) }}</strong></p>
        <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-field label="Metode bayar"> <select class="select w-full" wire:model="paymentMethod"><option value="CASH">Tunai</option><option value="QRIS">QRIS (simulasi)</option></select></x-field>
            <label class="label gap-2 self-end py-2"><input class="checkbox checkbox-sm" type="checkbox" wire:model="pending"> Simpan sebagai pending</label>
            <button class="btn btn-primary" wire:click="checkout" wire:loading.attr="disabled">Proses transaksi</button>
        </div>
    </x-card>
</div>
