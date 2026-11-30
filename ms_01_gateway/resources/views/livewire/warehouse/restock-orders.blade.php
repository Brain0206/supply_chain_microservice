<div class="space-y-4">
    <h1 class="text-xl font-bold sm:text-2xl">Permintaan Restock dari Retail</h1>
    @include('partials.messages')
    <x-card>
        <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4"><x-field label="Alasan penolakan (opsional)"> <input class="input w-full" wire:model="reason"></x-field></div>
        <x-table>
            <thead><tr><th>Tanggal</th><th>Retail</th><th>Item</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr wire:key="order-{{ $order['id'] }}">
                        <td data-label="Tanggal">{{ $order['created_at'] }}</td><td data-label="Retail">{{ short_id($order['retail_id']) }}</td>
                        <td data-label="Item">@foreach ($order['items'] as $item) <div>{{ short_id($item['product_id']) }} &times; {{ $item['quantity'] }}</div> @endforeach</td>
                        <td data-label="Status"><span class="badge badge-soft badge-primary">{{ $order['status'] }}</span> <span class="text-base-content/60">{{ $order['rejection_reason'] }}</span></td>
                        <td>
                            @if (in_array($order['status'], ['WAITING_SUPPLIER', 'RESERVED']))
                                <button class="btn btn-sm btn-error" wire:click="reject('{{ $order['id'] }}')" data-confirm="Tolak permintaan ini?">Tolak</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-base-content/60">Belum ada permintaan.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </x-card>
</div>
