<?php

namespace App\Domain\Integrasi;

interface PengirimWhatsapp
{
    public function tautan(string $modul, int $id, ?string $hp, array $data): ?string;
}
