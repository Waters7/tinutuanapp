<?php

namespace App\Domain\Kunjungan;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;

class Ekspor implements FromArray, ShouldAutoSize, WithStrictNullComparison
{
    /** @param  list<list<string|int|float|null>>  $baris */
    public function __construct(private array $baris) {}

    /** @return list<list<string|int|float|null>> */
    public function array(): array
    {
        return array_map(function (array $baris): array {
            foreach ($baris as $index => $sel) {
                if (is_string($sel) && preg_match('/^\s*[=+\-@]/u', $sel)) {
                    $baris[$index] = "'".$sel;
                }
            }

            return $baris;
        }, $this->baris);
    }
}
