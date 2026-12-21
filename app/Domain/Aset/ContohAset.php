<?php

namespace App\Domain\Aset;

use App\Domain\Kalender\Agenda;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ContohAset
{
    public static function run(): void
    {
        foreach ([
            ['AULA', 'Aula Lt. 2', 'Gedung Direktorat', 'ruangan', 150, 500000],
            ['RAPAT', 'Ruang rapat', 'Gedung Direktorat', 'ruangan', 30, 250000],
            ['LAB', 'Laboratorium komputer', 'Gedung Pendidikan', 'ruangan', 40, 0],
            ['MOBIL', 'Mobil dinas', 'Garasi', 'kendaraan', 7, 0],
            ['LCD', 'Proyektor LCD', 'Subbag Umum', 'peralatan', null, 100000],
        ] as [$kode, $nama, $lokasi, $jenis, $kapasitas, $harga]) {
            $aset = Aset::firstOrCreate(compact('kode'), compact('nama', 'lokasi', 'jenis', 'kapasitas') + ['bisa_disewa' => (bool) $harga]);
            if ($harga) {
                $aset->tarif()->firstOrCreate([], ['satuan' => 'hari', 'harga' => $harga, 'dasar_penetapan' => 'Simulasi lokal, belum tarif resmi']);
            }
        }
        foreach (User::role('pejabat_penyetuju')->get() as $pejabat) {
            foreach (Aset::JENIS as $jenis) {
                DB::table('penyetuju_aset')->insertOrIgnore(['user_id' => $pejabat->id, 'jenis' => $jenis, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        $hari = now('Asia/Makassar')->addDays(4)->toDateString();
        Agenda::firstOrCreate(['judul' => 'Registrasi akademik (contoh)'], ['jenis' => 'registrasi', 'mulai' => $hari, 'selesai' => $hari]);
    }
}
