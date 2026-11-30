<div class="space-y-4">
    <h1 class="text-xl font-bold sm:text-2xl">Dashboard Retail</h1>
    @include('partials.messages')
    <x-card><div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @include('partials.retail-select')
        <x-field label="Dari"> <input class="input w-full" type="date" wire:model.live="from"></x-field>
        <x-field label="Sampai"> <input class="input w-full" type="date" wire:model.live="to"></x-field>
    </div></x-card>

    @if ($overview)
        @php($s = $overview['summary'])
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
            <div class="stat rounded-box border border-base-300 bg-base-100 p-3"><div class="stat-title">Transaksi</div><div class="stat-value text-lg sm:text-xl">{{ $s['transaction_count'] }}</div></div>
            <div class="stat rounded-box border border-base-300 bg-base-100 p-3"><div class="stat-title">Omzet</div><div class="stat-value text-lg sm:text-xl">{{ rp($s['revenue']) }}</div></div>
            <div class="stat rounded-box border border-base-300 bg-base-100 p-3"><div class="stat-title">HPP</div><div class="stat-value text-lg sm:text-xl">{{ rp($s['cogs']) }}</div></div>
            <div class="stat rounded-box border border-base-300 bg-base-100 p-3"><div class="stat-title">Laba</div><div class="stat-value text-lg sm:text-xl">{{ rp($s['profit']) }}</div></div>
            <div class="stat rounded-box border border-base-300 bg-base-100 p-3"><div class="stat-title">Barang terjual</div><div class="stat-value text-lg sm:text-xl">{{ $s['items_sold'] }}</div></div>
        </div>
        <x-card>
            <h2 class="card-title flex-wrap text-base">Penjualan harian</h2>
            <x-table>
                <thead><tr><th>Tanggal</th><th>Transaksi</th><th>Omzet</th></tr></thead>
                <tbody>
                    @forelse ($overview['daily'] as $day) <tr><td data-label="Tanggal">{{ $day['day'] }}</td><td data-label="Transaksi">{{ $day['transactions'] }}</td><td data-label="Omzet">{{ rp($day['revenue']) }}</td></tr>
                    @empty <tr><td colspan="3" class="text-center text-base-content/60">Belum ada penjualan.</td></tr> @endforelse
                </tbody>
            </x-table>
        </x-card>
        <x-card>
            <h2 class="card-title flex-wrap text-base">Stok menipis</h2>
            <x-table>
                <thead><tr><th>Retail</th><th>Barang</th><th>Jumlah</th><th>Minimum</th></tr></thead>
                <tbody>
                    @forelse ($overview['low_stocks'] as $low) <tr><td data-label="Retail">{{ $low['retail_name'] }}</td><td data-label="Barang">{{ $low['commodity_name'] }}</td><td data-label="Jumlah">{{ $low['quantity'] }}</td><td data-label="Minimum">{{ $low['min_stock'] }}</td></tr>
                    @empty <tr><td colspan="4" class="text-center text-base-content/60">Semua stok aman.</td></tr> @endforelse
                </tbody>
            </x-table>
        </x-card>
    @endif

    <x-card>
        <h2 class="card-title flex-wrap text-base">Analisis barang terjual</h2>
        <x-table>
            <thead><tr><th>Barang</th><th>Jumlah</th><th>Omzet</th><th>HPP</th><th>Laba</th></tr></thead>
            <tbody>
                @forelse ($items as $item) <tr><td data-label="Barang">{{ $item['name'] }}</td><td data-label="Jumlah">{{ $item['qty_sold'] }}</td><td data-label="Omzet">{{ rp($item['revenue']) }}</td><td data-label="HPP">{{ rp($item['cogs']) }}</td><td data-label="Laba">{{ rp($item['profit']) }}</td></tr>
                @empty <tr><td colspan="5" class="text-center text-base-content/60">Belum ada data.</td></tr> @endforelse
            </tbody>
        </x-table>
    </x-card>

    <x-card>
        <h2 class="card-title flex-wrap text-base">Laba-rugi per retail</h2>
        <x-table>
            <thead><tr><th>Retail</th><th>Transaksi</th><th>Omzet</th><th>HPP</th><th>Laba</th></tr></thead>
            <tbody>
                @forelse ($compare as $row) <tr><td data-label="Retail">{{ $row['retail_name'] }}</td><td data-label="Transaksi">{{ $row['transaction_count'] }}</td><td data-label="Omzet">{{ rp($row['revenue']) }}</td><td data-label="HPP">{{ rp($row['cogs']) }}</td><td data-label="Laba">{{ rp($row['profit']) }}</td></tr>
                @empty <tr><td colspan="5" class="text-center text-base-content/60">Belum ada data.</td></tr> @endforelse
            </tbody>
        </x-table>
    </x-card>
</div>
