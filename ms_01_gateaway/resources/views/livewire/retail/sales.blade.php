<div>
    <h1>Penjualan</h1>
    @include('partials.messages')
    <div class="card row">@include('partials.retail-select')</div>

    @if ($selected)
        <div class="card">
            <h2>Transaksi {{ short_id($selected['id']) }} <span class="pill">{{ $selected['status'] }}</span></h2>
            <p>Kasir {{ $selected['cashier_name'] }} &middot; {{ $selected['payment_method'] }} &middot; {{ $selected['created_at'] }}</p>
            <table>
                <thead><tr><th>Barang</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th></tr></thead>
                <tbody>@foreach ($selected['items'] as $item) <tr><td>{{ $item['name'] }}</td><td>{{ $item['quantity'] }}</td><td>{{ rp($item['unit_price']) }}</td><td>{{ rp($item['line_total']) }}</td></tr> @endforeach</tbody>
            </table>
        </div>
    @endif

    <div class="card">
        <table>
            <thead><tr><th>Waktu</th><th>Retail</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($sales as $sale)
                    <tr wire:key="sale-{{ $sale['id'] }}">
                        <td>{{ $sale['created_at'] }}</td><td>{{ $sale['retail_name'] }}</td><td>{{ rp($sale['total']) }}</td>
                        <td><span class="pill">{{ $sale['status'] }}</span></td>
                        <td class="actions">
                            <button class="small secondary" wire:click="select('{{ $sale['id'] }}')">Detail</button>
                            @if ($canChange && $sale['status'] === 'PENDING') <button class="small" wire:click="pay('{{ $sale['id'] }}')">Bayar</button> @endif
                            @if ($canChange && $sale['status'] !== 'CANCELLED') <button class="small danger" wire:click="cancel('{{ $sale['id'] }}')" wire:confirm="Batalkan transaksi ini?">Batalkan</button> @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">Belum ada transaksi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
