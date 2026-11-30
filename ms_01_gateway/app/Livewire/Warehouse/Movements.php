<?php

declare(strict_types=1);

namespace App\Livewire\Warehouse;

use App\Livewire\Page;

class Movements extends Page
{
    public const SERVICE = 'warehouse';

    use ScopesWarehouse;

    public const ROLES = ['WAREHOUSE_MANAGER'];

    public string $type = '';

    public function render()
    {
        return view('livewire.warehouse.movements', [
            'movements' => $this->fetch(fn () => $this->api()->get('stock-movements', [
                'warehouse_id' => $this->warehouse(), 'movement_type' => $this->type,
            ])),
        ]);
    }
}
