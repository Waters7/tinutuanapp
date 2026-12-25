<?php

namespace App\Filament;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Model;

abstract class KelolaMaster extends ManageRecords
{
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah '.strtolower(static::getResource()::getModelLabel()))->mutateDataUsing(function (array $data): array {
            if (filled($data['nomor_ijazah'] ?? null)) {
                $data['sumber_nomor_ijazah'] = 'manual';
            }

            return $data;
        })->after(fn (Model $record) => DataMaster::catat($record, 'tambah'))];
    }
}
