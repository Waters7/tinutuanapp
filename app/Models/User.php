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

    /** Nama peran yang dibaca pengguna, beserta tugasnya. */
    public const PERAN = [
        'super_admin' => ['Super admin', 'Semua menu, data master dan pengguna'],
        'admin_layanan' => ['Admin layanan terpadu', 'Booking, semua loket, legalisir, tiket, paket, surat dan kalender'],
        'resepsionis' => ['Resepsionis', 'Kunjungan tamu, terima paket dan surat'],
        'petugas_loket' => ['Petugas loket', 'Panggil antrian di satu loket dan legalisir'],
        'admin_umum' => ['Admin umum', 'Aset dan peminjaman'],
        'keuangan' => ['Keuangan', 'Pembayaran sewa'],
        'kepala_keamanan' => ['Kepala keamanan', 'Laporan kejadian'],
        'pegawai' => ['Pegawai', 'Tiket, pinjam aset, paket dan janji temu sendiri'],
        'pimpinan' => ['Pimpinan', 'Laporan layanan'],
        'pejabat_penyetuju' => ['Pejabat penyetuju', 'Persetujuan peminjaman aset'],
        'unit_bisnis' => ['Unit bisnis', 'Permohonan sewa dari pihak luar'],
    ];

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

    public function mengelolaSemuaLoket(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin_layanan']);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->aktif && $this->hasRole('super_admin');
    }
}
