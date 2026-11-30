<?php

declare(strict_types=1);

namespace App\Livewire\Retail;

use App\Livewire\Page;

class Products extends Page
{
    public const SERVICE = 'retail';

    public const ROLES = ['OWNER'];

    private const EMPTY_FORM = ['sku' => '', 'name' => '', 'unit' => '', 'selling_price' => '', 'cost_price' => ''];

    public ?string $editingId = null;

    public array $form = self::EMPTY_FORM;

    public function edit(string $id): void
    {
        $product = collect($this->products())->firstWhere('id', $id);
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
        $this->allow('OWNER');
        $this->validate([
            'form.sku' => 'required|max:50', 'form.name' => 'required|max:150', 'form.unit' => 'required|max:30',
            'form.selling_price' => 'required|numeric|min:0', 'form.cost_price' => 'required|numeric|min:0',
        ]);

        if ($this->attempt(fn () => $this->editingId
            ? $this->api()->put('commodities/'.rawurlencode($this->editingId), $this->form)
            : $this->api()->post('commodities', $this->form), 'Produk disimpan.')) {
            $this->closeForm();
        }
    }

    private function products(): array
    {
        return $this->fetch(fn () => $this->api()->get('commodities')['data']);
    }

    protected function formFields(): array
    {
        return ['editingId', 'form'];
    }

    public function render()
    {
        return view('livewire.retail.products', ['products' => $this->products()]);
    }
}
