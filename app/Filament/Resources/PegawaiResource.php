<?php

namespace App\Filament\Resources;

use App\Domain\Master\Pegawai;
use App\Filament\DataMaster;
use App\Filament\Pages\KelolaPegawai;

class PegawaiResource extends DataMaster
{
    protected static ?string $model = Pegawai::class;

    protected static ?string $slug = 'pegawai';

    protected static ?string $modelLabel = 'Pegawai';

    protected static ?string $pluralModelLabel = 'Pegawai';

    protected const KOLOM = ['nip' => 'NIP', 'nama' => 'Nama', 'unit_kerja_id' => 'Unit kerja', 'jabatan' => 'Jabatan', 'no_wa' => 'WhatsApp', 'is_security' => 'Petugas keamanan', 'aktif' => 'Aktif'];

    protected const WAJIB = ['nip', 'nama', 'unit_kerja_id'];

    protected const UNIK = ['nip'];

    public static function getPages(): array
    {
        return ['index' => KelolaPegawai::route('/')];
    }
}
