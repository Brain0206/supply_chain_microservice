<?php

declare(strict_types=1);

namespace App\Support\Ui;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/** The user signed in to the web UI (session guard), as the pages see them. */
final class Viewer
{
    public function user(): ?User
    {
        $user = Auth::guard('web')->user();

        return $user instanceof User && $user->is_active ? $user : null;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function logout(): void
    {
        Auth::guard('web')->logout();
        session()->invalidate();
        session()->regenerateToken();
    }

    public function username(): ?string
    {
        return $this->user()?->username;
    }

    public function role(): ?string
    {
        return $this->user()?->primaryRole();
    }

    /** `sub` (user ID) or a scope column: retail_id, warehouse_id, supplier_id. */
    public function claim(string $name): ?string
    {
        $value = $name === 'sub' ? $this->user()?->getKey() : $this->user()?->getAttribute($name);

        return $value === null ? null : (string) $value;
    }

    public function is(string ...$roles): bool
    {
        return in_array($this->role(), $roles, true);
    }
}
