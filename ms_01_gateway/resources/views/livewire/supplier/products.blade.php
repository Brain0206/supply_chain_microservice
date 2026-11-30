<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-xl font-bold sm:text-2xl">Katalog Supplier</h1>
        @if ($canManage) <button type="button" class="btn btn-primary" wire:click="openForm">Tambah ke katalog</button> @endif
    </div>
    @include('partials.messages')

    <x-card>
        <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4"><x-field label="Cari ID komoditas"> <input class="input w-full" wire:model.live.debounce.400ms="commodityFilter"></x-field></div>
        @if ($needsFilter)
            <p class="text-base-content/60">Masukkan ID komoditas untuk melihat penawaran.</p>
        @else
            <x-table>
                <thead><tr><th>Supplier</th><th>Komoditas</th><th>Harga</th><th>Lead time</th><th></th></tr></thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr wire:key="product-{{ $product['id'] }}">
                            <td data-label="Supplier">{{ $product['supplier_name'] }}</td><td data-label="Komoditas" title="{{ $product['commodity_id'] }}">{{ short_id($product['commodity_id']) }}</td>
                            <td data-label="Harga">{{ rp($product['price']) }}</td><td data-label="Lead time">{{ $product['lead_time_days'] }} hari</td>
                            <td>
                                <div class="flex gap-1">
                                @if ($canManage)
                                    <button class="btn btn-sm" wire:click="edit('{{ $product['id'] }}')">Ubah</button>
                                    <button class="btn btn-sm btn-error" wire:click="delete('{{ $product['id'] }}')" data-confirm="Hapus dari katalog?">Hapus</button>
                                @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-base-content/60">Tidak ada produk.</td></tr>
                    @endforelse
                </tbody>
            </x-table>
        @endif
    </x-card>

    @if ($canManage && $showForm)
        <x-modal :title="$editingId ? 'Ubah produk katalog' : 'Tambah ke katalog'" wire:key="form-modal">
            @include('partials.messages')
            <form class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2" wire:submit="save">
                @if ($isOwner && ! $editingId)
                    <x-field label="Supplier">
                        <select class="select w-full" wire:model="form.supplier_id">
                            <option value="">- pilih -</option>
                            @foreach ($suppliers as $supplier) <option value="{{ $supplier['id'] }}">{{ $supplier['name'] }}</option> @endforeach
                        </select>
                    </x-field>
                @endif
                <x-field label="ID komoditas"> <input class="input w-full" wire:model="form.commodity_id"></x-field>
                <x-field label="Harga"> <input class="input w-full" type="number" step="0.01" min="0" wire:model="form.price"></x-field>
                <x-field label="Lead time (hari)"> <input class="input w-full" type="number" min="0" wire:model="form.lead_time_days"></x-field>
                <div class="modal-action col-span-full">
                    <button type="button" class="btn" wire:click="closeForm">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
