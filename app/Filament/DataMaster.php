<?php

namespace App\Filament;

use App\Domain\Master\MahasiswaAlumni;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

abstract class DataMaster extends Resource
{
    protected const KOLOM = [];

    protected const WAJIB = [];

    protected const UNIK = [];

    public static function form(Schema $schema): Schema
    {
        $fields = [];
        foreach (static::KOLOM as $nama => $label) {
            $input = match ($nama) {
                'aktif','is_security' => Toggle::make($nama)->default($nama === 'aktif'),
                'pegawai_id' => Select::make($nama)->searchable()->options(fn () => DB::table('pegawai')->orderBy('nama')->pluck('nama', 'id')),
                'unit_kerja_id' => Select::make($nama)->options(fn () => DB::table('unit_kerja')->pluck('nama', 'id')),
                'prodi_kode' => Select::make($nama)->options(fn () => DB::table('prodi')->pluck('nama', 'kode')),
                'loket_id' => Select::make($nama)->options(fn () => DB::table('loket')->pluck('nama', 'id')),
                'jenis_layanan_id' => Select::make($nama)->options(fn () => DB::table('jenis_layanan')->pluck('nama', 'id')),
                'jenis' => Select::make($nama)->options(['bagian' => 'Bagian', 'jurusan' => 'Jurusan', 'ormawa' => 'Ormawa']),
                'status' => Select::make($nama)->options(['aktif' => 'Aktif', 'cuti' => 'Cuti', 'lulus' => 'Lulus', 'keluar' => 'Keluar']),
                'tahap_ijazah' => Select::make($nama)->options(['proses' => 'Proses', 'terbit' => 'Terbit', 'siap_diambil' => 'Siap diambil']),
                'roles' => Select::make($nama)->relationship('roles', 'name')->multiple()->maxItems(1)->preload(),
                'password' => TextInput::make($nama)->password()->minLength(10)->maxLength(128)
                    ->required(fn (string $operation): bool => $operation === 'create')->dehydrated(fn (?string $state): bool => filled($state))
                    ->afterStateHydrated(fn (TextInput $component) => $component->state(null)),
                'email' => TextInput::make($nama)->email()->maxLength(255),
                'angkatan','tahun_lulus' => TextInput::make($nama)->integer()->minValue(1900)->maxValue(2200),
                'awalan_antrian' => TextInput::make($nama)->regex('/^[A-Z]$/D')->maxLength(1),
                default => TextInput::make($nama)->maxLength(255),
            };
            if (in_array($nama, static::WAJIB, true)) {
                $input->required();
            }
            if (in_array($nama, static::UNIK, true)) {
                $input->unique(ignoreRecord: true);
            }
            $fields[] = $input->label($label);
        }

        return $schema->components($fields);
    }

    public static function table(Table $table): Table
    {
        $kolom = [];
        foreach (static::KOLOM as $nama => $label) {
            if (in_array($nama, ['password', 'is_security', 'unit_kerja_id', 'pegawai_id', 'loket_id', 'jenis_layanan_id'], true)) {
                continue;
            }
            $item = match ($nama) {
                'aktif' => IconColumn::make($nama)->boolean(),
                'roles' => TextColumn::make('roles.name')->badge(),
                default => TextColumn::make($nama)->searchable()->sortable(),
            };
            $kolom[] = $item->label($label);
        }

        return $table->columns($kolom)->recordActions([EditAction::make()->label('Ubah')->mutateDataUsing(function (array $data): array {
            if (static::getModel() === MahasiswaAlumni::class && filled($data['nomor_ijazah'] ?? null)) {
                $data['sumber_nomor_ijazah'] = 'manual';
            }

            return $data;
        })->after(fn (Model $record) => static::catat($record, 'ubah'))]);
    }

    /** Isi kolom sengaja tidak dicatat karena dapat memuat data pribadi. */
    public static function catat(Model $record, string $aksi): void
    {
        audit('master.'.$record->getTable().'.'.$aksi, [
            'id' => $record->getKey(),
            'kolom' => array_values(array_diff(array_keys($record->getChanges()), ['updated_at'])),
        ]);
    }
}
