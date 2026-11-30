<?php

declare(strict_types=1);

namespace App\Livewire\Supplier;

use App\Livewire\Page;

class Orders extends Page
{
    public const SERVICE = 'supplier';

    public const ROLES = ['SUPPLIER_ADMIN', 'WAREHOUSE_MANAGER', 'OWNER'];

    /** Current status => action => [HTTP method, roles allowed]. */
    public const ACTIONS = [
        'CREATED' => ['confirm' => ['post', ['SUPPLIER_ADMIN']], 'cancel' => ['post', ['SUPPLIER_ADMIN', 'WAREHOUSE_MANAGER']]],
        'CONFIRMED' => ['ship' => ['patch', ['SUPPLIER_ADMIN']]],
        'SHIPPED' => ['deliver' => ['patch', ['SUPPLIER_ADMIN']]],
    ];

    public const LABELS = ['confirm' => 'Konfirmasi', 'ship' => 'Kirim', 'deliver' => 'Tandai diterima', 'cancel' => 'Batalkan'];

    public string $statusFilter = '';

    public ?string $selectedId = null;

    public function select(string $id): void
    {
        $this->selectedId = $id;
    }

    public function act(string $id, string $action): void
    {
        $path = 'purchase-orders/'.rawurlencode($id);

        $this->attempt(function () use ($path, $action) {
            $order = $this->api()->get($path);
            [$method, $roles] = self::ACTIONS[$order['status']][$action] ?? ['post', []];
            $this->allow(...$roles);
            $this->api()->{$method}($path.'/'.$action);
        }, 'Purchase order diperbarui.');
    }

    public function render()
    {
        return view('livewire.supplier.orders', [
            'orders' => $this->fetch(fn () => $this->api()->get('purchase-orders', ['status' => $this->statusFilter])),
            'selected' => $this->selectedId
                ? $this->fetch(fn () => $this->api()->get('purchase-orders/'.rawurlencode($this->selectedId)), null)
                : null,
            'role' => $this->auth()->role(),
        ]);
    }
}
