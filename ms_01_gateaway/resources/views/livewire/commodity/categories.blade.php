<div>
    <h1>Kategori</h1>
    @include('partials.messages')

    @if ($canManage)
        <form class="card row" wire:submit="save">
            <label>{{ $editingId ? 'Ubah nama' : 'Kategori baru' }} <input wire:model="name"></label>
            <button type="submit">Simpan</button>
            @if ($editingId) <button type="button" class="secondary" wire:click="cancelEdit">Batal</button> @endif
        </form>
    @endif

    <div class="card">
        <table>
            <thead><tr><th>Nama</th><th></th></tr></thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr wire:key="category-{{ $category['id'] }}">
                        <td>{{ $category['name'] }}</td>
                        <td class="actions">
                            @if ($canManage)
                                <button class="small secondary" wire:click="edit('{{ $category['id'] }}', @js($category['name']))">Ubah</button>
                                <button class="small danger" wire:click="delete('{{ $category['id'] }}')" wire:confirm="Hapus kategori ini?">Hapus</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="muted">Belum ada kategori.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
