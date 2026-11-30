<div>
    <h1>Pengiriman</h1>
    @include('partials.messages')

    <div class="stats">
        <div class="card"><span class="muted">Total</span><strong>{{ $total }}</strong></div>
        @foreach (['CREATED', 'SHIPPED', 'DELIVERED', 'FAILED'] as $status)
            <div class="card"><span class="muted">{{ $status }}</span><strong>{{ $counts[$status] ?? 0 }}</strong></div>
        @endforeach
    </div>

    @if ($selected)
        <div class="card">
            <h2>Pengiriman {{ short_id($selected['id']) }} <span class="pill">{{ $selected['status'] }}</span></h2>
            <p>Gudang {{ short_id($selected['warehouse_id']) }} &rarr; retail {{ short_id($selected['retail_id']) }} &middot; kurir {{ $selected['courier_name'] ?? 'belum ditugaskan' }}</p>

            <table>
                <thead><tr><th>Komoditas</th><th>Jumlah</th></tr></thead>
                <tbody>@foreach ($selected['items'] as $item) <tr><td>{{ short_id($item['commodity_id']) }}</td><td>{{ $item['quantity'] }}</td></tr> @endforeach</tbody>
            </table>

            @if ($canAssign && in_array($selected['status'], ['CREATED', 'SHIPPED']))
                <form class="row" wire:submit="assign">
                    <label>Kurir
                        <select wire:model="courierId">
                            <option value="">- pilih -</option>
                            @foreach ($couriers as $courier) <option value="{{ $courier['id'] }}">{{ $courier['name'] }}</option> @endforeach
                        </select>
                    </label>
                    <button type="submit">Tugaskan</button>
                </form>
            @endif

            @if ($canMove && isset(\App\Livewire\Distribution\Shipments::TRANSITIONS[$selected['status']]))
                <div class="row">
                    <label>Catatan <input wire:model="note"></label>
                    @foreach (\App\Livewire\Distribution\Shipments::TRANSITIONS[$selected['status']] as $next)
                        <button wire:click="move('{{ $next }}')" @class(['danger' => $next === 'FAILED'])>Tandai {{ $next }}</button>
                    @endforeach
                </div>
            @endif

            <h2>Pelacakan</h2>
            <table>
                <thead><tr><th>Waktu</th><th>Status</th><th>Catatan</th></tr></thead>
                <tbody>@foreach ($selected['trackings'] as $row) <tr><td>{{ $row['created_at'] }}</td><td>{{ $row['status'] }}</td><td>{{ $row['note'] }}</td></tr> @endforeach</tbody>
            </table>
        </div>
    @endif

    <div class="card">
        <div class="row">
            <label>Status
                <select wire:model.live="statusFilter">
                    <option value="">Semua</option>
                    @foreach (['CREATED', 'SHIPPED', 'DELIVERED', 'FAILED'] as $status) <option>{{ $status }}</option> @endforeach
                </select>
            </label>
        </div>
        <table>
            <thead><tr><th>Dibuat</th><th>ID</th><th>Retail</th><th>Kurir</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($shipments as $shipment)
                    <tr wire:key="shipment-{{ $shipment['id'] }}">
                        <td>{{ $shipment['created_at'] }}</td>
                        <td>{{ short_id($shipment['id']) }}</td>
                        <td>{{ short_id($shipment['retail_id']) }}</td>
                        <td>{{ $shipment['courier_name'] ?? '-' }}</td>
                        <td><span class="pill">{{ $shipment['status'] }}</span></td>
                        <td><button class="small secondary" wire:click="select('{{ $shipment['id'] }}')">Detail</button></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">Tidak ada pengiriman.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
