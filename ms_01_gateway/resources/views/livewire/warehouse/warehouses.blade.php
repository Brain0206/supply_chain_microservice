<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-xl font-bold sm:text-2xl">Gudang</h1>
        <button type="button" class="btn btn-primary" wire:click="openForm">Tambah gudang</button>
    </div>
    @include('partials.messages')
    <x-card>
        <x-table>
            <thead><tr><th>Kode</th><th>Nama</th><th>Alamat</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($warehouses as $warehouse)
                    <tr wire:key="warehouse-{{ $warehouse['id'] }}">
                        <td data-label="Kode">{{ $warehouse['code'] }}</td><td data-label="Nama">{{ $warehouse['name'] }}</td><td data-label="Alamat">{{ $warehouse['address'] }}</td>
                        <td data-label="Status">{{ $warehouse['is_active'] ? 'Aktif' : 'Nonaktif' }}</td>
                        <td>
                            <div class="flex gap-1">
                            <button class="btn btn-sm" wire:click="edit('{{ $warehouse['id'] }}')">Ubah</button>
                            <button class="btn btn-sm btn-error" wire:click="delete('{{ $warehouse['id'] }}')" data-confirm="Hapus gudang ini?">Hapus</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-base-content/60">Belum ada gudang.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </x-card>

    @if ($showForm)
        <x-modal :title="$editingId ? 'Ubah gudang' : 'Tambah gudang'" wire:key="form-modal">
            @include('partials.messages')
            <form class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2" wire:submit="save">
                <x-field label="Kode"> <input class="input w-full" wire:model="form.code"></x-field>
                <x-field label="Nama"> <input class="input w-full" wire:model="form.name"></x-field>
                <x-field label="Alamat"> <input class="input w-full" wire:model="form.address"></x-field>
                @if ($editingId) <label class="label gap-2 self-end py-2"><input class="checkbox checkbox-sm" type="checkbox" wire:model="form.is_active"> Aktif</label> @endif
                <div class="modal-action col-span-full">
                    <button type="button" class="btn" wire:click="closeForm">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
