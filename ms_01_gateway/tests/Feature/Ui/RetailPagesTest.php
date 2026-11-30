<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Livewire\Retail\Pos;
use App\Livewire\Retail\Restock;
use App\Livewire\Retail\Sales;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

final class RetailPagesTest extends UiTestCase
{
    private function fakeApi(): void
    {
        Http::fake([
            '*/stocks*' => Http::response(['data' => [['id' => 's1', 'commodity_id' => 'c1', 'commodity_name' => 'Kopi', 'selling_price' => 15000, 'available' => 5]]]),
            '*/sales/other' => Http::response(['data' => ['id' => 'other', 'retail_id' => 'r2', 'status' => 'COMPLETED']]),
            '*/restock-requests/q1/status' => Http::response(['data' => []]),
            '*/restock-requests/q1' => Http::response(['data' => ['id' => 'q1', 'retail_id' => 'r1', 'status' => 'REQUESTED']]),
            '*/api/sales' => Http::response(['data' => ['total' => 30000], 'warnings' => []]),
            '*' => Http::response(['data' => []]),
        ]);
    }

    public function test_cashier_checks_out_for_their_own_retail(): void
    {
        $this->fakeApi();
        $this->signIn('CASHIER', ['retail_id' => 'r1']);

        Livewire::test(Pos::class)
            ->set('retailId', 'r2') // tampering with the property must have no effect
            ->set('commodityId', 'c1')->set('quantity', 2)->call('add')
            ->assertSee('Rp 30.000')
            ->call('checkout')
            ->assertDispatched('toast-show', $this->toast('Transaksi tersimpan'));

        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request['retail_id'] === 'r1'
            && $request['items'] === [['commodity_id' => 'c1', 'quantity' => 2]]);
    }

    public function test_cart_cannot_exceed_available_stock(): void
    {
        $this->fakeApi();
        $this->signIn('CASHIER', ['retail_id' => 'r1']);

        Livewire::test(Pos::class)->set('commodityId', 'c1')->set('quantity', 6)->call('add')
            ->assertDispatched('toast-show', $this->toast('Stok tidak cukup', 'danger'))->assertSet('cart', []);
    }

    public function test_cashier_cannot_cancel_another_retails_sale(): void
    {
        $this->fakeApi();
        $this->signIn('CASHIER', ['retail_id' => 'r1']);

        Livewire::test(Sales::class)->call('cancel', 'other')->assertStatus(404);
        Http::assertNotSent(fn (Request $request) => $request->method() === 'POST');
    }

    public function test_only_the_warehouse_manager_approves_restock(): void
    {
        $this->fakeApi();

        $this->signIn('RETAIL_MANAGER', ['retail_id' => 'r1']);
        Livewire::test(Restock::class)->call('move', 'q1', 'APPROVED')->assertForbidden();

        $this->signIn('WAREHOUSE_MANAGER');
        Livewire::test(Restock::class)->call('move', 'q1', 'APPROVED')->assertDispatched('toast-show', $this->toast('Status diperbarui.'));
    }
}
