<div>
    <h1>Supplier</h1>
    @include('partials.messages')
    <form class="card row" wire:submit="save">
        <label>Kode <input wire:model="form.code"></label>
        <label>Nama <input wire:model="form.name"></label>
        <label>Kontak <input wire:model="form.contact"></label>
        <label>Alamat <input wire:model="form.address"></label>
        <label><input type="checkbox" wire:model="form.is_active"> Aktif</label>
        <button type="submit">{{ $editingId ? 'Simpan perubahan' : 'Tambah supplier' }}</button>
        @if ($editingId) <button type="button" class="secondary" wire:click="cancelEdit">Batal</button> @endif
    </form>
    <div class="card">
        <table>
            <thead><tr><th>Kode</th><th>Nama</th><th>Kontak</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($suppliers as $supplier)
                    <tr wire:key="supplier-{{ $supplier['id'] }}">
                        <td>{{ $supplier['code'] }}</td><td>{{ $supplier['name'] }}</td><td>{{ $supplier['contact'] }}</td>
                        <td>{{ $supplier['is_active'] ? 'Aktif' : 'Nonaktif' }}</td>
                        <td class="actions">
                            <button class="small secondary" wire:click="edit('{{ $supplier['id'] }}')">Ubah</button>
                            <button class="small danger" wire:click="delete('{{ $supplier['id'] }}')" wire:confirm="Hapus supplier ini?">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">Belum ada supplier.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
