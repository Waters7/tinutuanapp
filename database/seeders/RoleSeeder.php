<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public const PERAN = [
        'super_admin' => ['*'],
        'admin_layanan' => ['booking', 'loket', 'legalisir', 'tiket', 'paket', 'surat', 'kalender', 'lihat kunjungan', 'lihat laporan'],
        'resepsionis' => ['kunjungan', 'paket', 'surat'],
        'petugas_loket' => ['loket', 'legalisir'],
        'admin_umum' => ['aset', 'peminjaman'],
        'keuangan' => ['pembayaran', 'setujui pembayaran', 'lihat peminjaman'],
        'kepala_keamanan' => ['keamanan', 'cctv'],
        'pegawai' => ['tiket sendiri', 'pinjam', 'lihat paket sendiri', 'lihat booking sendiri'],
        'pimpinan' => ['lihat laporan', 'lihat eksekutif'],
        'pejabat_penyetuju' => ['lihat peminjaman', 'setujui peminjaman'],
        'unit_bisnis' => ['peminjaman'],
        'security' => ['lihat keamanan', 'cctv', 'paket'],
        'ketua_tim' => ['lihat kunjungan', 'lihat keamanan', 'lihat cctv', 'setujui cctv', 'lihat laporan', 'lihat eksekutif'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $semua = [];
        foreach (['master', 'pengaturan', 'pengguna', 'perangkat', 'kunjungan', 'booking', 'loket', 'legalisir', 'tiket', 'paket', 'surat', 'kalender', 'aset', 'peminjaman', 'pembayaran', 'keamanan', 'tiket sendiri', 'pinjam', 'paket sendiri', 'booking sendiri', 'laporan', 'cctv', 'eksekutif'] as $modul) {
            foreach (['lihat', 'kelola', 'setujui'] as $aksi) {
                $semua[] = Permission::findOrCreate($aksi.' '.$modul, 'web')->name;
            }
        }
        foreach (self::PERAN as $peran => $akses) {
            $izin = [];
            foreach ($akses as $modul) {
                if ($modul === '*') {
                    $izin = $semua;
                    break;
                }
                if (in_array($modul, $semua, true)) {
                    $izin[] = $modul;
                } else {
                    array_push($izin, 'lihat '.$modul, 'kelola '.$modul);
                }
            }
            if ($peran === 'admin_layanan') {
                $izin[] = 'setujui booking';
            }
            Role::findOrCreate($peran, 'web')->syncPermissions($izin);
        }
    }
}
