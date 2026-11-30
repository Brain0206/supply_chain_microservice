<div class="space-y-4">
    <h1 class="text-xl font-bold sm:text-2xl">Pengiriman</h1>
    @include('partials.messages')

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
        <div class="stat rounded-box border border-base-300 bg-base-100 p-3"><div class="stat-title">Total</div><div class="stat-value text-lg sm:text-xl">{{ $total }}</div></div>
        @foreach (['CREATED', 'SHIPPED', 'DELIVERED', 'FAILED'] as $status)
            <div class="stat rounded-box border border-base-300 bg-base-100 p-3"><div class="stat-title">{{ $status }}</div><div class="stat-value text-lg sm:text-xl">{{ $counts[$status] ?? 0 }}</div></div>
        @endforeach
    </div>

    @if ($selected)
        <x-card>
            <h2 class="card-title flex-wrap text-base">Pengiriman {{ short_id($selected['id']) }} <span class="badge badge-soft badge-primary">{{ $selected['status'] }}</span></h2>
            <p>Gudang {{ short_id($selected['warehouse_id']) }} &rarr; retail {{ short_id($selected['retail_id']) }} &middot; kurir {{ $selected['courier_name'] ?? 'belum ditugaskan' }}</p>

            <x-table>
                <thead><tr><th>Komoditas</th><th>Jumlah</th></tr></thead>
                <tbody>@foreach ($selected['items'] as $item) <tr><td data-label="Komoditas">{{ short_id($item['commodity_id']) }}</td><td data-label="Jumlah">{{ $item['quantity'] }}</td></tr> @endforeach</tbody>
            </x-table>

            @if ($canAssign && in_array($selected['status'], ['CREATED', 'SHIPPED']))
                <form class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4" wire:submit="assign">
                    <x-field label="Kurir">
                        <select class="select w-full" wire:model="courierId">
                            <option value="">- pilih -</option>
                            @foreach ($couriers as $courier) <option value="{{ $courier['id'] }}">{{ $courier['name'] }}</option> @endforeach
                        </select>
                    </x-field>
                    <button class="btn btn-primary" type="submit">Tugaskan</button>
                </form>
            @endif

            @if ($canMove && isset(\App\Livewire\Distribution\Shipments::TRANSITIONS[$selected['status']]))
                <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <x-field label="Catatan"> <input class="input w-full" wire:model="note"></x-field>
                    @foreach (\App\Livewire\Distribution\Shipments::TRANSITIONS[$selected['status']] as $next)
                        <button wire:click="move('{{ $next }}')" @class(['btn', 'btn-error' => $next === 'FAILED', 'btn-primary' => ! ($next === 'FAILED')])>Tandai {{ $next }}</button>
                    @endforeach
                </div>
            @endif

            <h2 class="font-semibold">Pelacakan</h2>
            <x-table>
                <thead><tr><th>Waktu</th><th>Status</th><th>Catatan</th></tr></thead>
                <tbody>@foreach ($selected['trackings'] as $row) <tr><td data-label="Waktu">{{ $row['created_at'] }}</td><td data-label="Status">{{ $row['status'] }}</td><td data-label="Catatan">{{ $row['note'] }}</td></tr> @endforeach</tbody>
            </x-table>
        </x-card>
    @endif

    <x-card>
        <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-field label="Status">
                <select class="select w-full" wire:model.live="statusFilter">
                    <option value="">Semua</option>
                    @foreach (['CREATED', 'SHIPPED', 'DELIVERED', 'FAILED'] as $status) <option>{{ $status }}</option> @endforeach
                </select>
            </x-field>
        </div>
        <x-table>
            <thead><tr><th>Dibuat</th><th>ID</th><th>Retail</th><th>Kurir</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($shipments as $shipment)
                    <tr wire:key="shipment-{{ $shipment['id'] }}">
                        <td data-label="Dibuat">{{ $shipment['created_at'] }}</td>
                        <td data-label="ID">{{ short_id($shipment['id']) }}</td>
                        <td data-label="Retail">{{ short_id($shipment['retail_id']) }}</td>
                        <td data-label="Kurir">{{ $shipment['courier_name'] ?? '-' }}</td>
                        <td data-label="Status"><span class="badge badge-soft badge-primary">{{ $shipment['status'] }}</span></td>
                        <td><button class="btn btn-sm" wire:click="select('{{ $shipment['id'] }}')">Detail</button></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-base-content/60">Tidak ada pengiriman.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </x-card>
</div>
