<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Livewire\Supplier\Orders;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

final class SupplierPagesTest extends UiTestCase
{
    private function fakeApi(): void
    {
        config(['ui.services.supplier.tokens.SUPPLIER_ADMIN' => 'admin-token']);
        $order = ['id' => 'o1', 'po_number' => 'PO-1', 'status' => 'CONFIRMED', 'total' => '10.00', 'created_at' => '2026-01-01'];
        Http::fake([
            '*/purchase-orders/o1' => Http::response($order),
            '*/purchase-orders' => Http::response([$order]),
            '*' => Http::response([]),
        ]);
    }

    public function test_admin_ships_with_token_and_supplier_scope(): void
    {
        $this->fakeApi();
        $this->signIn('SUPPLIER_ADMIN', ['supplier_id' => 'sup-1']);

        Livewire::test(Orders::class)->assertSee('PO-1')->call('act', 'o1', 'ship')->assertDispatched('toast-show', $this->toast('Purchase order diperbarui.'));

        Http::assertSent(fn (Request $request) => $request->method() === 'PATCH'
            && str_ends_with($request->url(), '/purchase-orders/o1/ship')
            && $request->hasHeader('Authorization', 'Bearer admin-token')
            && $request->hasHeader('X-Supplier-Id', 'sup-1'));
    }

    public function test_warehouse_manager_cannot_ship(): void
    {
        $this->fakeApi();
        $this->signIn('WAREHOUSE_MANAGER');

        Livewire::test(Orders::class)->call('act', 'o1', 'ship')->assertForbidden();
        Http::assertNotSent(fn (Request $request) => $request->method() === 'PATCH');
    }

    public function test_every_page_renders_for_its_role(): void
    {
        $this->fakeApi();
        foreach (config('ui.nav.supplier.pages') as [$route, , $roles]) {
            $this->signIn($roles[0], ['supplier_id' => 'sup-1']);
            $this->get(route($route))->assertOk();
        }
    }
}
