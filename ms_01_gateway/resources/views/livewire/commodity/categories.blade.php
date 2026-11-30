<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-xl font-bold sm:text-2xl">Kategori</h1>
        @if ($canManage) <button type="button" class="btn btn-primary" wire:click="openForm">Tambah kategori</button> @endif
    </div>
    @include('partials.messages')

    <x-card>
        <x-table>
            <thead><tr><th>Nama</th><th></th></tr></thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr wire:key="category-{{ $category['id'] }}">
                        <td data-label="Nama">{{ $category['name'] }}</td>
                        <td>
                            <div class="flex gap-1">
                            @if ($canManage)
                                <button class="btn btn-sm" wire:click="edit('{{ $category['id'] }}', @js($category['name']))">Ubah</button>
                                <button class="btn btn-sm btn-error" wire:click="delete('{{ $category['id'] }}')" data-confirm="Hapus kategori ini?">Hapus</button>
                            @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="text-center text-base-content/60">Belum ada kategori.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </x-card>

    @if ($canManage && $showForm)
        <x-modal :title="$editingId ? 'Ubah kategori' : 'Tambah kategori'" wire:key="form-modal">
            @include('partials.messages')
            <form class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2" wire:submit="save">
                <x-field :label="$editingId ? 'Ubah nama' : 'Kategori baru'"> <input class="input w-full" wire:model="name"></x-field>
                <div class="modal-action col-span-full">
                    <button type="button" class="btn" wire:click="closeForm">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
