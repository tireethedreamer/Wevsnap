<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TeamLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string', 'max:1024']];
    }

    public function authenticate(): void
    {
        $key = 'team-login:'.hash('sha256', Str::lower($this->string('email')->trim()->toString()).'|'.$this->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.'])->status(429);
        }
        if (! Auth::attempt([
            'email' => $this->string('email')->trim()->toString(),
            'password' => $this->input('password'),
            'aktif' => true,
            'role' => ['owner', 'admin', 'editor'],
        ])) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai, atau akun tidak aktif.']);
        }
        RateLimiter::clear($key);
        $this->session()->regenerate();
    }
}
