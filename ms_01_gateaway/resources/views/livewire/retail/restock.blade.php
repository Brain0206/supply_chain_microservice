<div>
    <h1>Permintaan Restock</h1>
    @include('partials.messages')
    <div class="card row">@include('partials.retail-select')</div>

    @if ($canRequest)
        <div class="card">
            <h2>Buat permintaan</h2>
            <form class="row" wire:submit="add">
                <label>Barang
                    <select wire:model="commodityId">
                        <option value="">- pilih -</option>
                        @foreach ($commodities as $commodity) <option value="{{ $commodity['id'] }}">{{ $commodity['name'] }}</option> @endforeach
                    </select>
                </label>
                <label>Jumlah <input type="number" min="1" wire:model="quantity"></label>
                <button type="submit" class="secondary">Tambah item</button>
            </form>
            @foreach ($items as $id => $qty)
                <p wire:key="draft-{{ $id }}">{{ $commodities[$id]['name'] ?? $id }} &times; {{ $qty }} <button class="small secondary" wire:click="remove('{{ $id }}')">Hapus</button></p>
            @endforeach
            <div class="row">
                <label>Catatan <input wire:model="note"></label>
                <button wire:click="submit">Kirim permintaan</button>
            </div>
        </div>
    @endif

    <div class="card">
        <table>
            <thead><tr><th>Tanggal</th><th>Retail</th><th>Status</th><th>Item</th><th>Total</th><th></th></tr></thead>
            <tbody>
                @forelse ($requests as $request)
                    <tr wire:key="request-{{ $request['id'] }}">
                        <td>{{ $request['created_at'] }}</td><td>{{ $request['retail_name'] }}</td><td><span class="pill">{{ $request['status'] }}</span></td>
                        <td>{{ $request['item_count'] }}</td><td>{{ $request['total_quantity'] }}</td>
                        <td class="actions">
                            @foreach (\App\Livewire\Retail\Restock::STEPS[$request['status']] ?? [] as $next => $roles)
                                @if (in_array($role, $roles))
                                    <button @class(['small', 'danger' => $next === 'CANCELLED']) wire:click="move('{{ $request['id'] }}', '{{ $next }}')">{{ $next }}</button>
                                @endif
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">Belum ada permintaan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
