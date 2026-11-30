<?php

declare(strict_types=1);

namespace App\Livewire\Distribution;

use App\Livewire\Page;

class Shipments extends Page
{
    public const SERVICE = 'distribution';

    public const ROLES = ['WAREHOUSE_MANAGER', 'COURIER', 'RETAIL_MANAGER', 'OWNER'];

    /** Mirrors the transition rules enforced by the service. */
    public const TRANSITIONS = ['CREATED' => ['SHIPPED'], 'SHIPPED' => ['DELIVERED', 'FAILED']];

    public string $statusFilter = '';

    public ?string $selectedId = null;

    public string $courierId = '';

    public string $note = '';

    public function select(string $id): void
    {
        $this->selectedId = $id;
        $this->reset('courierId', 'note');
    }

    public function assign(): void
    {
        $this->allow('WAREHOUSE_MANAGER');
        $this->validate(['courierId' => 'required']);
        $path = $this->path('assign');

        $this->attempt(fn () => $this->api()->post($path, ['courier_id' => $this->courierId]), 'Kurir ditugaskan.');
    }

    public function move(string $status): void
    {
        $this->allow('WAREHOUSE_MANAGER', 'COURIER');
        $path = $this->path('status');

        if ($this->attempt(fn () => $this->api()->post($path, [
            'status' => $status, 'note' => $this->note, 'created_by' => $this->auth()->claim('sub'),
        ]), 'Status diperbarui.')) {
            $this->reset('note');
        }
    }

    /** Path of the selected shipment, only if it is within the user's scope. */
    private function path(string $action): string
    {
        abort_unless(collect($this->shipments())->contains('id', $this->selectedId), 404);

        return 'shipments/'.rawurlencode($this->selectedId).'/'.$action;
    }

    /** Shipments the user may see; the service itself has no scoping. */
    private function shipments(): array
    {
        $scope = match ($this->auth()->role()) {
            'COURIER' => ['courier_id' => $this->auth()->claim('sub')],
            'RETAIL_MANAGER' => ['retail_id' => $this->auth()->claim('retail_id')],
            'WAREHOUSE_MANAGER' => ['warehouse_id' => $this->auth()->claim('warehouse_id')],
            default => [],
        };
        $shipments = collect($this->fetch(fn () => $this->api()->get('shipments', $scope)['data']));
        foreach ($scope as $column => $value) {
            $shipments = $shipments->where($column, $value);
        }

        return $shipments->values()->all();
    }

    public function render()
    {
        $all = collect($this->shipments());
        $selected = $all->contains('id', $this->selectedId)
            ? $this->fetch(fn () => $this->api()->get('shipments/'.rawurlencode($this->selectedId))['data'], null)
            : null;
        $canAssign = $this->auth()->is('WAREHOUSE_MANAGER');

        return view('livewire.distribution.shipments', [
            'counts' => $all->countBy('status'),
            'total' => $all->count(),
            'shipments' => $all->when($this->statusFilter !== '', fn ($list) => $list->where('status', $this->statusFilter)),
            'selected' => $selected,
            'canAssign' => $canAssign,
            'canMove' => $this->auth()->is('WAREHOUSE_MANAGER', 'COURIER'),
            'couriers' => $canAssign && $selected
                ? collect($this->fetch(fn () => $this->api()->get('couriers')['data']))->where('is_active', 1)
                : [],
        ]);
    }
}
