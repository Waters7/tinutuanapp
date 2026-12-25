<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const IZIN = ['lihat loket', 'kelola loket'];

    /** Pemasangan baru mendapat izin yang sama dari RoleSeeder. */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $peran = Role::where(['name' => 'admin_layanan', 'guard_name' => 'web'])->first();
        foreach ($peran ? self::IZIN : [] as $izin) {
            $peran->givePermissionTo(Permission::findOrCreate($izin, 'web'));
        }
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $peran = Role::where(['name' => 'admin_layanan', 'guard_name' => 'web'])->first();
        foreach ($peran ? self::IZIN : [] as $izin) {
            $peran->revokePermissionTo(Permission::findOrCreate($izin, 'web'));
        }
    }
};
