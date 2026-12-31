<?php

namespace App\Domain\Integrasi;

use App\Domain\Master\MahasiswaAlumni;
use Illuminate\Support\Facades\DB;

/** PANADA dan data TINUTUAN didahulukan. BRUDEL hanya ditanya untuk mahasiswa aktif yang belum tercatat. */
final class SumberMahasiswa implements SumberDataLulusan
{
    public function __construct(private PanadaClient $panada, private BrudelClient $brudel, private ImporExcelLulusan $lokal) {}

    public function cari(string $nim): ?object
    {
        $tercatat = $this->panada->cari($nim);
        $mahasiswa = $tercatat ? [] : $this->brudel->mahasiswa($nim);
        if ($mahasiswa === []) {
            return $tercatat;
        }
        MahasiswaAlumni::firstOrCreate(['nim' => $nim], [
            'nama' => $mahasiswa['nama'], 'status' => 'aktif',
            'prodi_kode' => DB::table('prodi')->whereRaw('lower(nama) = ?', [mb_strtolower(trim((string) $mahasiswa['prodi']))])->value('kode'),
        ]);

        return $this->lokal->cari($nim);
    }
}
