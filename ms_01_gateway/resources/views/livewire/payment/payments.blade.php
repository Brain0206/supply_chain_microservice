<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-xl font-bold sm:text-2xl">Pembayaran</h1>
        @if ($canPay) <button type="button" class="btn btn-primary" wire:click="openForm">Buat pembayaran</button> @endif
    </div>
    @include('partials.messages')

    @if ($selected)
        <x-card>
            <h2 class="card-title flex-wrap text-base">Pembayaran {{ short_id($selected['id']) }} <span class="badge badge-soft badge-primary">{{ $selected['status'] }}</span></h2>
            <p>{{ $selected['method'] }} &middot; {{ rp($selected['amount']) }} &middot; penjualan {{ short_id($selected['sale_id']) }}</p>
            @if ($canPay && $selected['status'] === 'PENDING')
                @if ($selected['method'] === 'CASH')
                    <form class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4" wire:submit="payCash">
                        <x-field label="Uang diterima"> <input class="input w-full" type="number" step="0.01" min="0" wire:model="received"></x-field>
                        <button class="btn btn-primary" type="submit">Bayar tunai</button>
                        <button class="btn btn-error" type="button" wire:click="markFailed" data-confirm="Batalkan pembayaran ini?">Tandai gagal</button>
                    </form>
                @else
                    <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <button class="btn btn-primary" wire:click="showQris">Tampilkan QRIS</button>
                        <button class="btn" wire:click="simulateQris">Simulasi bayar</button>
                        <button class="btn" wire:click="expireQris">Cek kedaluwarsa</button>
                        <button class="btn btn-error" wire:click="markFailed" data-confirm="Batalkan pembayaran ini?">Tandai gagal</button>
                    </div>
                @endif
            @endif
            @if ($qrImage && $selected['status'] === 'PENDING')
                <p><img src="{{ $qrImage }}" alt="Kode QRIS simulasi" width="220" height="220"></p>
            @endif
        </x-card>
    @endif

    <x-card>
        <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-field label="Status">
                <select class="select w-full" wire:model.live="statusFilter">
                    <option value="">Semua</option>
                    @foreach (['PENDING', 'PAID', 'FAILED', 'EXPIRED'] as $status) <option>{{ $status }}</option> @endforeach
                </select>
            </x-field>
        </div>
        <x-table>
            <thead><tr><th>Dibuat</th><th>ID</th><th>Metode</th><th>Jumlah</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($payments as $payment)
                    <tr wire:key="payment-{{ $payment['id'] }}">
                        <td data-label="Dibuat">{{ $payment['created_at'] }}</td>
                        <td data-label="ID">{{ short_id($payment['id']) }}</td>
                        <td data-label="Metode">{{ $payment['method'] }}</td>
                        <td data-label="Jumlah">{{ rp($payment['amount']) }}</td>
                        <td data-label="Status"><span class="badge badge-soft badge-primary">{{ $payment['status'] }}</span></td>
                        <td><button class="btn btn-sm" wire:click="select('{{ $payment['id'] }}')">Detail</button></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-base-content/60">Belum ada pembayaran.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </x-card>

    @if ($canPay && $showForm)
        <x-modal title="Buat pembayaran" wire:key="form-modal">
            @include('partials.messages')
            <form class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2" wire:submit="create">
                <x-field label="ID penjualan (opsional)"> <input class="input w-full" wire:model="saleId" placeholder="otomatis"></x-field>
                <x-field label="Metode"> <select class="select w-full" wire:model="method"><option value="CASH">Tunai</option><option value="QRIS">QRIS</option></select></x-field>
                <x-field label="Jumlah"> <input class="input w-full" type="number" step="0.01" min="0" wire:model="amount"></x-field>
                <div class="modal-action col-span-full">
                    <button type="button" class="btn" wire:click="closeForm">Batal</button>
                    <button type="submit" class="btn btn-primary">Buat</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
