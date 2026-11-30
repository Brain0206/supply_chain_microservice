<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Livewire\Payment\Payments;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

final class PaymentPagesTest extends UiTestCase
{
    private function fakeApi(): void
    {
        $row = fn (string $id, string $retail) => [
            'id' => $id, 'sale_id' => 's-'.$id, 'retail_id' => $retail, 'method' => 'CASH',
            'amount' => 35000, 'status' => 'PENDING', 'created_at' => '2026-01-01',
        ];
        Http::fake([
            '*/payments/p1/cash' => Http::response(['data' => ['change_amount' => 15000]]),
            '*/payments' => Http::response(['data' => [$row('p1', 'r1'), $row('p2', 'r2')]]),
        ]);
    }

    public function test_cashier_takes_cash_and_sees_the_change(): void
    {
        $this->fakeApi();
        $this->signIn('CASHIER', ['retail_id' => 'r1']);

        Livewire::test(Payments::class)
            ->call('select', 'p1')->set('received', '50000')->call('payCash')
            ->assertDispatched('toast-show', $this->toast('Kembalian Rp 15.000'));
    }

    public function test_another_retails_payment_is_out_of_reach(): void
    {
        $this->fakeApi();
        $this->signIn('CASHIER', ['retail_id' => 'r1']);

        Livewire::test(Payments::class)->assertDontSee('s-p2')
            ->call('select', 'p2')->call('markFailed')->assertStatus(404);
        Http::assertNotSent(fn (Request $request) => $request->method() === 'POST');
    }

    public function test_manager_is_read_only(): void
    {
        $this->fakeApi();
        $this->signIn('RETAIL_MANAGER', ['retail_id' => 'r1']);

        Livewire::test(Payments::class)->assertDontSee('Buat pembayaran')
            ->call('select', 'p1')->call('markFailed')->assertForbidden();
    }
}
