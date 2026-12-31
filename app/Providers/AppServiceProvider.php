<?php

namespace App\Providers;

use App\Domain\Integrasi\PengirimWhatsapp;
use App\Domain\Integrasi\SumberDataLulusan;
use App\Domain\Integrasi\SumberMahasiswa;
use App\Domain\Integrasi\TautanWhatsapp;
use App\Domain\Keamanan\PetugasJaga;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SumberDataLulusan::class, SumberMahasiswa::class);
        $this->app->bind(PengirimWhatsapp::class, TautanWhatsapp::class);
    }

    public function boot(): void
    {
        Gate::before(fn (User $user, string $ability) => $user->hasRole('super_admin') ? true : null);
        Event::listen(Login::class, function (Login $event): void {
            activity()->causedBy($event->user)->log('Login staf');
            PetugasJaga::where('user_id', $event->user->getAuthIdentifier())->update(['terakhir_masuk' => now()]);
        });
        config(['app.realtime' => config('tinutuan.realtime')]);
        if (config('app.realtime') === 'polling') {
            config(['broadcasting.default' => 'null']);
        }
    }
}
