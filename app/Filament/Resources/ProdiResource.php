<?php

namespace App\Filament\Resources;

use App\Domain\Master\Prodi;
use App\Filament\DataMaster;
use App\Filament\Pages\KelolaProdi;

class ProdiResource extends DataMaster
{
    protected static ?string $model = Prodi::class;

    protected static ?string $slug = 'prodi';

    protected static ?string $modelLabel = 'Program studi';

    protected static ?string $pluralModelLabel = 'Program studi';

    protected const KOLOM = ['kode' => 'Kode', 'nama' => 'Nama', 'jurusan_kode' => 'Kode jurusan'];

    protected const WAJIB = ['kode', 'nama', 'jurusan_kode'];

    protected const UNIK = ['kode'];

    public static function getPages(): array
    {
        return ['index' => KelolaProdi::route('/')];
    }
}
