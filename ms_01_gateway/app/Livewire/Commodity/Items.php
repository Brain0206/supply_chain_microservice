<?php

declare(strict_types=1);

namespace App\Livewire\Commodity;

use App\Livewire\Page;

class Items extends Page
{
    public const SERVICE = 'commodity';

    public const ROLES = ['OWNER', 'CASHIER', 'RETAIL_MANAGER', 'WAREHOUSE_MANAGER'];

    private const EMPTY_FORM = [
        'sku' => '', 'name' => '', 'category_id' => '', 'unit' => '',
        'cost_price' => '', 'selling_price' => '', 'image_url' => '',
    ];

    public string $search = '';

    public string $categoryFilter = '';

    public int $page = 1;

    public ?string $editingId = null;

    public array $form = self::EMPTY_FORM;

    public ?string $historyId = null;

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'categoryFilter'], true)) {
            $this->page = 1;
        }
    }

    public function edit(string $id): void
    {
        $this->allow('OWNER');
        $item = $this->fetch(fn () => $this->api()->get('commodities/'.rawurlencode($id))['data'], null);
        if ($item === null) {
            return;
        }
        $this->editingId = $id;
        $this->resetValidation();
        $this->showForm = true;
        foreach (array_keys(self::EMPTY_FORM) as $field) {
            $this->form[$field] = (string) ($item[$field] ?? '');
        }
    }

    public function save(): void
    {
        $this->allow('OWNER');
        $this->validate([
            'form.sku' => 'required|max:50',
            'form.name' => 'required|max:150',
            'form.category_id' => 'required',
            'form.unit' => 'required|max:50',
            'form.cost_price' => 'required|numeric|min:0',
            'form.selling_price' => 'required|numeric|min:0',
            'form.image_url' => 'nullable|url',
        ]);
        $data = $this->form;
        $data['cost_price'] = (float) $data['cost_price'];
        $data['selling_price'] = (float) $data['selling_price'];

        $saved = $this->attempt(
            fn () => $this->editingId
                ? $this->api()->put('commodities/'.rawurlencode($this->editingId), $data)
                : $this->api()->post('commodities', $data),
            'Barang disimpan.',
        );
        if ($saved) {
            $this->closeForm();
        }
    }

    public function deactivate(string $id): void
    {
        $this->allow('OWNER');
        $this->attempt(fn () => $this->api()->delete('commodities/'.rawurlencode($id)), 'Barang dinonaktifkan.');
    }

    public function showHistory(string $id): void
    {
        $this->allow('OWNER');
        $this->historyId = $id;
    }

    protected function formFields(): array
    {
        return ['editingId', 'form'];
    }

    public function render()
    {
        $list = $this->fetch(fn () => $this->api()->get('commodities', [
            'q' => trim($this->search),
            'category_id' => $this->categoryFilter,
            'page' => $this->page,
            'limit' => 10,
        ]));

        $history = $this->historyId && $this->auth()->is('OWNER')
            ? $this->fetch(fn () => $this->api()->get('commodities/'.rawurlencode($this->historyId).'/price-histories'), null)
            : null;

        return view('livewire.commodity.items', [
            'items' => $list['data'] ?? [],
            'pagination' => $list['pagination'] ?? null,
            'categories' => $this->fetch(fn () => $this->api()->get('categories')['data']),
            'history' => $history,
            'canManage' => $this->auth()->is('OWNER'),
        ]);
    }
}
