<?php

namespace App\Filament\Resources;

use App\Domain\Master\Loket;
use App\Filament\DataMaster;
use App\Filament\Pages\KelolaLoket;

class LoketResource extends DataMaster
{
    protected static ?string $model = Loket::class;

    protected static ?string $slug = 'loket';

    protected static ?string $modelLabel = 'Loket';

    protected static ?string $pluralModelLabel = 'Loket';

    protected const KOLOM = ['nama' => 'Nama', 'jenis_layanan_id' => 'Jenis layanan', 'aktif' => 'Aktif'];

    protected const WAJIB = ['nama', 'jenis_layanan_id'];

    protected const UNIK = [];

    public static function getPages(): array
    {
        return ['index' => KelolaLoket::route('/')];
    }
}
