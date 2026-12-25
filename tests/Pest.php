<?php

use App\Domain\Master\Perangkat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/** Mendaftarkan peramban uji sebagai perangkat buku tamu. */
function daftarkanKiosk(): void
{
    $kode = (new Perangkat(['jenis' => 'kiosk', 'nama' => 'Komputer resepsionis', 'aktif' => true]))->buatKode();
    test()->withCredentials()->withCookie(Perangkat::KUKI, Perangkat::aktifkan($kode));
}
