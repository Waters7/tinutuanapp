<?php

namespace App\Filament\Resources;

use App\Domain\Master\JenisLayanan;
use App\Filament\DataMaster;
use App\Filament\Pages\KelolaJenisLayanan;

class JenisLayananResource extends DataMaster
{
    protected static ?string $model = JenisLayanan::class;

    protected static ?string $slug = 'jenis-layanan';

    protected static ?string $modelLabel = 'Jenis layanan';

    protected static ?string $pluralModelLabel = 'Jenis layanan';

    protected const KOLOM = ['kode' => 'Kode', 'nama' => 'Nama', 'awalan_antrian' => 'Awalan antrian', 'loket_id' => 'Loket'];

    protected const WAJIB = ['kode', 'nama', 'awalan_antrian'];

    protected const UNIK = ['kode', 'awalan_antrian'];

    public static function getPages(): array
    {
        return ['index' => KelolaJenisLayanan::route('/')];
    }
}
