<?php

namespace App\Domain\Kalender;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\Rule;

class Agenda extends Model
{
    use SoftDeletes;

    public const WARNA = [
        'perkuliahan' => '#1F6B4A', 'ujian' => '#B4670B', 'libur' => '#9A3928',
        'registrasi' => '#176988', 'yudisium' => '#6E509D', 'wisuda' => '#987216',
        'sumpah_profesi' => '#09786D', 'spmb' => '#325EAC', 'lainnya' => '#53655C',
    ];

    protected $table = 'kalender_akademik';

    protected $guarded = ['id'];

    /** @return array<string, mixed> */
    public static function aturan(): array
    {
        return [
            'judul' => 'required|string|max:200',
            'jenis' => ['required', Rule::in(array_keys(self::WARNA))],
            'mulai' => 'required|date_format:Y-m-d',
            'selesai' => 'required|date_format:Y-m-d|after_or_equal:mulai',
            'warna' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/D'],
            'prodi_kode' => 'nullable|string|max:50|exists:prodi,kode',
            'memblokir_layanan' => 'sometimes|boolean',
        ];
    }

    public function dapatDiubah(): bool
    {
        return ! $this->exists || in_array($this->sumber, ['manual', 'impor'], true);
    }

    public function scopeUntukProdi(Builder $query, ?string $kode): Builder
    {
        if (blank($kode)) {
            return $query;
        }

        return $query->where(function (Builder $cakupan) use ($kode): void {
            $cakupan->whereNull('prodi_kode')->orWhere('prodi_kode', $kode);
        });
    }

    public static function libur(string $tanggal): bool
    {
        return static::where('memblokir_layanan', true)
            ->where('mulai', '<=', $tanggal)->where('selesai', '>=', $tanggal)->exists();
    }
}
