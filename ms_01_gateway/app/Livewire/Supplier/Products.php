<?php

declare(strict_types=1);

namespace App\Livewire\Supplier;

use App\Livewire\Page;

class Products extends Page
{
    public const SERVICE = 'supplier';

    public const ROLES = ['SUPPLIER_ADMIN', 'OWNER', 'WAREHOUSE_MANAGER'];

    private const EMPTY_FORM = ['supplier_id' => '', 'commodity_id' => '', 'price' => '', 'lead_time_days' => ''];

    public ?string $editingId = null;

    public array $form = self::EMPTY_FORM;

    public string $commodityFilter = '';

    public function edit(string $id): void
    {
        $this->allow('SUPPLIER_ADMIN', 'OWNER');
        $product = $this->fetch(fn () => $this->api()->get('supplier-products/'.rawurlencode($id)), null);
        if ($product !== null) {
            $this->editingId = $id;
            $this->resetValidation();
            $this->showForm = true;
            foreach (array_keys(self::EMPTY_FORM) as $field) {
                $this->form[$field] = (string) $product[$field];
            }
        }
    }

    public function save(): void
    {
        $this->allow('SUPPLIER_ADMIN', 'OWNER');
        $this->validate([
            'form.supplier_id' => $this->auth()->is('OWNER') && ! $this->editingId ? 'required' : 'nullable',
            'form.commodity_id' => 'required|max:128',
            'form.price' => 'required|numeric|min:0',
            'form.lead_time_days' => 'required|integer|min:0',
        ]);
        $data = [
            'commodity_id' => $this->form['commodity_id'],
            'price' => (string) $this->form['price'],
            'lead_time_days' => (int) $this->form['lead_time_days'],
        ];

        $saved = $this->attempt(fn () => $this->editingId
            ? $this->api()->patch('supplier-products/'.rawurlencode($this->editingId), $data)
            : $this->api()->post('supplier-products', $data + [
                'supplier_id' => $this->auth()->is('SUPPLIER_ADMIN') ? $this->auth()->claim('supplier_id') : $this->form['supplier_id'],
            ]), 'Produk katalog disimpan.');
        if ($saved) {
            $this->closeForm();
        }
    }

    public function delete(string $id): void
    {
        $this->allow('SUPPLIER_ADMIN', 'OWNER');
        $this->attempt(fn () => $this->api()->delete('supplier-products/'.rawurlencode($id)), 'Produk dihapus dari katalog.');
    }

    protected function formFields(): array
    {
        return ['editingId', 'form'];
    }

    public function render()
    {
        // The service only lets a warehouse manager look up one commodity at a time.
        $needsFilter = $this->auth()->is('WAREHOUSE_MANAGER') && trim($this->commodityFilter) === '';

        return view('livewire.supplier.products', [
            'needsFilter' => $needsFilter,
            'products' => $needsFilter ? [] : $this->fetch(fn () => $this->api()->get('supplier-products', ['commodity_id' => trim($this->commodityFilter)])),
            'suppliers' => $this->auth()->is('OWNER') ? $this->fetch(fn () => $this->api()->get('suppliers')) : [],
            'canManage' => $this->auth()->is('SUPPLIER_ADMIN', 'OWNER'),
            'isOwner' => $this->auth()->is('OWNER'),
        ]);
    }
}
