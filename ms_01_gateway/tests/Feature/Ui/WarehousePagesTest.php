<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Livewire\Warehouse\Stocks;
use App\Livewire\Warehouse\Warehouses;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

final class WarehousePagesTest extends UiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['ui.services.warehouse.tokens.WAREHOUSE_MANAGER' => 'manager-token', 'ui.services.warehouse.tokens.OWNER' => 'owner-token']);
        Http::fake(['*' => Http::response([])]);
    }

    public function test_manager_adjusts_their_own_warehouse_with_the_manager_token(): void
    {
        $this->signIn('WAREHOUSE_MANAGER', ['warehouse_id' => 'w1']);

        Livewire::test(Stocks::class)
            ->set('productId', 'p1')->set('delta', '5')->set('reason', 'opname')->call('adjust')
            ->assertDispatched('toast-show', $this->toast('Penyesuaian stok disimpan.'));

        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request['warehouse_id'] === 'w1' && $request['quantity_delta'] === 5
            && $request->hasHeader('Authorization', 'Bearer manager-token'));
    }

    public function test_owner_manages_warehouses_but_cannot_adjust_stock(): void
    {
        $this->signIn('OWNER');

        Livewire::test(Warehouses::class)->set('form.code', 'W2')->set('form.name', 'Dua')->call('save')
            ->assertDispatched('toast-show', $this->toast('Gudang disimpan.'));
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer owner-token'));
        Livewire::test(Stocks::class)->call('adjust')->assertForbidden();
    }

    public function test_the_form_modal_opens_stays_open_on_errors_and_closes(): void
    {
        $this->signIn('OWNER');

        Livewire::test(Warehouses::class)
            ->assertDontSeeHtml('<dialog class="modal')
            ->call('openForm')->assertSeeHtml('<dialog class="modal')
            ->call('save')->assertHasErrors('form.code')->assertSet('showForm', true)
            ->set('form.code', 'W2')->call('closeForm')
            ->assertSet('showForm', false)->assertSet('form.code', '')->assertHasNoErrors()
            ->call('openForm')->set('form.code', 'W2')->set('form.name', 'Dua')->call('save')
            ->assertSet('showForm', false)->assertDontSeeHtml('<dialog class="modal');
    }

    public function test_every_page_renders_for_its_role(): void
    {
        foreach (config('ui.nav.warehouse.pages') as [$route, , $roles]) {
            $this->signIn($roles[0], ['warehouse_id' => 'w1']);
            $this->get(route($route))->assertOk();
        }
    }
}
