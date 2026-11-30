<div>
    <h1>Dashboard Retail</h1>
    @include('partials.messages')
    <div class="card row">
        @include('partials.retail-select')
        <label>Dari <input type="date" wire:model.live="from"></label>
        <label>Sampai <input type="date" wire:model.live="to"></label>
    </div>

    @if ($overview)
        @php($s = $overview['summary'])
        <div class="stats">
            <div class="card"><span class="muted">Transaksi</span><strong>{{ $s['transaction_count'] }}</strong></div>
            <div class="card"><span class="muted">Omzet</span><strong>{{ rp($s['revenue']) }}</strong></div>
            <div class="card"><span class="muted">HPP</span><strong>{{ rp($s['cogs']) }}</strong></div>
            <div class="card"><span class="muted">Laba</span><strong>{{ rp($s['profit']) }}</strong></div>
            <div class="card"><span class="muted">Barang terjual</span><strong>{{ $s['items_sold'] }}</strong></div>
        </div>
        <div class="card">
            <h2>Penjualan harian</h2>
            <table>
                <thead><tr><th>Tanggal</th><th>Transaksi</th><th>Omzet</th></tr></thead>
                <tbody>
                    @forelse ($overview['daily'] as $day) <tr><td>{{ $day['day'] }}</td><td>{{ $day['transactions'] }}</td><td>{{ rp($day['revenue']) }}</td></tr>
                    @empty <tr><td colspan="3" class="muted">Belum ada penjualan.</td></tr> @endforelse
                </tbody>
            </table>
        </div>
        <div class="card">
            <h2>Stok menipis</h2>
            <table>
                <thead><tr><th>Retail</th><th>Barang</th><th>Jumlah</th><th>Minimum</th></tr></thead>
                <tbody>
                    @forelse ($overview['low_stocks'] as $low) <tr><td>{{ $low['retail_name'] }}</td><td>{{ $low['commodity_name'] }}</td><td>{{ $low['quantity'] }}</td><td>{{ $low['min_stock'] }}</td></tr>
                    @empty <tr><td colspan="4" class="muted">Semua stok aman.</td></tr> @endforelse
                </tbody>
            </table>
        </div>
    @endif

    <div class="card">
        <h2>Analisis barang terjual</h2>
        <table>
            <thead><tr><th>Barang</th><th>Jumlah</th><th>Omzet</th><th>HPP</th><th>Laba</th></tr></thead>
            <tbody>
                @forelse ($items as $item) <tr><td>{{ $item['name'] }}</td><td>{{ $item['qty_sold'] }}</td><td>{{ rp($item['revenue']) }}</td><td>{{ rp($item['cogs']) }}</td><td>{{ rp($item['profit']) }}</td></tr>
                @empty <tr><td colspan="5" class="muted">Belum ada data.</td></tr> @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Laba-rugi per retail</h2>
        <table>
            <thead><tr><th>Retail</th><th>Transaksi</th><th>Omzet</th><th>HPP</th><th>Laba</th></tr></thead>
            <tbody>
                @forelse ($compare as $row) <tr><td>{{ $row['retail_name'] }}</td><td>{{ $row['transaction_count'] }}</td><td>{{ rp($row['revenue']) }}</td><td>{{ rp($row['cogs']) }}</td><td>{{ rp($row['profit']) }}</td></tr>
                @empty <tr><td colspan="5" class="muted">Belum ada data.</td></tr> @endforelse
            </tbody>
        </table>
    </div>
</div>
