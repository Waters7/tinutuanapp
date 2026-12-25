<?php

namespace App\Http\Middleware;

use App\Domain\Master\Perangkat;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class PerangkatTerdaftar
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Perangkat::kiosk($request)) {
            $request->session()->forget('mode_kiosk');
            abort_if($request->expectsJson() || ! $request->isMethod('GET'), 403, 'Buku tamu hanya dapat digunakan di perangkat resepsionis yang terdaftar.');

            return response()->view('akses.perangkat', [], 403)->header('Cache-Control', 'no-store');
        }
        if (! $request->session()->has('mode_kiosk')) {
            Cookie::queue(Cookie::forever(Perangkat::KUKI, $request->cookie(Perangkat::KUKI)));
        }

        return $next($request);
    }
}
