<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect($this->redirectTo());
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();

            if (!$user->is_active) {
                Auth::logout();
                return back()->withErrors(['email' => 'Akun ini telah dinonaktifkan.'])->onlyInput('email');
            }

            $user->update(['last_login_at' => now()]);

            AuditLog::log($user, 'login', 'user', $user->id, 'User logged in');

            $request->session()->regenerate();

            return redirect($this->redirectTo());
        }

        return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($user) {
            AuditLog::log($user, 'logout', 'user', $user->id, 'User logged out');
        }

        return redirect()->route('login');
    }

    private function redirectTo(): string
    {
        $user = Auth::user();
        return match ($user->role) {
            'superadmin' => route('superadmin.dashboard'),
            'owner' => route('owner.dashboard'),
            'cashier' => route('cashier.dashboard'),
            'kitchen' => route('kitchen.dashboard'),
            default => route('cashier.dashboard'),
        };
    }
}
