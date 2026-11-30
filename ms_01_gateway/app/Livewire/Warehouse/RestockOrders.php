<?php

declare(strict_types=1);

namespace App\Livewire\Warehouse;

use App\Livewire\Page;

class RestockOrders extends Page
{
    public const SERVICE = 'warehouse';

    use ScopesWarehouse;

    public const ROLES = ['WAREHOUSE_MANAGER'];

    public string $reason = '';

    public function reject(string $id): void
    {
        $this->allow('WAREHOUSE_MANAGER');
        abort_unless(collect($this->orders())->contains('id', $id), 404);

        if ($this->attempt(fn () => $this->api()->post(
            'restock-orders/'.rawurlencode($id).'/reject',
            ['reason' => $this->reason !== '' ? $this->reason : null],
        ), 'Permintaan restock ditolak.')) {
            $this->reset('reason');
        }
    }

    private function orders(): array
    {
        return $this->fetch(fn () => $this->api()->get('restock-orders', ['warehouse_id' => $this->warehouse()]));
    }

    public function render()
    {
        return view('livewire.warehouse.restock-orders', ['orders' => $this->orders()]);
    }
}
