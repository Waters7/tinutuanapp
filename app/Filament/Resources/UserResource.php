<?php

namespace App\Filament\Resources;

use App\Filament\DataMaster;
use App\Filament\Pages\KelolaUser;
use App\Models\User;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class UserResource extends DataMaster
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'pengguna';

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    protected const KOLOM = ['name' => 'Nama', 'email' => 'Email', 'password' => 'Kata sandi', 'roles' => 'Peran', 'pegawai_id' => 'Pegawai', 'loket_id' => 'Loket tugas', 'aktif' => 'Aktif'];

    protected const WAJIB = ['name', 'email', 'roles'];

    protected const UNIK = ['email'];

    public static function form(Schema $schema): Schema
    {
        $peran = fn (Get $get): ?string => Role::whereKey((array) $get('roles'))->value('name');

        return $schema->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(255),
            TextInput::make('email')->label('Email untuk masuk')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('username')->label('Nama pengguna')->maxLength(50)->regex('/^[a-z0-9._-]{3,50}$/')->unique(ignoreRecord: true)
                ->helperText('Boleh kosong. Huruf kecil, angka, titik, garis bawah atau tanda hubung. Dapat dipakai untuk masuk selain email.'),
            TextInput::make('password')->label('Kata sandi')->password()->revealable()->minLength(10)->maxLength(128)
                ->helperText(fn (string $operation): string => $operation === 'create' ? 'Minimal 10 karakter. Pengguna wajib menggantinya saat pertama kali masuk.' : 'Kosongkan bila tidak diganti. Bila diisi, pengguna wajib menggantinya lagi saat masuk.')
                ->required(fn (string $operation): bool => $operation === 'create')->dehydrated(fn (?string $state): bool => filled($state))
                ->afterStateHydrated(fn (TextInput $component) => $component->state(null)),
            Select::make('roles')->label('Peran')->relationship('roles', 'name')->multiple()->maxItems(1)->preload()->required()->live()
                ->getOptionLabelFromRecordUsing(fn (Role $record): string => User::PERAN[$record->name][0] ?? $record->name)
                ->helperText(fn (Get $get): string => User::PERAN[$peran($get)][1] ?? 'Peran menentukan menu yang dapat dibuka.')
                ->rule(fn (?User $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                    if ($record?->is(auth()->user()) && ! Role::whereKey((array) $value)->where('name', 'super_admin')->exists()) {
                        $fail('Peran akun sendiri tidak dapat diturunkan. Minta super admin lain.');
                    }
                }),
            Select::make('loket_id')->label('Loket tugas')->options(fn () => DB::table('loket')->orderBy('id')->pluck('nama', 'id'))
                ->visible(fn (Get $get): bool => $peran($get) === 'admin_layanan')->helperText('Boleh kosong. Loket ini yang pertama terbuka di menu Panggil antrian.'),
            Select::make('pegawai_id')->label('Data pegawai')->searchable()->options(fn () => DB::table('pegawai')->orderBy('nama')->pluck('nama', 'id'))
                ->helperText('Hubungkan agar paket, tiket dan janji temu pegawai ini muncul di akunnya.'),
            Toggle::make('aktif')->label('Akun aktif')->default(true)->helperText('Akun nonaktif langsung keluar dan tidak dapat masuk.')
                ->rule(fn (?User $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                    if (! $value && $record?->is(auth()->user())) {
                        $fail('Akun yang sedang dipakai tidak dapat dinonaktifkan.');
                    }
                }),
        ]);
    }

    public static function table(Table $table): Table
    {
        $table = parent::table($table);
        $kolom = $table->getColumn('roles.name');
        if ($kolom instanceof TextColumn) {
            $kolom->formatStateUsing(fn (string $state): string => User::PERAN[$state][0] ?? $state);
        }

        return $table->defaultSort('name')->filters([
            SelectFilter::make('roles')->label('Peran')->relationship('roles', 'name')->preload()
                ->getOptionLabelFromRecordUsing(fn (Role $record): string => User::PERAN[$record->name][0] ?? $record->name),
            TernaryFilter::make('aktif')->label('Akun aktif'),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => KelolaUser::route('/')];
    }
}
