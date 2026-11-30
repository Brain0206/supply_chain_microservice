<div class="space-y-4">
    <h1 class="text-xl font-bold sm:text-2xl">Penjualan</h1>
    @include('partials.messages')
    <x-card><div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">@include('partials.retail-select')</div></x-card>

    @if ($selected)
        <x-card>
            <h2 class="card-title flex-wrap text-base">Transaksi {{ short_id($selected['id']) }} <span class="badge badge-soft badge-primary">{{ $selected['status'] }}</span></h2>
            <p>Kasir {{ $selected['cashier_name'] }} &middot; {{ $selected['payment_method'] }} &middot; {{ $selected['created_at'] }}</p>
            <x-table>
                <thead><tr><th>Barang</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th></tr></thead>
                <tbody>@foreach ($selected['items'] as $item) <tr><td data-label="Barang">{{ $item['name'] }}</td><td data-label="Jumlah">{{ $item['quantity'] }}</td><td data-label="Harga">{{ rp($item['unit_price']) }}</td><td data-label="Subtotal">{{ rp($item['line_total']) }}</td></tr> @endforeach</tbody>
            </x-table>
        </x-card>
    @endif

    <x-card>
        <x-table>
            <thead><tr><th>Waktu</th><th>Retail</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($sales as $sale)
                    <tr wire:key="sale-{{ $sale['id'] }}">
                        <td data-label="Waktu">{{ $sale['created_at'] }}</td><td data-label="Retail">{{ $sale['retail_name'] }}</td><td data-label="Total">{{ rp($sale['total']) }}</td>
                        <td data-label="Status"><span class="badge badge-soft badge-primary">{{ $sale['status'] }}</span></td>
                        <td>
                            <div class="flex gap-1">
                            <button class="btn btn-sm" wire:click="select('{{ $sale['id'] }}')">Detail</button>
                            @if ($canChange && $sale['status'] === 'PENDING') <button class="btn btn-sm btn-primary" wire:click="pay('{{ $sale['id'] }}')">Bayar</button> @endif
                            @if ($canChange && $sale['status'] !== 'CANCELLED') <button class="btn btn-sm btn-error" wire:click="cancel('{{ $sale['id'] }}')" data-confirm="Batalkan transaksi ini?">Batalkan</button> @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-base-content/60">Belum ada transaksi.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </x-card>
</div>
