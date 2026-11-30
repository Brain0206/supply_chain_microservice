<?php

declare(strict_types=1);

namespace App\Livewire\Warehouse;

use App\Livewire\Page;

class Purchasing extends Page
{
    public const SERVICE = 'warehouse';

    use ScopesWarehouse;

    public const ROLES = ['WAREHOUSE_MANAGER'];

    public const RECEIVABLE = ['DELIVERED', 'PARTIALLY_RECEIVED'];

    public string $supplierId = '';

    public string $productId = '';

    public int|string $quantity = 1;

    public array $items = [];

    public ?string $receivingId = null;

    /** @var array<string, int|string> product id => quantity received now */
    public array $received = [];

    public function add(): void
    {
        $this->validate(['productId' => 'required', 'quantity' => 'required|integer|min:1']);
        $this->items[$this->productId] = ($this->items[$this->productId] ?? 0) + (int) $this->quantity;
        $this->reset('productId', 'quantity');
    }

    public function remove(string $productId): void
    {
        unset($this->items[$productId]);
    }

    public function createRequest(): void
    {
        $this->allow('WAREHOUSE_MANAGER');
        $this->validate(['supplierId' => 'required', 'items' => 'required|array|min:1'], ['items.required' => 'Tambahkan item terlebih dahulu.']);

        if ($this->attempt(fn () => $this->api()->post('purchase-requests', [
            'supplier_id' => $this->supplierId,
            'warehouse_id' => $this->warehouse(),
            'items' => collect($this->items)->map(fn ($qty, $id) => ['product_id' => (string) $id, 'quantity' => (int) $qty])->values()->all(),
        ]), 'Purchase request dibuat.')) {
            $this->closeForm();
        }
    }

    /** Opens the goods receipt form with the outstanding quantities filled in. */
    public function startReceipt(string $id): void
    {
        $request = collect($this->requests())->firstWhere('id', $id);
        if ($request === null) {
            return;
        }
        $this->resetValidation();
        $this->receivingId = $id;
        $this->received = collect($request['items'])
            ->mapWithKeys(fn ($item) => [$item['product_id'] => $item['quantity'] - $item['received_quantity']])->all();
    }

    public function closeReceipt(): void
    {
        $this->reset('receivingId', 'received');
        $this->resetValidation();
    }

    public function receive(): void
    {
        $this->allow('WAREHOUSE_MANAGER');
        $request = collect($this->requests())->firstWhere('id', $this->receivingId);
        abort_if($request === null, 404);
        $this->validate(['received.*' => 'required|integer|min:0']);

        $items = collect($this->received)->filter(fn ($qty) => (int) $qty > 0)
            ->map(fn ($qty, $id) => ['product_id' => (string) $id, 'quantity' => (int) $qty, 'warehouse_id' => $this->warehouse()])
            ->values()->all();

        if ($this->attempt(fn () => $this->api()->post('goods-receipts', [
            'po_id' => $request['po_id'] ?? $request['id'],
            'items' => $items,
        ]), 'Penerimaan barang dicatat.')) {
            $this->closeReceipt();
        }
    }

    /** Purchase requests with at least one line for the manager's warehouse, limited to those lines. */
    private function requests(): array
    {
        return collect($this->fetch(fn () => $this->api()->get('purchase-requests')))
            ->map(fn ($request) => ['items' => array_values(array_filter(
                $request['items'], fn ($item) => $item['warehouse_id'] === $this->warehouse(),
            ))] + $request)
            ->filter(fn ($request) => $request['items'] !== [])
            ->values()->all();
    }

    protected function formFields(): array
    {
        return ['supplierId', 'productId', 'quantity', 'items'];
    }

    public function render()
    {
        return view('livewire.warehouse.purchasing', [
            'requests' => $this->requests(),
            'products' => collect($this->fetch(fn () => $this->api()->get('stocks', ['warehouse_id' => $this->warehouse()])))->pluck('product_id'),
        ]);
    }
}
