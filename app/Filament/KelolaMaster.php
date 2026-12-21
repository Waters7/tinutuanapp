<?php

namespace App\Filament;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

abstract class KelolaMaster extends ManageRecords
{
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah data')->mutateDataUsing(function (array $data): array {
            if (filled($data['nomor_ijazah'] ?? null)) {
                $data['sumber_nomor_ijazah'] = 'manual';
            }

            return $data;
        })];
    }
}
