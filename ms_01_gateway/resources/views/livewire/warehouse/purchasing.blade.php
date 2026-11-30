<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-xl font-bold sm:text-2xl">Pembelian &amp; Penerimaan</h1>
        <button type="button" class="btn btn-primary" wire:click="openForm">Buat purchase request</button>
    </div>
    @include('partials.messages')

    <x-card>
        <x-table>
            <thead><tr><th>Dibuat</th><th>ID</th><th>Supplier</th><th>Item (diterima/dipesan)</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($requests as $request)
                    <tr wire:key="request-{{ $request['id'] }}">
                        <td data-label="Dibuat">{{ $request['created_at'] }}</td><td data-label="ID" title="{{ $request['id'] }}">{{ short_id($request['id']) }}</td><td data-label="Supplier">{{ short_id($request['supplier_id']) }}</td>
                        <td data-label="Item (diterima/dipesan)">@foreach ($request['items'] as $item) <div>{{ short_id($item['product_id']) }}: {{ $item['received_quantity'] }}/{{ $item['quantity'] }}</div> @endforeach</td>
                        <td data-label="Status"><span class="badge badge-soft badge-primary">{{ $request['status'] }}</span></td>
                        <td>
                            @if (in_array($request['status'], \App\Livewire\Warehouse\Purchasing::RECEIVABLE))
                                <button class="btn btn-sm btn-primary" wire:click="startReceipt('{{ $request['id'] }}')">Terima barang</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-base-content/60">Belum ada purchase request.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </x-card>

    @if ($showForm)
        <x-modal title="Purchase request baru" wire:key="form-modal">
            @include('partials.messages')
            <form class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2" wire:submit="add">
                <x-field label="ID produk"> <input class="input w-full" wire:model="productId" list="products"></x-field>
                <datalist id="products">@foreach ($products as $product) <option value="{{ $product }}"></option> @endforeach</datalist>
                <x-field label="Jumlah"> <input class="input w-full" type="number" min="1" wire:model="quantity"></x-field>
                <button class="btn" type="submit">Tambah item</button>
            </form>
            @foreach ($items as $id => $qty)
                <p wire:key="draft-{{ $id }}">{{ short_id($id) }} &times; {{ $qty }} <button class="btn btn-sm" type="button" data-confirm="Hapus item ini?" wire:click="remove('{{ $id }}')">Hapus</button></p>
            @endforeach
            <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2">
                <x-field label="ID supplier"> <input class="input w-full" wire:model="supplierId" placeholder="UUID atau kode supplier"></x-field>
            </div>
            <div class="modal-action">
                <button type="button" class="btn" wire:click="closeForm">Batal</button>
                <button type="button" class="btn btn-primary" wire:click="createRequest">Kirim purchase request</button>
            </div>
        </x-modal>
    @endif
    @if ($receivingId)
        <x-modal :title="'Terima barang untuk '.short_id($receivingId)" close="closeReceipt" wire:key="receipt-modal">
            @include('partials.messages')
            <form class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2" wire:submit="receive">
                @foreach ($received as $productId => $qty)
                    <x-field :label="short_id($productId)" wire:key="receive-{{ $productId }}"> <input class="input w-full" type="number" min="0" wire:model="received.{{ $productId }}"></x-field>
                @endforeach
                <div class="modal-action col-span-full">
                    <button type="button" class="btn" wire:click="closeReceipt">Batal</button>
                    <button type="submit" class="btn btn-primary">Catat penerimaan</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
