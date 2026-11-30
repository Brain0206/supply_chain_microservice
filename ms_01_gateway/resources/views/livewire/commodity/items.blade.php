<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-xl font-bold sm:text-2xl">Barang</h1>
        @if ($canManage) <button type="button" class="btn btn-primary" wire:click="openForm">Tambah barang</button> @endif
    </div>
    @include('partials.messages')

    <x-card>
        <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-field label="Cari"> <input class="input w-full" wire:model.live.debounce.400ms="search" placeholder="nama, SKU, kategori"></x-field>
            <x-field label="Kategori">
                <select class="select w-full" wire:model.live="categoryFilter">
                    <option value="">Semua</option>
                    @foreach ($categories as $category) <option value="{{ $category['id'] }}">{{ $category['name'] }}</option> @endforeach
                </select>
            </x-field>
        </div>
        <x-table>
            <thead><tr><th>SKU</th><th>Nama</th><th>Kategori</th><th>Satuan</th>@if ($canManage)<th>Modal</th>@endif<th>Jual</th><th></th></tr></thead>
            <tbody>
                @forelse ($items as $item)
                    <tr wire:key="item-{{ $item['id'] }}">
                        <td data-label="SKU">{{ $item['sku'] }}</td>
                        <td data-label="Nama">{{ $item['name'] }}</td>
                        <td data-label="Kategori">{{ $item['category_name'] ?? '-' }}</td>
                        <td data-label="Satuan">{{ $item['unit'] }}</td>
                        @if ($canManage)<td data-label="Modal">{{ rp($item['cost_price']) }}</td>@endif
                        <td data-label="Jual">{{ rp($item['selling_price']) }}</td>
                        <td>
                            <div class="flex gap-1">
                            @if ($canManage)
                                <button class="btn btn-sm" wire:click="edit('{{ $item['id'] }}')">Ubah</button>
                                <button class="btn btn-sm" wire:click="showHistory('{{ $item['id'] }}')">Riwayat harga</button>
                                <button class="btn btn-sm btn-error" wire:click="deactivate('{{ $item['id'] }}')" data-confirm="Nonaktifkan barang ini?">Nonaktifkan</button>
                            @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-base-content/60">Tidak ada barang.</td></tr>
                @endforelse
            </tbody>
        </x-table>
        @if ($pagination && $pagination['totalPages'] > 1)
            <p class="flex flex-wrap items-center justify-center gap-2">
                <button class="btn btn-sm" wire:click="$set('page', {{ max(1, $page - 1) }})" @disabled(! $pagination['hasPreviousPage'])>Sebelumnya</button>
                <span class="text-base-content/60">Halaman {{ $page }} dari {{ $pagination['totalPages'] }}</span>
                <button class="btn btn-sm" wire:click="$set('page', {{ $page + 1 }})" @disabled(! $pagination['hasNextPage'])>Berikutnya</button>
            </p>
        @endif
    </x-card>

    @if ($history)
        <x-card>
            <h2 class="card-title flex-wrap text-base">Riwayat harga: {{ $history['commodity']['name'] }}</h2>
            <x-table>
                <thead><tr><th>Waktu</th><th>Modal</th><th>Jual</th><th>Oleh</th></tr></thead>
                <tbody>
                    @forelse ($history['data'] as $row)
                        <tr><td data-label="Waktu">{{ $row['effective_at'] }}</td><td data-label="Modal">{{ rp($row['cost_price']) }}</td><td data-label="Jual">{{ rp($row['selling_price']) }}</td><td data-label="Oleh">{{ $row['changed_by_name'] }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-base-content/60">Belum ada perubahan harga.</td></tr>
                    @endforelse
                </tbody>
            </x-table>
        </x-card>
    @endif

    @if ($canManage && $showForm)
        <x-modal :title="$editingId ? 'Ubah barang' : 'Tambah barang'" wire:key="form-modal">
            @include('partials.messages')
            <form class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2" wire:submit="save">
                <x-field label="SKU"> <input class="input w-full" wire:model="form.sku"></x-field>
                <x-field label="Nama"> <input class="input w-full" wire:model="form.name"></x-field>
                <x-field label="Kategori">
                    <select class="select w-full" wire:model="form.category_id">
                        <option value="">- pilih -</option>
                        @foreach ($categories as $category) <option value="{{ $category['id'] }}">{{ $category['name'] }}</option> @endforeach
                    </select>
                </x-field>
                <x-field label="Satuan"> <input class="input w-full" wire:model="form.unit"></x-field>
                <x-field label="Harga modal"> <input class="input w-full" type="number" step="0.01" min="0" wire:model="form.cost_price"></x-field>
                <x-field label="Harga jual"> <input class="input w-full" type="number" step="0.01" min="0" wire:model="form.selling_price"></x-field>
                <x-field label="URL gambar"> <input class="input w-full" wire:model="form.image_url"></x-field>
                <div class="modal-action col-span-full">
                    <button type="button" class="btn" wire:click="closeForm">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
