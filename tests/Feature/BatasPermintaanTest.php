<?php

use App\Domain\Kunjungan\Layanan;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed();
    $this->travelTo(now('Asia/Makassar')->next('Monday')->setTime(8, 0));
});

it('tetap menerima nomor pengganti setelah halaman cek antrian lama terbuka', function (): void {
    $kunjungan = Layanan::kunjungi(['nama' => 'Tamu', 'kategori' => 'tamu', 'keperluan' => 'Legalisir', 'jenis_layanan_id' => 1]);
    DB::table('antrian')->update(['status' => 'terlewat', 'dipanggil_pada' => now('UTC')]);
    for ($i = 0; $i < 20; $i++) {
        $this->get('/antrian/cek?ringkas=1&kode='.$kunjungan->kode)->assertOk();
    }

    $this->post('/antrian/ulang', ['kode' => $kunjungan->kode, 'nomor' => 1])->assertRedirect()->assertSessionHasNoErrors();

    $this->assertDatabaseHas('antrian', ['pengganti_dari_id' => 1]);
});
