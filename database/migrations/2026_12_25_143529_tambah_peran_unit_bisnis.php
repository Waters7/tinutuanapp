<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /** Pemasangan baru mendapat peran yang sama dari RoleSeeder. */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        if (! Role::query()->exists()) {
            return;
        }
        $peran = Role::findOrCreate('unit_bisnis', 'web');
        foreach (['lihat peminjaman', 'kelola peminjaman'] as $izin) {
            $peran->givePermissionTo(Permission::findOrCreate($izin, 'web'));
        }
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::where(['name' => 'unit_bisnis', 'guard_name' => 'web'])->first()?->delete();
    }
};
