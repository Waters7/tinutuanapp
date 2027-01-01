<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /** Peran lama menurut peran yang menggantikannya. */
    private const GABUNG = [
        'admin_layanan' => ['admin_umum', 'petugas_loket'],
        'ketua_tim' => ['pejabat_penyetuju', 'unit_bisnis'],
    ];

    private const TAMBAHAN = [
        'admin_layanan' => ['lihat aset', 'kelola aset', 'lihat peminjaman', 'kelola peminjaman'],
        'ketua_tim' => ['lihat peminjaman', 'kelola peminjaman', 'setujui peminjaman'],
    ];

    /** Akun lama pindah ke peran gabungan. Pemasangan baru mendapat peran yang sama dari RoleSeeder. */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        if (! Role::query()->exists()) {
            return;
        }
        DB::transaction(function (): void {
            foreach (self::GABUNG as $baru => $lama) {
                $peran = Role::findOrCreate($baru, 'web');
                foreach (self::TAMBAHAN[$baru] as $izin) {
                    $peran->givePermissionTo(Permission::findOrCreate($izin, 'web'));
                }
                foreach (Role::whereIn('name', $lama)->where('guard_name', 'web')->get() as $satu) {
                    $satu->users()->get()->each(fn (User $user) => $user->assignRole($peran)->removeRole($satu));
                    $satu->delete();
                }
            }
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** Peran lama dibuat lagi tanpa pemilik, karena asal tiap akun tidak disimpan. */
    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $izin = [
            'petugas_loket' => ['lihat loket', 'kelola loket', 'lihat legalisir', 'kelola legalisir'],
            'admin_umum' => ['lihat aset', 'kelola aset', 'lihat peminjaman', 'kelola peminjaman'],
            'pejabat_penyetuju' => ['lihat peminjaman', 'setujui peminjaman'],
            'unit_bisnis' => ['lihat peminjaman', 'kelola peminjaman'],
        ];
        foreach ($izin as $nama => $daftar) {
            Role::findOrCreate($nama, 'web')->syncPermissions(array_map(fn (string $satu) => Permission::findOrCreate($satu, 'web'), $daftar));
        }
        foreach (self::TAMBAHAN as $nama => $daftar) {
            Role::where(['name' => $nama, 'guard_name' => 'web'])->first()?->revokePermissionTo($daftar);
        }
    }
};
