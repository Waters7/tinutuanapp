<?php

namespace App\Domain\Integrasi;

use App\Domain\Master\MahasiswaAlumni;
use App\Domain\Master\Prodi;

/** PANADA didahulukan. BRUDEL hanya ditanya untuk mahasiswa yang belum tercatat lulus. */
final class SumberMahasiswa implements SumberDataLulusan
{
    public function __construct(private PanadaClient $panada, private BrudelClient $brudel, private ImporExcelLulusan $lokal) {}

    public function cari(string $nim): ?object
    {
        $tercatat = $this->panada->cari($nim);
        $mahasiswa = $tercatat && $tercatat->status !== 'aktif' ? [] : $this->brudel->mahasiswa($nim);
        if ($mahasiswa === [] || (! $tercatat && ! $mahasiswa['aktif'])) {
            return $tercatat;
        }
        if (! $tercatat?->prodi_kode) {
            $alumni = MahasiswaAlumni::firstOrCreate(['nim' => $nim], ['nama' => $mahasiswa['nama'], 'status' => 'aktif']);
            $alumni->fill(['prodi_kode' => Prodi::kodeUntuk($mahasiswa['prodi'])])->save();
            $tercatat = $this->lokal->cari($nim);
        }
        // Hanya jawaban ini yang berubah. Statusnya di TINUTUAN tetap, karena BRUDEL tidak menyebut cuti atau keluar.
        if (! $mahasiswa['aktif']) {
            $tercatat->status = 'tidak aktif';
        }

        return $tercatat;
    }
}
