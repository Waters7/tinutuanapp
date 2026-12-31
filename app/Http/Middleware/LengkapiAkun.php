<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Saat pertama masuk, staf melengkapi akunnya sebelum membuka halaman staf lain. */
class LengkapiAkun
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ! $request->expectsJson() && ! $request->routeIs('akun', 'wa')
            && in_array('auth', $request->route()?->gatherMiddleware() ?? [], true) && $request->user()?->belumLengkap($request->session()->has('security'))) {
            return redirect()->guest(route('akun'));
        }

        return $next($request);
    }
}
