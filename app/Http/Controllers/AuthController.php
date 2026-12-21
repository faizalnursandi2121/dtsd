<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin(\App\Services\InitialSetup $setup)
    {
        if ($setup->available()) {
            return redirect()->route('setup');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $key = Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $detik = RateLimiter::availableIn($key);

            return back()->withErrors(['email' => "Terlalu banyak percobaan. Coba lagi dalam {$detik} detik."])->onlyInput('email');
        }

        $ok = Auth::attempt(
            ['email' => $data['email'], 'password' => $data['password'], 'is_active' => 1],
            $request->boolean('remember')
        );

        if ($ok) {
            RateLimiter::clear($key);
            $request->session()->regenerate();
            ActivityLog::record('login', 'Pengguna', Auth::id(), 'Masuk ke sistem');

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($key, 60);

        return back()->withErrors(['email' => 'Email atau password salah, atau akun tidak aktif.'])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        ActivityLog::record('logout', 'Pengguna', Auth::id(), 'Keluar dari sistem');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function forgot(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', $data['email'])->where('is_active', true)->first();
        if ($user && ! PasswordResetRequest::where('user_id', $user->id)->where('status', 'menunggu')->exists()) {
            PasswordResetRequest::create(['user_id' => $user->id]);
        }

        // Pesan sama untuk email terdaftar maupun tidak, agar email tidak bisa ditebak
        return back()->with('success', 'Jika email terdaftar, permintaan reset password sudah dikirim ke Super Admin.');
    }
}
