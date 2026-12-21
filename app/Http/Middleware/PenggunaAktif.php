<?php

namespace App\Http\Middleware;

use Illuminate\Support\Facades\Auth;

class PenggunaAktif
{
    public function handle($request, \Closure $next)
    {
        if ($request->user() && ! $request->user()->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->withErrors(['email' => 'Akun ini tidak aktif.']);
        }

        return $next($request);
    }
}
