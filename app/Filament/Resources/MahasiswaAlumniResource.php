<?php

namespace App\Filament\Resources;

use App\Domain\Master\MahasiswaAlumni;
use App\Filament\DataMaster;
use App\Filament\Pages\KelolaMahasiswaAlumni;

class MahasiswaAlumniResource extends DataMaster
{
    protected static ?string $model = MahasiswaAlumni::class;

    protected static ?string $slug = 'mahasiswa';

    protected static ?string $modelLabel = 'Mahasiswa dan alumni';

    protected static ?string $pluralModelLabel = 'Mahasiswa dan alumni';

    protected const KOLOM = ['nim' => 'NIM', 'nama' => 'Nama', 'prodi_kode' => 'Program studi', 'angkatan' => 'Angkatan', 'status' => 'Status', 'tahun_lulus' => 'Tahun lulus', 'nomor_ijazah' => 'Nomor ijazah', 'tahap_ijazah' => 'Tahap ijazah', 'no_wa' => 'WhatsApp'];

    protected const WAJIB = ['nim', 'nama', 'status'];

    protected const UNIK = ['nim'];

    public static function getPages(): array
    {
        return ['index' => KelolaMahasiswaAlumni::route('/')];
    }
}
