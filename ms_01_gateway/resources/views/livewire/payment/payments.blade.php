<div>
    <h1>Pembayaran</h1>
    @include('partials.messages')

    @if ($canPay)
        <form class="card row" wire:submit="create">
            <label>ID penjualan (opsional) <input wire:model="saleId" placeholder="otomatis"></label>
            <label>Metode <select wire:model="method"><option value="CASH">Tunai</option><option value="QRIS">QRIS</option></select></label>
            <label>Jumlah <input type="number" step="0.01" min="0" wire:model="amount"></label>
            <button type="submit">Buat pembayaran</button>
        </form>
    @endif

    @if ($selected)
        <div class="card">
            <h2>Pembayaran {{ short_id($selected['id']) }} <span class="pill">{{ $selected['status'] }}</span></h2>
            <p>{{ $selected['method'] }} &middot; {{ rp($selected['amount']) }} &middot; penjualan {{ short_id($selected['sale_id']) }}</p>
            @if ($canPay && $selected['status'] === 'PENDING')
                @if ($selected['method'] === 'CASH')
                    <form class="row" wire:submit="payCash">
                        <label>Uang diterima <input type="number" step="0.01" min="0" wire:model="received"></label>
                        <button type="submit">Bayar tunai</button>
                        <button type="button" class="danger" wire:click="markFailed" wire:confirm="Batalkan pembayaran ini?">Tandai gagal</button>
                    </form>
                @else
                    <div class="row">
                        <button wire:click="showQris">Tampilkan QRIS</button>
                        <button class="secondary" wire:click="simulateQris">Simulasi bayar</button>
                        <button class="secondary" wire:click="expireQris">Cek kedaluwarsa</button>
                        <button class="danger" wire:click="markFailed" wire:confirm="Batalkan pembayaran ini?">Tandai gagal</button>
                    </div>
                @endif
            @endif
            @if ($qrImage && $selected['status'] === 'PENDING')
                <p><img src="{{ $qrImage }}" alt="Kode QRIS simulasi" width="220" height="220"></p>
            @endif
        </div>
    @endif

    <div class="card">
        <div class="row">
            <label>Status
                <select wire:model.live="statusFilter">
                    <option value="">Semua</option>
                    @foreach (['PENDING', 'PAID', 'FAILED', 'EXPIRED'] as $status) <option>{{ $status }}</option> @endforeach
                </select>
            </label>
        </div>
        <table>
            <thead><tr><th>Dibuat</th><th>ID</th><th>Metode</th><th>Jumlah</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($payments as $payment)
                    <tr wire:key="payment-{{ $payment['id'] }}">
                        <td>{{ $payment['created_at'] }}</td>
                        <td>{{ short_id($payment['id']) }}</td>
                        <td>{{ $payment['method'] }}</td>
                        <td>{{ rp($payment['amount']) }}</td>
                        <td><span class="pill">{{ $payment['status'] }}</span></td>
                        <td><button class="small secondary" wire:click="select('{{ $payment['id'] }}')">Detail</button></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">Belum ada pembayaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
