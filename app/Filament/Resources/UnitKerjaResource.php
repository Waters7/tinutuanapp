<?php

namespace App\Filament\Resources;

use App\Domain\Master\UnitKerja;
use App\Filament\DataMaster;
use App\Filament\Pages\KelolaUnitKerja;

class UnitKerjaResource extends DataMaster
{
    protected static ?string $model = UnitKerja::class;

    protected static ?string $slug = 'unit-kerja';

    protected static ?string $modelLabel = 'Unit kerja';

    protected static ?string $pluralModelLabel = 'Unit kerja';

    protected const KOLOM = ['kode' => 'Kode', 'nama' => 'Nama', 'jenis' => 'Jenis'];

    protected const WAJIB = ['kode', 'nama', 'jenis'];

    protected const UNIK = ['kode'];

    public static function getPages(): array
    {
        return ['index' => KelolaUnitKerja::route('/')];
    }
}
