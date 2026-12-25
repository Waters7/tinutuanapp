<?php

namespace App\Models;

use App\Domain\Master\Pegawai;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'pegawai_id', 'aktif', 'loket_id'];

    protected $hidden = ['password', 'remember_token'];

    protected static function booted(): void
    {
        static::updated(function (User $user): void {
            if ($user->wasChanged('password') && config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $user->id)->where('id', '!=', session()->getId())->delete();
            }
        });
    }

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'aktif' => 'boolean'];
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->aktif && $this->hasRole('super_admin');
    }
}
