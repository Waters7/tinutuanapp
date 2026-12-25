<?php

namespace Database\Seeders;

use App\Domain\Aset\Aset;
use App\Domain\Master\PosJaga;
use App\Domain\Paket\Paket;
use Illuminate\Database\Seeder;

class KampusSeeder extends Seeder
{
    /** Ruangan dan pos jaga kampus. Data yang sudah ada tidak diubah. */
    public function run(): void
    {
        foreach (['CBT' => 'Lab CBT', 'BUNAKEN' => 'Ruang Bunaken', 'SILADEN' => 'Ruang Siladen', 'LIHAGA' => 'Ruang Lihaga', 'KELAS' => 'Kelas'] as $kode => $nama) {
            Aset::firstOrCreate(compact('kode'), [
                'nama' => $nama, 'jenis' => 'ruangan', 'lokasi' => 'Poltekkes Kemenkes Manado',
                'bisa_dipinjam' => true, 'bisa_disewa' => true, 'tanya_kapasitas' => $kode === 'KELAS',
            ]);
        }
        foreach (Paket::LOKASI as $nama) {
            PosJaga::firstOrCreate(compact('nama'));
        }
    }
}
