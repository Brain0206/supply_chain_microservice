<div>
    <h1>Purchase Order</h1>
    @include('partials.messages')

    @if ($selected)
        <div class="card">
            <h2>{{ $selected['po_number'] }} <span class="pill">{{ $selected['status'] }}</span></h2>
            <p>Purchase request {{ short_id($selected['purchase_request_id']) }} &middot; total {{ rp($selected['total']) }}</p>
            <table>
                <thead><tr><th>Komoditas</th><th>Jumlah</th><th>Harga satuan</th></tr></thead>
                <tbody>@foreach ($selected['items'] as $item) <tr><td title="{{ $item['commodity_id'] }}">{{ short_id($item['commodity_id']) }}</td><td>{{ $item['quantity'] }}</td><td>{{ rp($item['unit_price']) }}</td></tr> @endforeach</tbody>
            </table>
        </div>
    @endif

    <div class="card">
        <div class="row">
            <label>Status
                <select wire:model.live="statusFilter">
                    <option value="">Semua</option>
                    @foreach (['CREATED', 'CONFIRMED', 'SHIPPED', 'DELIVERED', 'CANCELLED'] as $status) <option>{{ $status }}</option> @endforeach
                </select>
            </label>
        </div>
        <table>
            <thead><tr><th>Nomor</th><th>Dibuat</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr wire:key="order-{{ $order['id'] }}">
                        <td>{{ $order['po_number'] }}</td><td>{{ $order['created_at'] }}</td><td>{{ rp($order['total']) }}</td>
                        <td><span class="pill">{{ $order['status'] }}</span></td>
                        <td class="actions">
                            <button class="small secondary" wire:click="select('{{ $order['id'] }}')">Detail</button>
                            @foreach (\App\Livewire\Supplier\Orders::ACTIONS[$order['status']] ?? [] as $action => [$method, $roles])
                                @if (in_array($role, $roles))
                                    <button @class(['small', 'danger' => $action === 'cancel']) wire:click="act('{{ $order['id'] }}', '{{ $action }}')">{{ \App\Livewire\Supplier\Orders::LABELS[$action] }}</button>
                                @endif
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">Belum ada purchase order.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
