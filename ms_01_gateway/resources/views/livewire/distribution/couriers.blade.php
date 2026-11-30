<div class="space-y-4">
    <h1 class="text-xl font-bold sm:text-2xl">Kurir</h1>
    @include('partials.messages')
    <x-card>
        <x-table>
            <thead><tr><th>Nama</th><th>Telepon</th><th>Status</th><th>Pengiriman</th></tr></thead>
            <tbody>
                @forelse ($couriers as $courier)
                    <tr><td data-label="Nama">{{ $courier['name'] }}</td><td data-label="Telepon">{{ $courier['phone'] }}</td><td data-label="Status">{{ $courier['is_active'] ? 'Aktif' : 'Nonaktif' }}</td><td data-label="Pengiriman">{{ $courier['total_shipments'] }}</td></tr>
                @empty
                    <tr><td colspan="4" class="text-center text-base-content/60">Belum ada kurir.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </x-card>
</div>
