<div>
    <h1>Pergerakan Stok</h1>
    @include('partials.messages')
    <div class="card">
        <div class="row">
            <label>Jenis
                <select wire:model.live="type">
                    <option value="">Semua</option>
                    @foreach (['IN', 'OUT', 'RESERVE', 'RELEASE'] as $option) <option>{{ $option }}</option> @endforeach
                </select>
            </label>
        </div>
        <table>
            <thead><tr><th>Waktu</th><th>Produk</th><th>Jenis</th><th>Jumlah</th><th>Stok</th><th>Dipesan</th><th>Referensi</th></tr></thead>
            <tbody>
                @forelse ($movements as $movement)
                    <tr wire:key="movement-{{ $movement['id'] }}">
                        <td>{{ $movement['created_at'] }}</td><td title="{{ $movement['product_id'] }}">{{ short_id($movement['product_id']) }}</td>
                        <td><span class="pill">{{ $movement['movement_type'] }}</span></td><td>{{ $movement['quantity'] }}</td>
                        <td>{{ $movement['quantity_before'] }} &rarr; {{ $movement['quantity_after'] }}</td>
                        <td>{{ $movement['reserved_before'] }} &rarr; {{ $movement['reserved_after'] }}</td>
                        <td title="{{ $movement['reference_id'] }}">{{ $movement['reference_type'] }}: {{ short_id($movement['reference_id']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">Belum ada pergerakan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
