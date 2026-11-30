<?php

declare(strict_types=1);

namespace App\Livewire\Distribution;

use App\Livewire\Page;

class Couriers extends Page
{
    public const SERVICE = 'distribution';

    public const ROLES = ['WAREHOUSE_MANAGER', 'OWNER'];

    public function render()
    {
        return view('livewire.distribution.couriers', [
            'couriers' => $this->fetch(fn () => $this->api()->get('couriers')['data']),
        ]);
    }
}
