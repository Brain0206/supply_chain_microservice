<?php

declare(strict_types=1);

namespace App\Livewire\Retail;

use App\Livewire\Page;

class Sales extends Page
{
    public const SERVICE = 'retail';

    use ScopesRetail;

    public const ROLES = ['CASHIER', 'RETAIL_MANAGER', 'OWNER'];

    public ?string $selectedId = null;

    public function select(string $id): void
    {
        $this->selectedId = $id;
    }

    public function pay(string $id): void
    {
        $this->change($id, 'pay', 'Transaksi diselesaikan.');
    }

    public function cancel(string $id): void
    {
        $this->change($id, 'cancel', 'Transaksi dibatalkan.');
    }

    private function change(string $id, string $action, string $success): void
    {
        $this->allow('CASHIER');
        $this->attempt(function () use ($id, $action) {
            $this->owned('sales', $id);
            $this->api()->post('sales/'.rawurlencode($id).'/'.$action);
        }, $success);
    }

    public function render()
    {
        return view('livewire.retail.sales', [
            'retails' => $this->retails(),
            'locked' => $this->lockedRetail() !== null,
            'sales' => $this->fetch(fn () => $this->api()->get('sales', ['retail_id' => $this->retail(), 'limit' => 50])['data']),
            'selected' => $this->selectedId ? $this->fetch(fn () => $this->owned('sales', $this->selectedId), null) : null,
            'canChange' => $this->auth()->is('CASHIER'),
        ]);
    }
}
