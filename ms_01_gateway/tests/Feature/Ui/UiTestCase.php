<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

abstract class UiTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => str_repeat('s', 64)]);
        Http::preventStrayRequests();
    }

    /** Matcher for assertDispatched('toast-show', ...). */
    protected function toast(string $text, string $variant = 'success'): Closure
    {
        return fn (string $event, array $params): bool => str_contains($params['slots']['text'] ?? '', $text)
            && ($params['dataset']['variant'] ?? null) === $variant;
    }

    /**
     * Logs in through the session, which survives the guard reset in TestCase::call().
     *
     * @param  array<string, string>  $claims  `sub` (user ID) or scope columns
     */
    protected function signIn(string $role, array $claims = []): User
    {
        $user = new User;
        $user->forceFill([
            'username' => strtolower($role).'_'.Str::random(5),
            'password' => 'secret-pass-1',
            'full_name' => $role,
            'is_active' => true,
        ]);
        foreach ($claims as $name => $value) {
            $user->setAttribute($name === 'sub' ? 'id' : $name, $value);
        }
        $user->save();
        $user->assignRole($role);
        Auth::guard('web')->login($user);

        return $user;
    }
}
