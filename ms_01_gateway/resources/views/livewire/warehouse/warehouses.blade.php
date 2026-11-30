<div>
    <h1>Gudang</h1>
    @include('partials.messages')
    <form class="card row" wire:submit="save">
        <label>Kode <input wire:model="form.code"></label>
        <label>Nama <input wire:model="form.name"></label>
        <label>Alamat <input wire:model="form.address"></label>
        @if ($editingId) <label><input type="checkbox" wire:model="form.is_active"> Aktif</label> @endif
        <button type="submit">{{ $editingId ? 'Simpan perubahan' : 'Tambah gudang' }}</button>
        @if ($editingId) <button type="button" class="secondary" wire:click="cancelEdit">Batal</button> @endif
    </form>
    <div class="card">
        <table>
            <thead><tr><th>Kode</th><th>Nama</th><th>Alamat</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($warehouses as $warehouse)
                    <tr wire:key="warehouse-{{ $warehouse['id'] }}">
                        <td>{{ $warehouse['code'] }}</td><td>{{ $warehouse['name'] }}</td><td>{{ $warehouse['address'] }}</td>
                        <td>{{ $warehouse['is_active'] ? 'Aktif' : 'Nonaktif' }}</td>
                        <td class="actions">
                            <button class="small secondary" wire:click="edit('{{ $warehouse['id'] }}')">Ubah</button>
                            <button class="small danger" wire:click="delete('{{ $warehouse['id'] }}')" wire:confirm="Hapus gudang ini?">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">Belum ada gudang.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
