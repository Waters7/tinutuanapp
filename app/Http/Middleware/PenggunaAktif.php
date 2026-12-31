<?php

namespace App\Http\Middleware;

use App\Domain\Keamanan\MasukSecurity;
use Illuminate\Support\Facades\Auth;

class PenggunaAktif
{
    public function handle($request, \Closure $next)
    {
        $jaga = $request->session()->get('security');
        $aktif = $request->user()?->aktif;
        if ($request->user() && (! $aktif || ($jaga && ! MasukSecurity::berlaku($jaga)))) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $jaga ? to_route('security')->withErrors(['no_hp' => $aktif ? 'Waktu masuk di perangkat ini sudah berakhir. Pindai QR di pos jaga untuk masuk lagi.' : 'Akun ini tidak aktif.'])
                : redirect('/login')->withErrors(['email' => 'Akun ini tidak aktif.']);
        }

        return $next($request);
    }
}
