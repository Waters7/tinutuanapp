<?php

namespace App\Http\Middleware;

use Illuminate\Support\Facades\DB;

class PerangkatTerdaftar
{
    public function handle($request, \Closure $next, string $jenis)
    {
        abort_unless($jenis === 'loket', 404);
        $token = $request->bearerToken() ?: $request->query('token');
        $q = DB::table('perangkat')->where(['jenis' => $jenis, 'aktif' => true]);
        if ($token && is_string($token)) {
            $perangkat = $q->where('token_hash', hash('sha256', $token))->first();
            abort_unless($perangkat, 403);
            session(['perangkat.'.$jenis => $perangkat->id]);
            if ($request->has('token')) {
                return redirect()->to($request->fullUrlWithoutQuery('token'))->header('Referrer-Policy', 'no-referrer');
            }
        } else {
            $perangkat = $q->find(session('perangkat.'.$jenis));
            if (! $perangkat) {
                if ($request->isMethod('GET') && ! $request->expectsJson()) {
                    return response()->view('akses.perangkat', compact('jenis'), 403);
                }
                abort(403);
            }
        }
        $request->attributes->set('perangkat', $perangkat);

        return $next($request);
    }
}
