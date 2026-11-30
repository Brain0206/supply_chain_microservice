<div class="space-y-4">
    <h1 class="text-xl font-bold sm:text-2xl">Pergerakan Stok</h1>
    @include('partials.messages')
    <x-card>
        <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-field label="Jenis">
                <select class="select w-full" wire:model.live="type">
                    <option value="">Semua</option>
                    @foreach (['IN', 'OUT', 'RESERVE', 'RELEASE'] as $option) <option>{{ $option }}</option> @endforeach
                </select>
            </x-field>
        </div>
        <x-table>
            <thead><tr><th>Waktu</th><th>Produk</th><th>Jenis</th><th>Jumlah</th><th>Stok</th><th>Dipesan</th><th>Referensi</th></tr></thead>
            <tbody>
                @forelse ($movements as $movement)
                    <tr wire:key="movement-{{ $movement['id'] }}">
                        <td data-label="Waktu">{{ $movement['created_at'] }}</td><td data-label="Produk" title="{{ $movement['product_id'] }}">{{ short_id($movement['product_id']) }}</td>
                        <td data-label="Jenis"><span class="badge badge-soft badge-primary">{{ $movement['movement_type'] }}</span></td><td data-label="Jumlah">{{ $movement['quantity'] }}</td>
                        <td data-label="Stok">{{ $movement['quantity_before'] }} &rarr; {{ $movement['quantity_after'] }}</td>
                        <td data-label="Dipesan">{{ $movement['reserved_before'] }} &rarr; {{ $movement['reserved_after'] }}</td>
                        <td data-label="Referensi" title="{{ $movement['reference_id'] }}">{{ $movement['reference_type'] }}: {{ short_id($movement['reference_id']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-base-content/60">Belum ada pergerakan.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </x-card>
</div>
