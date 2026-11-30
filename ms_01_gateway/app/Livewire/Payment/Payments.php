<?php

declare(strict_types=1);

namespace App\Livewire\Payment;

use App\Livewire\Page;
use Illuminate\Support\Str;

class Payments extends Page
{
    public const SERVICE = 'payment';

    public const ROLES = ['CASHIER', 'RETAIL_MANAGER', 'OWNER'];

    public string $saleId = '';

    public string $method = 'CASH';

    public string $amount = '';

    public ?string $selectedId = null;

    public string $received = '';

    public ?string $qrImage = null;

    public string $statusFilter = '';

    public function select(string $id): void
    {
        $this->selectedId = $id;
        $this->reset('received', 'qrImage');
    }

    public function create(): void
    {
        $this->allow('CASHIER');
        $this->validate(['method' => 'required|in:CASH,QRIS', 'amount' => 'required|numeric|gt:0', 'saleId' => 'nullable|max:64']);

        $created = $this->attempt(function () {
            $payment = $this->api()->post('payments', [
                'sale_id' => $this->saleId !== '' ? $this->saleId : (string) Str::uuid(),
                'retail_id' => $this->auth()->claim('retail_id'),
                'method' => $this->method,
                'amount' => (float) $this->amount,
            ])['data'];
            $this->select($payment['id']);
        }, 'Pembayaran dibuat.');

        if ($created) {
            $this->closeForm();
        }
    }

    public function payCash(): void
    {
        $this->allow('CASHIER');
        $this->validate(['received' => 'required|numeric|min:0']);
        $change = 0;

        $paid = $this->attempt(function () use (&$change) {
            $change = $this->api()->post($this->path('cash'), [
                'received_amount' => (float) $this->received,
                'cashier_id' => $this->auth()->claim('sub'),
            ])['data']['change_amount'];
        }, 'Pembayaran tunai berhasil.');

        if ($paid) {
            $this->notice .= ' Kembalian '.rp($change).'.';
        }
    }

    public function showQris(): void
    {
        $this->allow('CASHIER');
        $this->attempt(fn () => $this->qrImage = $this->api()->post($this->path('qris'))['qr_image'], 'QRIS siap dipindai.');
    }

    public function simulateQris(): void
    {
        $this->allow('CASHIER');
        $message = '';
        if ($this->attempt(function () use (&$message) {
            $message = $this->api()->post($this->path('qris/simulate'))['message'];
        }, '')) {
            $this->notice = $message;
            $this->qrImage = null;
        }
    }

    public function expireQris(): void
    {
        $this->allow('CASHIER');
        $message = '';
        if ($this->attempt(function () use (&$message) {
            $message = $this->api()->post($this->path('qris/expire'))['message'] ?? 'Status QRIS diperiksa.';
        }, '')) {
            $this->notice = $message;
        }
    }

    public function markFailed(): void
    {
        $this->allow('CASHIER');
        if ($this->attempt(fn () => $this->api()->post($this->path('fail')), 'Pembayaran ditandai gagal.')) {
            $this->qrImage = null;
        }
    }

    /** Path of the selected payment, only if it belongs to the user's retail. */
    private function path(string $action): string
    {
        abort_unless($this->selected($this->payments()) !== null, 404);

        return 'payments/'.rawurlencode($this->selectedId).'/'.$action;
    }

    private function payments(): array
    {
        $payments = collect($this->fetch(fn () => $this->api()->get('payments')['data']));

        // The payment service has no scoping of its own.
        if (! $this->auth()->is('OWNER')) {
            $payments = $payments->where('retail_id', $this->auth()->claim('retail_id'));
        }

        return $payments->values()->all();
    }

    private function selected(array $payments): ?array
    {
        return collect($payments)->firstWhere('id', $this->selectedId);
    }

    protected function formFields(): array
    {
        return ['saleId', 'method', 'amount'];
    }

    public function render()
    {
        $payments = $this->payments();

        return view('livewire.payment.payments', [
            'payments' => collect($payments)
                ->when($this->statusFilter !== '', fn ($list) => $list->where('status', $this->statusFilter)),
            'selected' => $this->selected($payments),
            'canPay' => $this->auth()->is('CASHIER'),
        ]);
    }
}
