<div>
    <h1>Barang</h1>
    @include('partials.messages')

    @if ($canManage)
        <form class="card" wire:submit="save">
            <h2>{{ $editingId ? 'Ubah barang' : 'Tambah barang' }}</h2>
            <div class="row">
                <label>SKU <input wire:model="form.sku"></label>
                <label>Nama <input wire:model="form.name"></label>
                <label>Kategori
                    <select wire:model="form.category_id">
                        <option value="">- pilih -</option>
                        @foreach ($categories as $category) <option value="{{ $category['id'] }}">{{ $category['name'] }}</option> @endforeach
                    </select>
                </label>
                <label>Satuan <input wire:model="form.unit"></label>
                <label>Harga modal <input type="number" step="0.01" min="0" wire:model="form.cost_price"></label>
                <label>Harga jual <input type="number" step="0.01" min="0" wire:model="form.selling_price"></label>
                <label>URL gambar <input wire:model="form.image_url"></label>
                <button type="submit">Simpan</button>
                @if ($editingId) <button type="button" class="secondary" wire:click="cancelEdit">Batal</button> @endif
            </div>
        </form>
    @endif

    <div class="card">
        <div class="row">
            <label>Cari <input wire:model.live.debounce.400ms="search" placeholder="nama, SKU, kategori"></label>
            <label>Kategori
                <select wire:model.live="categoryFilter">
                    <option value="">Semua</option>
                    @foreach ($categories as $category) <option value="{{ $category['id'] }}">{{ $category['name'] }}</option> @endforeach
                </select>
            </label>
        </div>
        <table>
            <thead><tr><th>SKU</th><th>Nama</th><th>Kategori</th><th>Satuan</th>@if ($canManage)<th>Modal</th>@endif<th>Jual</th><th></th></tr></thead>
            <tbody>
                @forelse ($items as $item)
                    <tr wire:key="item-{{ $item['id'] }}">
                        <td>{{ $item['sku'] }}</td>
                        <td>{{ $item['name'] }}</td>
                        <td>{{ $item['category_name'] ?? '-' }}</td>
                        <td>{{ $item['unit'] }}</td>
                        @if ($canManage)<td>{{ rp($item['cost_price']) }}</td>@endif
                        <td>{{ rp($item['selling_price']) }}</td>
                        <td class="actions">
                            @if ($canManage)
                                <button class="small secondary" wire:click="edit('{{ $item['id'] }}')">Ubah</button>
                                <button class="small secondary" wire:click="showHistory('{{ $item['id'] }}')">Riwayat harga</button>
                                <button class="small danger" wire:click="deactivate('{{ $item['id'] }}')" wire:confirm="Nonaktifkan barang ini?">Nonaktifkan</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">Tidak ada barang.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($pagination && $pagination['totalPages'] > 1)
            <p class="row">
                <button class="small secondary" wire:click="$set('page', {{ max(1, $page - 1) }})" @disabled(! $pagination['hasPreviousPage'])>Sebelumnya</button>
                <span class="muted">Halaman {{ $page }} dari {{ $pagination['totalPages'] }}</span>
                <button class="small secondary" wire:click="$set('page', {{ $page + 1 }})" @disabled(! $pagination['hasNextPage'])>Berikutnya</button>
            </p>
        @endif
    </div>

    @if ($history)
        <div class="card">
            <h2>Riwayat harga: {{ $history['commodity']['name'] }}</h2>
            <table>
                <thead><tr><th>Waktu</th><th>Modal</th><th>Jual</th><th>Oleh</th></tr></thead>
                <tbody>
                    @forelse ($history['data'] as $row)
                        <tr><td>{{ $row['effective_at'] }}</td><td>{{ rp($row['cost_price']) }}</td><td>{{ rp($row['selling_price']) }}</td><td>{{ $row['changed_by_name'] }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="muted">Belum ada perubahan harga.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
