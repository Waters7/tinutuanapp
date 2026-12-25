<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const BARU = [
        'security' => ['lihat keamanan', 'lihat cctv', 'kelola cctv', 'lihat paket', 'kelola paket'],
        'ketua_tim' => ['lihat kunjungan', 'lihat keamanan', 'lihat cctv', 'setujui cctv', 'lihat laporan', 'lihat eksekutif'],
    ];

    private const TAMBAHAN = [
        'kepala_keamanan' => ['lihat cctv', 'kelola cctv'],
        'pimpinan' => ['lihat eksekutif'],
        'super_admin' => ['lihat cctv', 'kelola cctv', 'setujui cctv', 'lihat eksekutif', 'kelola eksekutif', 'setujui eksekutif'],
    ];

    /** Pemasangan baru mendapat peran yang sama dari RoleSeeder. */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        if (! Role::query()->exists()) {
            return;
        }
        foreach (self::BARU + self::TAMBAHAN as $nama => $izin) {
            $peran = isset(self::BARU[$nama]) ? Role::findOrCreate($nama, 'web') : Role::where(['name' => $nama, 'guard_name' => 'web'])->first();
            foreach ($izin as $satu) {
                $peran?->givePermissionTo(Permission::findOrCreate($satu, 'web'));
            }
        }
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::whereIn('name', array_keys(self::BARU))->where('guard_name', 'web')->get()->each->delete();
        Permission::whereIn('name', array_unique([...self::TAMBAHAN['super_admin'], ...self::TAMBAHAN['pimpinan']]))->get()->each->delete();
    }
};
