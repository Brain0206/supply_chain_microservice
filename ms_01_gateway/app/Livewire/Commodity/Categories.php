<?php

declare(strict_types=1);

namespace App\Livewire\Commodity;

use App\Livewire\Page;

class Categories extends Page
{
    public const SERVICE = 'commodity';

    public const ROLES = ['OWNER', 'CASHIER', 'RETAIL_MANAGER', 'WAREHOUSE_MANAGER'];

    public string $name = '';

    public ?string $editingId = null;

    public function edit(string $id, string $name): void
    {
        $this->allow('OWNER');
        [$this->editingId, $this->name] = [$id, $name];
        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->allow('OWNER');
        $this->validate(['name' => 'required|max:100']);

        $saved = $this->attempt(
            fn () => $this->editingId
                ? $this->api()->put('categories/'.rawurlencode($this->editingId), ['name' => $this->name])
                : $this->api()->post('categories', ['name' => $this->name]),
            'Kategori disimpan.',
        );
        if ($saved) {
            $this->closeForm();
        }
    }

    public function delete(string $id): void
    {
        $this->allow('OWNER');
        $this->attempt(fn () => $this->api()->delete('categories/'.rawurlencode($id)), 'Kategori dihapus.');
    }

    protected function formFields(): array
    {
        return ['editingId', 'name'];
    }

    public function render()
    {
        return view('livewire.commodity.categories', [
            'categories' => $this->fetch(fn () => $this->api()->get('categories')['data']),
            'canManage' => $this->auth()->is('OWNER'),
        ]);
    }
}
