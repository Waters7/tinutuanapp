<?php

use App\Domain\Keamanan\MasukSecurity;
use App\Http\Middleware\LengkapiAkun;
use App\Http\Middleware\PenggunaAktif;
use App\Http\Middleware\PerangkatTerdaftar;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

require_once __DIR__.'/../app/helpers.php';

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'perangkat' => PerangkatTerdaftar::class,
        ]);
        $middleware->web(append: [PenggunaAktif::class, LengkapiAkun::class]);
        $middleware->redirectGuestsTo(fn (Request $request): string => $request->cookie(MasukSecurity::KUKI) === 'security' ? '/security' : '/login');
        $middleware->redirectUsersTo('/panel');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['pin', 'sandi_lama', 'sandi_baru', 'sandi_baru_confirmation', 'jawaban', 'sandi_jawaban', 'token']);
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
    })->create();
