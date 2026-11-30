<?php

declare(strict_types=1);

namespace App\Livewire\Retail;

use App\Livewire\Page;

class Pos extends Page
{
    public const SERVICE = 'retail';

    use ScopesRetail;

    public const ROLES = ['CASHIER'];

    public string $commodityId = '';

    public int|string $quantity = 1;

    /** @var array<string, int> commodity id => quantity */
    public array $cart = [];

    public string $paymentMethod = 'CASH';

    public bool $pending = false;

    public function add(): void
    {
        $this->validate(['commodityId' => 'required', 'quantity' => 'required|integer|min:1']);
        $stock = collect($this->stocks())->firstWhere('commodity_id', $this->commodityId);
        $wanted = ($this->cart[$this->commodityId] ?? 0) + (int) $this->quantity;

        if ($stock === null || $wanted > $stock['available']) {
            $this->failure = 'Stok tidak cukup. Tersedia '.($stock['available'] ?? 0).'.';

            return;
        }
        $this->cart[$this->commodityId] = $wanted;
        $this->reset('commodityId', 'quantity');
    }

    public function remove(string $commodityId): void
    {
        unset($this->cart[$commodityId]);
    }

    public function checkout(): void
    {
        $this->allow('CASHIER');
        if ($this->cart === []) {
            $this->failure = 'Keranjang masih kosong.';

            return;
        }
        $result = [];

        $done = $this->attempt(function () use (&$result) {
            $result = $this->api()->post('sales', [
                'retail_id' => $this->retail(),
                'cashier_name' => $this->auth()->username(),
                'payment_method' => $this->paymentMethod === 'QRIS' ? 'QRIS' : 'CASH',
                'status' => $this->pending ? 'PENDING' : 'COMPLETED',
                'items' => collect($this->cart)->map(fn ($qty, $id) => ['commodity_id' => (string) $id, 'quantity' => (int) $qty])->values()->all(),
            ]);
        }, '');

        if ($done) {
            $this->notice = 'Transaksi tersimpan, total '.rp($result['data']['total']).'.';
            foreach ($result['warnings'] ?? [] as $warning) {
                $this->notice .= ' Stok '.$warning['name'].' menipis ('.$warning['quantity'].').';
            }
            $this->reset('cart', 'pending');
        }
    }

    private function stocks(): array
    {
        return $this->fetch(fn () => $this->api()->get('stocks', ['retail_id' => $this->retail()])['data']);
    }

    public function render()
    {
        $stocks = collect($this->stocks())->keyBy('commodity_id');
        $lines = collect($this->cart)
            ->map(fn ($qty, $id) => ['id' => $id, 'qty' => $qty, 'name' => $stocks[$id]['commodity_name'] ?? $id, 'price' => $stocks[$id]['selling_price'] ?? 0]);

        return view('livewire.retail.pos', [
            'stocks' => $stocks,
            'lines' => $lines,
            'total' => $lines->sum(fn ($line) => $line['qty'] * $line['price']),
        ]);
    }
}
