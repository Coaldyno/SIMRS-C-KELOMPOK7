<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->to($this->homeRouteFor(Auth::user()));
        }

        $demoAccounts = User::query()
            ->where('is_active', true)
            ->whereIn('username', User::DEMO_USERNAMES)
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'loket' THEN 2 WHEN 'perawat' THEN 3 WHEN 'dokter' THEN 4 WHEN 'farmasi' THEN 5 WHEN 'kasir' THEN 6 ELSE 99 END")
            ->get(['name', 'username', 'role']);

        return view('auth.login', compact('demoAccounts'));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginField = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        if (Auth::attempt([
            $loginField => $credentials['login'],
            'password' => $credentials['password'],
            'is_active' => true,
        ], $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended($this->homeRouteFor(Auth::user()));
        }

        return back()->withErrors([
            'login' => 'Username/Email atau kata sandi tidak sesuai, atau akun tidak aktif.',
        ])->onlyInput('login');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function homeRouteFor(User $user): string
    {
        return match ($user->role) {
            'loket' => Route::has('registrations.index') ? route('registrations.index') : route('dashboard'),
            'perawat', 'dokter' => Route::has('emr.index') ? route('emr.index') : route('dashboard'),
            'farmasi' => Route::has('pharmacy.index') ? route('pharmacy.index') : route('dashboard'),
            'kasir' => Route::has('billing.index') ? route('billing.index') : route('dashboard'),
            default => route('dashboard'),
        };
    }
}
