<div>
    <h1>Permintaan Restock dari Retail</h1>
    @include('partials.messages')
    <div class="card">
        <div class="row"><label>Alasan penolakan (opsional) <input wire:model="reason"></label></div>
        <table>
            <thead><tr><th>Tanggal</th><th>Retail</th><th>Item</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr wire:key="order-{{ $order['id'] }}">
                        <td>{{ $order['created_at'] }}</td><td>{{ short_id($order['retail_id']) }}</td>
                        <td>@foreach ($order['items'] as $item) <div>{{ short_id($item['product_id']) }} &times; {{ $item['quantity'] }}</div> @endforeach</td>
                        <td><span class="pill">{{ $order['status'] }}</span> <span class="muted">{{ $order['rejection_reason'] }}</span></td>
                        <td>
                            @if (in_array($order['status'], ['WAITING_SUPPLIER', 'RESERVED']))
                                <button class="small danger" wire:click="reject('{{ $order['id'] }}')" wire:confirm="Tolak permintaan ini?">Tolak</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">Belum ada permintaan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
