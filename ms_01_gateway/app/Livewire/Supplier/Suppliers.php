<?php

declare(strict_types=1);

namespace App\Livewire\Supplier;

use App\Livewire\Page;

class Suppliers extends Page
{
    public const SERVICE = 'supplier';

    public const ROLES = ['OWNER'];

    private const EMPTY_FORM = ['code' => '', 'name' => '', 'contact' => '', 'address' => '', 'is_active' => true];

    public ?string $editingId = null;

    public array $form = self::EMPTY_FORM;

    public function edit(string $id): void
    {
        $supplier = $this->fetch(fn () => $this->api()->get('suppliers/'.rawurlencode($id)), null);
        if ($supplier !== null) {
            $this->editingId = $id;
            $this->resetValidation();
            $this->showForm = true;
            $this->form = [
                'code' => $supplier['code'], 'name' => $supplier['name'], 'contact' => (string) $supplier['contact'],
                'address' => (string) $supplier['address'], 'is_active' => (bool) $supplier['is_active'],
            ];
        }
    }

    public function save(): void
    {
        $this->allow('OWNER');
        $this->validate(['form.code' => 'required|max:64', 'form.name' => 'required|max:150', 'form.contact' => 'nullable|max:255']);
        $data = [
            'code' => $this->form['code'], 'name' => $this->form['name'], 'contact' => $this->form['contact'] ?: null,
            'address' => $this->form['address'] ?: null, 'is_active' => (bool) $this->form['is_active'],
        ];

        if ($this->attempt(fn () => $this->editingId
            ? $this->api()->patch('suppliers/'.rawurlencode($this->editingId), $data)
            : $this->api()->post('suppliers', $data), 'Supplier disimpan.')) {
            $this->closeForm();
        }
    }

    public function delete(string $id): void
    {
        $this->allow('OWNER');
        $this->attempt(fn () => $this->api()->delete('suppliers/'.rawurlencode($id)), 'Supplier dihapus.');
    }

    protected function formFields(): array
    {
        return ['editingId', 'form'];
    }

    public function render()
    {
        return view('livewire.supplier.suppliers', ['suppliers' => $this->fetch(fn () => $this->api()->get('suppliers'))]);
    }
}
