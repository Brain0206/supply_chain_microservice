<div class="space-y-4">
    <h1 class="text-xl font-bold sm:text-2xl">Purchase Order</h1>
    @include('partials.messages')

    @if ($selected)
        <x-card>
            <h2 class="card-title flex-wrap text-base">{{ $selected['po_number'] }} <span class="badge badge-soft badge-primary">{{ $selected['status'] }}</span></h2>
            <p>Purchase request {{ short_id($selected['purchase_request_id']) }} &middot; total {{ rp($selected['total']) }}</p>
            <x-table>
                <thead><tr><th>Komoditas</th><th>Jumlah</th><th>Harga satuan</th></tr></thead>
                <tbody>@foreach ($selected['items'] as $item) <tr><td data-label="Komoditas" title="{{ $item['commodity_id'] }}">{{ short_id($item['commodity_id']) }}</td><td data-label="Jumlah">{{ $item['quantity'] }}</td><td data-label="Harga satuan">{{ rp($item['unit_price']) }}</td></tr> @endforeach</tbody>
            </x-table>
        </x-card>
    @endif

    <x-card>
        <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-field label="Status">
                <select class="select w-full" wire:model.live="statusFilter">
                    <option value="">Semua</option>
                    @foreach (['CREATED', 'CONFIRMED', 'SHIPPED', 'DELIVERED', 'CANCELLED'] as $status) <option>{{ $status }}</option> @endforeach
                </select>
            </x-field>
        </div>
        <x-table>
            <thead><tr><th>Nomor</th><th>Dibuat</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr wire:key="order-{{ $order['id'] }}">
                        <td data-label="Nomor">{{ $order['po_number'] }}</td><td data-label="Dibuat">{{ $order['created_at'] }}</td><td data-label="Total">{{ rp($order['total']) }}</td>
                        <td data-label="Status"><span class="badge badge-soft badge-primary">{{ $order['status'] }}</span></td>
                        <td>
                            <div class="flex gap-1">
                            <button class="btn btn-sm" wire:click="select('{{ $order['id'] }}')">Detail</button>
                            @foreach (\App\Livewire\Supplier\Orders::ACTIONS[$order['status']] ?? [] as $action => [$method, $roles])
                                @if (in_array($role, $roles))
                                    <button @class(['btn btn-sm', 'btn-error' => $action === 'cancel', 'btn-primary' => ! ($action === 'cancel')]) wire:click="act('{{ $order['id'] }}', '{{ $action }}')">{{ \App\Livewire\Supplier\Orders::LABELS[$action] }}</button>
                                @endif
                            @endforeach
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-base-content/60">Belum ada purchase order.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </x-card>
</div>
