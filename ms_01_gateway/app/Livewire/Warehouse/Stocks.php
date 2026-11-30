<?php

declare(strict_types=1);

namespace App\Livewire\Warehouse;

use App\Livewire\Page;

class Stocks extends Page
{
    public const SERVICE = 'warehouse';

    use ScopesWarehouse;

    public const ROLES = ['WAREHOUSE_MANAGER', 'OWNER'];

    public string $productId = '';

    public string $delta = '';

    public string $minStock = '';

    public string $reason = '';

    public function adjust(): void
    {
        $this->allow('WAREHOUSE_MANAGER');
        $this->validate([
            'productId' => 'required', 'delta' => 'nullable|integer', 'minStock' => 'nullable|integer|min:0',
            'reason' => 'required_with:delta|max:128',
        ]);

        $data = ['warehouse_id' => $this->warehouse(), 'product_id' => $this->productId];
        if ($this->delta !== '') {
            $data['quantity_delta'] = (int) $this->delta;
        }
        if ($this->minStock !== '') {
            $data['min_stock'] = (int) $this->minStock;
        }
        if ($this->reason !== '') {
            $data['reason'] = $this->reason;
        }
        if ($this->attempt(fn () => $this->api()->post('stocks/adjustments', $data), 'Penyesuaian stok disimpan.')) {
            $this->closeForm();
        }
    }

    protected function formFields(): array
    {
        return ['productId', 'delta', 'minStock', 'reason'];
    }

    public function render()
    {
        return view('livewire.warehouse.stocks', [
            'stocks' => $this->fetch(fn () => $this->api()->get('stocks', ['warehouse_id' => $this->warehouse()])),
            'canAdjust' => $this->auth()->is('WAREHOUSE_MANAGER'),
        ]);
    }
}
