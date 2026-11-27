<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.public')]
#[Title('Masuk')]
class Login extends Component
{
    public string $email = '';
    public string $password = '';
    public bool $remember = false;

    public function login()
    {
        $this->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email salah. Contoh: nama@email.com',
            'password.required' => 'Password wajib diisi.',
        ]);

        $key = 'login:' . Str::lower($this->email) . '|' . request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $detik = RateLimiter::availableIn($key);
            $this->addError('email', "Kebanyakan percobaan. Coba lagi {$detik} detik lagi.");

            return;
        }

        $ok = Auth::attempt([
            'email'     => $this->email,
            'password'  => $this->password,
            'is_active' => true,
        ], $this->remember);

        if (! $ok) {
            RateLimiter::hit($key);
            $this->addError('email', 'Email atau password salah, atau akun lu dinonaktifkan.');

            return;
        }

        RateLimiter::clear($key);
        session()->regenerate();

        return $this->redirectIntended(route('bills.index'));
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
