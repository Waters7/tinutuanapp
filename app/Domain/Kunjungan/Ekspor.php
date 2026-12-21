<?php

namespace App\Domain\Kunjungan;

use Maatwebsite\Excel\Concerns\FromArray;

class Ekspor implements FromArray
{
    public function __construct(private array $baris) {}

    public function array(): array
    {
        return array_map(function ($row) {
            if (preg_match('/^[=+\-@]/', (string) $row[0])) {
                $row[0] = "'".$row[0];
            }

            return $row;
        }, $this->baris);
    }
}
