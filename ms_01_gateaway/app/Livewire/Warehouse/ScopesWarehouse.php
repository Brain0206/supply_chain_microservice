<?php

declare(strict_types=1);

namespace App\Livewire\Warehouse;

/**
 * The warehouse manager token is shared, so the manager's own warehouse
 * (from the gateway claim) is enforced here. The owner sees every warehouse.
 */
trait ScopesWarehouse
{
    protected function warehouse(): ?string
    {
        return $this->auth()->is('WAREHOUSE_MANAGER') ? (string) $this->auth()->claim('warehouse_id') : null;
    }
}
