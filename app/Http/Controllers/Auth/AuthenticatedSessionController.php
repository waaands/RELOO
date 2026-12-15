<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! Str::endsWith(mb_strtolower((string) $value), ['@mahasiswa.pcr.ac.id', '@pcr.ac.id'])) {
                    $fail('Email harus menggunakan domain mahasiswa.pcr.ac.id atau pcr.ac.id.');
                }
            }],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak sesuai.',
            ]);
        }

        if (! in_array($request->user()->role, [UserRole::Admin, UserRole::User], true)) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'Akun ini tidak dapat digunakan untuk masuk.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route($request->user()->isAdminOperator() ? 'admin.dashboard' : 'home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda berhasil keluar.');
    }
}
