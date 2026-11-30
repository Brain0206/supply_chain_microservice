<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Tests\TestCase;

final class DemoUserSeederTest extends TestCase
{
    public function test_seeds_one_scoped_user_per_role_and_is_idempotent(): void
    {
        config(['gateway.demo.password' => 'Demo-123!']);

        $this->seed(DemoUserSeeder::class);
        $this->seed(DemoUserSeeder::class);

        $this->assertSame(5, User::query()->count());
        foreach (RoleName::cases() as $role) {
            if ($role === RoleName::Owner) {
                continue;
            }
            $user = User::query()->where('username', strtolower($role->value))->firstOrFail();
            $this->assertSame($role->value, $user->primaryRole());
            if ($role->scopeColumn() !== null) {
                $this->assertNotNull($user->getAttribute($role->scopeColumn()));
            }
        }
        $this->assertSame(DemoUserSeeder::COURIER_ID, User::query()->where('username', 'courier')->value('id'));

        $this->postJson('/api/auth/login', ['username' => 'cashier', 'password' => 'Demo-123!'])
            ->assertOk()->assertJsonStructure(['access_token', 'refresh_token']);
    }

    public function test_skips_without_a_password(): void
    {
        config(['gateway.demo.password' => null]);

        $this->seed(DemoUserSeeder::class);

        $this->assertSame(0, User::query()->count());
    }
}
