<?php

declare(strict_types=1);

namespace App\Livewire\Warehouse;

use App\Livewire\Page;

class Warehouses extends Page
{
    public const SERVICE = 'warehouse';

    public const ROLES = ['OWNER'];

    private const EMPTY_FORM = ['code' => '', 'name' => '', 'address' => '', 'is_active' => true];

    public ?string $editingId = null;

    public array $form = self::EMPTY_FORM;

    public function edit(string $id): void
    {
        $warehouse = $this->fetch(fn () => $this->api()->get('warehouses/'.rawurlencode($id)), null);
        if ($warehouse !== null) {
            $this->editingId = $id;
            $this->resetValidation();
            $this->showForm = true;
            $this->form = [
                'code' => $warehouse['code'], 'name' => $warehouse['name'],
                'address' => (string) $warehouse['address'], 'is_active' => (bool) $warehouse['is_active'],
            ];
        }
    }

    public function save(): void
    {
        $this->allow('OWNER');
        $this->validate(['form.code' => 'required|max:64', 'form.name' => 'required|max:150', 'form.address' => 'nullable|max:500']);

        $data = ['code' => $this->form['code'], 'name' => $this->form['name'], 'address' => $this->form['address'] ?: null];
        if ($this->attempt(fn () => $this->editingId
            ? $this->api()->patch('warehouses/'.rawurlencode($this->editingId), $data + ['is_active' => (bool) $this->form['is_active']])
            : $this->api()->post('warehouses', $data), 'Gudang disimpan.')) {
            $this->closeForm();
        }
    }

    public function delete(string $id): void
    {
        $this->allow('OWNER');
        $this->attempt(fn () => $this->api()->delete('warehouses/'.rawurlencode($id)), 'Gudang dihapus.');
    }

    protected function formFields(): array
    {
        return ['editingId', 'form'];
    }

    public function render()
    {
        return view('livewire.warehouse.warehouses', ['warehouses' => $this->fetch(fn () => $this->api()->get('warehouses'))]);
    }
}
