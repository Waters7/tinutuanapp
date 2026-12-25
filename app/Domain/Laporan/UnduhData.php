<?php

namespace App\Domain\Laporan;

use App\Domain\Kunjungan\Ekspor;
use Carbon\CarbonImmutable;
use Closure;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UnduhData
{
    public const BATAS = 5000;

    /**
     * Ambil data dengan limit(BATAS + 1) agar kelebihan baris terdeteksi, bukan terpotong diam-diam.
     *
     * @param  list<string>  $kepala
     * @param  Closure(mixed): list<string|int|float|null>  $baris
     */
    public static function xlsx(string $nama, array $kepala, Collection $data, Closure $baris): BinaryFileResponse
    {
        if ($data->count() > self::BATAS) {
            throw ValidationException::withMessages(['format' => 'Data lebih dari '.number_format(self::BATAS, 0, ',', '.').' baris. Persempit saringan sebelum mengunduh.']);
        }
        audit('data.unduh', ['modul' => $nama, 'jumlah' => $data->count()]);

        return Excel::download(
            new Ekspor([$kepala, ...$data->map($baris)->values()->all()]),
            $nama.'-'.now('Asia/Makassar')->format('Ymd-Hi').'.xlsx',
        );
    }

    public static function waktu(DateTimeInterface|string|null $utc): ?string
    {
        return $utc ? CarbonImmutable::parse($utc, 'UTC')->setTimezone('Asia/Makassar')->format('Y-m-d H:i') : null;
    }

    public static function label(?string $nilai): ?string
    {
        return $nilai === null ? null : ucfirst(str_replace('_', ' ', $nilai));
    }
}
