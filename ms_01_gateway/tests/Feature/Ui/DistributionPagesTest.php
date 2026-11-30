<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Livewire\Distribution\Shipments;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

final class DistributionPagesTest extends UiTestCase
{
    private function fakeApi(): void
    {
        $row = fn (string $id, string $courier) => [
            'id' => $id, 'courier_id' => $courier, 'courier_name' => 'K-'.$courier, 'retail_id' => 'r1',
            'warehouse_id' => 'w1', 'status' => 'CREATED', 'created_at' => '2026-01-01',
        ];
        Http::fake([
            '*/shipments/s1/status' => Http::response(['data' => []]),
            '*/shipments/s1' => Http::response(['data' => $row('s1', 'user-1') + ['items' => [], 'trackings' => []]]),
            '*/shipments*' => Http::response(['data' => [$row('s1', 'user-1'), $row('s2', 'other')]]),
        ]);
    }

    public function test_courier_ships_their_own_shipment(): void
    {
        $this->fakeApi();
        $this->signIn('COURIER', ['sub' => 'user-1']);

        Livewire::test(Shipments::class)->assertDontSee('K-other')
            ->call('select', 's1')->assertSee('Tandai SHIPPED')
            ->call('move', 'SHIPPED')->assertDispatched('toast-show', $this->toast('Status diperbarui.'));

        Http::assertSent(fn (Request $request) => $request->method() === 'POST' && $request['status'] === 'SHIPPED');
    }

    public function test_courier_cannot_touch_another_shipment_or_assign(): void
    {
        $this->fakeApi();
        $this->signIn('COURIER', ['sub' => 'user-1']);

        Livewire::test(Shipments::class)->call('select', 's2')->call('move', 'SHIPPED')->assertStatus(404);
        Livewire::test(Shipments::class)->call('assign')->assertForbidden();
        Http::assertNotSent(fn (Request $request) => $request->method() === 'POST');
    }
}
