<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Enums\RoleName;
use App\Livewire\Login;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

final class LoginTest extends UiTestCase
{
    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk();

        foreach (config('ui.nav') as $section) {
            foreach ($section['pages'] as [$route]) {
                $this->get(route($route))->assertRedirect(route('login'));
            }
        }
    }

    public function test_a_user_signs_in_and_lands_on_their_first_page(): void
    {
        $user = $this->makeUser(RoleName::Courier);

        Livewire::test(Login::class)
            ->set('username', $user->username)->set('password', 'secret-pass-1')
            ->call('submit')
            ->assertRedirect(route('home'));

        $this->assertTrue(Auth::guard('web')->check());
        $this->get('/')->assertRedirect(route('distribution.shipments'));
    }

    public function test_wrong_password_and_inactive_users_are_rejected(): void
    {
        $user = $this->makeUser(RoleName::Owner);
        Livewire::test(Login::class)->set('username', $user->username)->set('password', 'wrong')
            ->call('submit')->assertHasErrors('username');

        $user->update(['is_active' => false]);
        Livewire::test(Login::class)->set('username', $user->username)->set('password', 'secret-pass-1')
            ->call('submit')->assertHasErrors('username');

        $this->assertFalse(Auth::guard('web')->check());
    }

    public function test_a_role_cannot_open_another_roles_page(): void
    {
        $this->signIn('COURIER');

        $this->get(route('commodity.items'))->assertForbidden();
    }
}
