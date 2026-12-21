<?php

namespace App\Domain\Kalender;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Agenda extends Model
{
    use SoftDeletes;

    public const JENIS = ['perkuliahan', 'ujian', 'libur', 'registrasi', 'yudisium', 'wisuda', 'sumpah_profesi', 'spmb', 'lainnya'];

    protected $table = 'kalender_akademik';

    protected $guarded = ['id'];

    public static function libur(string $tanggal): bool
    {
        return static::where('memblokir_layanan', true)
            ->where('mulai', '<=', $tanggal)->where('selesai', '>=', $tanggal)->exists();
    }
}
