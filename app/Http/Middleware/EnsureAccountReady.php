<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Memutus sesi akun nonaktif dan memaksa ganti password pertama. */
class EnsureAccountReady
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if (! $user) {
            return $next($request);
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Akun Anda tidak aktif. Hubungi Super Admin.']);
        }

        if ($user->must_change_password && ! $request->routeIs('profile.*', 'logout')) {
            return redirect()->route('profile.edit')->with('warning', 'Demi keamanan, ganti password Anda terlebih dahulu.');
        }

        return $next($request);
    }
}
