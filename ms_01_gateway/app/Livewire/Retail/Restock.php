<?php

declare(strict_types=1);

namespace App\Livewire\Retail;

use App\Livewire\Page;

class Restock extends Page
{
    public const SERVICE = 'retail';

    use ScopesRetail;

    public const ROLES = ['RETAIL_MANAGER', 'WAREHOUSE_MANAGER', 'OWNER'];

    /** Next status => role allowed to set it, per current status. */
    public const STEPS = [
        'REQUESTED' => ['APPROVED' => ['WAREHOUSE_MANAGER'], 'CANCELLED' => ['RETAIL_MANAGER', 'WAREHOUSE_MANAGER']],
        'APPROVED' => ['SHIPPED' => ['WAREHOUSE_MANAGER'], 'CANCELLED' => ['RETAIL_MANAGER', 'WAREHOUSE_MANAGER']],
        'SHIPPED' => ['RECEIVED' => ['RETAIL_MANAGER'], 'CANCELLED' => ['RETAIL_MANAGER', 'WAREHOUSE_MANAGER']],
    ];

    public string $commodityId = '';

    public int|string $quantity = 1;

    public array $items = [];

    public string $note = '';

    public function add(): void
    {
        $this->allow('RETAIL_MANAGER');
        $this->validate(['commodityId' => 'required', 'quantity' => 'required|integer|min:1']);
        $this->items[$this->commodityId] = ($this->items[$this->commodityId] ?? 0) + (int) $this->quantity;
        $this->reset('commodityId', 'quantity');
    }

    public function remove(string $commodityId): void
    {
        unset($this->items[$commodityId]);
    }

    public function submit(): void
    {
        $this->allow('RETAIL_MANAGER');
        if ($this->items === []) {
            $this->failure = 'Tambahkan barang terlebih dahulu.';

            return;
        }

        if ($this->attempt(fn () => $this->api()->post('restock-requests', [
            'retail_id' => $this->retail(),
            'requested_by' => $this->auth()->username(),
            'note' => $this->note !== '' ? $this->note : null,
            'items' => collect($this->items)->map(fn ($qty, $id) => ['commodity_id' => (string) $id, 'quantity' => (int) $qty])->values()->all(),
        ]), 'Permintaan restock dikirim.')) {
            $this->closeForm();
        }
    }

    public function move(string $id, string $status): void
    {
        $this->attempt(function () use ($id, $status) {
            $record = $this->owned('restock-requests', $id);
            $this->allow(...(self::STEPS[$record['status']][$status] ?? []));
            $this->api()->post('restock-requests/'.rawurlencode($id).'/status', ['status' => $status]);
        }, 'Status diperbarui.');
    }

    protected function formFields(): array
    {
        return ['commodityId', 'quantity', 'items', 'note'];
    }

    public function render()
    {
        $canRequest = $this->auth()->is('RETAIL_MANAGER');

        return view('livewire.retail.restock', [
            'retails' => $this->retails(),
            'locked' => $this->lockedRetail() !== null,
            'requests' => $this->fetch(fn () => $this->api()->get('restock-requests', ['retail_id' => $this->retail()])['data']),
            'commodities' => collect($canRequest ? $this->fetch(fn () => $this->api()->get('commodities')['data']) : [])->keyBy('id'),
            'canRequest' => $canRequest,
            'role' => $this->auth()->role(),
        ]);
    }
}
