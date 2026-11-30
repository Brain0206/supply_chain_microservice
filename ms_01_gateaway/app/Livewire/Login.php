<?php

declare(strict_types=1);

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

final class Login extends Component
{
    public string $username = '';

    public string $password = '';

    public function submit(): void
    {
        $this->validate(['username' => 'required|string|max:255', 'password' => 'required|string|max:255']);

        // Same limit as the API's `login` limiter: 5 attempts a minute per IP and username.
        $key = 'web-login|'.request()->ip().'|'.mb_strtolower($this->username);
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('username', 'Terlalu banyak percobaan. Coba lagi sebentar.');

            return;
        }

        $credentials = ['username' => $this->username, 'password' => $this->password, 'is_active' => true];
        if (! Auth::guard('web')->attempt($credentials)) {
            RateLimiter::hit($key);
            $this->addError('username', 'Username atau password salah.');
            $this->reset('password');

            return;
        }

        RateLimiter::clear($key);
        session()->regenerate();
        $this->redirectRoute('home');
    }

    public function render()
    {
        return view('livewire.login');
    }
}
