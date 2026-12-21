<?php

namespace App\Filament\Resources;

use App\Filament\DataMaster;
use App\Filament\Pages\KelolaUser;
use App\Models\User;

class UserResource extends DataMaster
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'pengguna';

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    protected const KOLOM = ['name' => 'Nama', 'email' => 'Email', 'password' => 'Kata sandi', 'roles' => 'Peran', 'pegawai_id' => 'Pegawai', 'loket_id' => 'Loket tugas', 'aktif' => 'Aktif'];

    protected const WAJIB = ['name', 'email', 'roles'];

    protected const UNIK = ['email'];

    public static function getPages(): array
    {
        return ['index' => KelolaUser::route('/')];
    }
}
