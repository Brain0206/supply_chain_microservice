<div>
    <h1>Kurir</h1>
    @include('partials.messages')
    <div class="card">
        <table>
            <thead><tr><th>Nama</th><th>Telepon</th><th>Status</th><th>Pengiriman</th></tr></thead>
            <tbody>
                @forelse ($couriers as $courier)
                    <tr><td>{{ $courier['name'] }}</td><td>{{ $courier['phone'] }}</td><td>{{ $courier['is_active'] ? 'Aktif' : 'Nonaktif' }}</td><td>{{ $courier['total_shipments'] }}</td></tr>
                @empty
                    <tr><td colspan="4" class="muted">Belum ada kurir.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
