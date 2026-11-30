<?php

declare(strict_types=1);

namespace App\Livewire\Retail;

use App\Livewire\Page;

class Stock extends Page
{
    public const SERVICE = 'retail';

    use ScopesRetail;

    public const ROLES = ['CASHIER', 'RETAIL_MANAGER', 'OWNER'];

    public string $commodityId = '';

    public string $quantity = '';

    public string $minStock = '';

    public function save(): void
    {
        $this->allow('RETAIL_MANAGER');
        $this->validate(['commodityId' => 'required', 'quantity' => 'required|integer|min:0', 'minStock' => 'nullable|integer|min:0']);

        $data = ['retail_id' => $this->retail(), 'commodity_id' => $this->commodityId, 'quantity' => (int) $this->quantity];
        if ($this->minStock !== '') {
            $data['min_stock'] = (int) $this->minStock;
        }
        if ($this->attempt(fn () => $this->api()->post('stocks', $data), 'Stok disimpan.')) {
            $this->closeForm();
        }
    }

    protected function formFields(): array
    {
        return ['commodityId', 'quantity', 'minStock'];
    }

    public function render()
    {
        $canSet = $this->auth()->is('RETAIL_MANAGER');

        return view('livewire.retail.stock', [
            'retails' => $this->retails(),
            'locked' => $this->lockedRetail() !== null,
            'stocks' => $this->fetch(fn () => $this->api()->get('stocks', ['retail_id' => $this->retail()])['data']),
            'commodities' => $canSet ? $this->fetch(fn () => $this->api()->get('commodities')['data']) : [],
            'canSet' => $canSet,
        ]);
    }
}
