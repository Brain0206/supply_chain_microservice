<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Livewire\Commodity\Categories;
use App\Livewire\Commodity\Items;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

final class CommodityPagesTest extends UiTestCase
{
    private const ITEM = [
        'id' => 'c1', 'sku' => 'KOPI-001', 'name' => 'Kopi Hitam', 'category_id' => 'k1', 'category_name' => 'Minuman',
        'unit' => 'cup', 'cost_price' => 8000, 'selling_price' => 15000, 'image_url' => null,
    ];

    private function fakeApi(): void
    {
        Http::fake([
            '*/categories*' => Http::response(['data' => [['id' => 'k1', 'name' => 'Minuman']]]),
            '*/commodities*' => Http::response(['data' => [self::ITEM], 'pagination' => ['totalPages' => 1]]),
        ]);
    }

    public function test_owner_creates_an_item_with_the_gateway_token(): void
    {
        $this->fakeApi();
        $this->signIn('OWNER');

        Livewire::test(Items::class)
            ->assertSee('Kopi Hitam')
            ->set('form', ['sku' => 'A', 'name' => 'B', 'category_id' => 'k1', 'unit' => 'pcs', 'cost_price' => '1', 'selling_price' => '2', 'image_url' => ''])
            ->call('save')
            ->assertDispatched('toast-show', $this->toast('Barang disimpan.'));

        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request['sku'] === 'A'
            && str_starts_with($request->header('Authorization')[0] ?? '', 'Bearer ey'));
    }

    public function test_cashier_can_view_but_not_write(): void
    {
        $this->fakeApi();
        $this->signIn('CASHIER');

        Livewire::test(Items::class)->assertSee('Kopi Hitam')->assertDontSee('Tambah barang')
            ->call('deactivate', 'c1')->assertForbidden();
        Livewire::test(Categories::class)->call('delete', 'k1')->assertForbidden();
        Http::assertNotSent(fn (Request $request) => $request->method() !== 'GET');
    }

    public function test_courier_has_no_access(): void
    {
        $this->signIn('COURIER', ['sub' => 'user-1']);

        $this->get(route('commodity.items'))->assertForbidden();
    }

    public function test_service_errors_are_shown(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Server sedang bermasalah'], 500)]);
        $this->signIn('OWNER');

        Livewire::test(Categories::class)->assertDispatched('toast-show', $this->toast('Server sedang bermasalah', 'danger'));
    }
}
