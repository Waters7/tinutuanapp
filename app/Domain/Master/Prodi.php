<?php

namespace App\Domain\Master;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Prodi extends Model
{
    protected $table = 'prodi';

    protected $guarded = ['id'];

    protected $hidden = ['pin_hash', 'token_hash'];

    /**
     * Kode prodi resmi untuk nama yang ditulis dengan gaya lain, misalnya "D-III Gizi" untuk "Program Studi Gizi Program
     * Diploma Tiga". Kelas RPL hanya dipilih bila disebut, atau bila prodinya memang hanya memiliki kelas itu.
     */
    public static function kodeUntuk(?string $nama): ?string
    {
        if (blank($nama)) {
            return null;
        }
        $rpl = fn (string $prodi): bool => Str::contains($prodi, ['rpl', 'alih jenjang'], ignoreCase: true);

        return self::orderBy('kode')->get(['kode', 'nama'])
            ->filter(fn (self $prodi): bool => self::sebutan($prodi->nama) === self::sebutan($nama))
            ->sortBy(fn (self $prodi): bool => $rpl($prodi->nama) !== $rpl($nama))->first()?->kode;
    }

    /** Jenjang dan nama pokoknya saja. SIAKAD menulis D-IV Keperawatan sebagai "D-IV Keperawatan + Profesi Ners". */
    private static function sebutan(string $nama): string
    {
        $nama = Str::of($nama)->lower()->before('+');
        $jenjang = match (true) {
            $nama->isMatch('/\bd-?(iii|3)\b|\bdiploma tiga\b/') => 'd3',
            $nama->isMatch('/\bd-?(iv|4)\b|\bsarjana terapan\b/') => 'd4',
            $nama->isMatch('/\bprofesi\b/') => 'profesi',
            default => '',
        };
        $pokok = $nama->replaceMatches('/\bd-?(iii|iv|3|4)\b|\b(program|studi|diploma|tiga|sarjana|terapan|pendidikan|profesi|rpl|alih|jenjang)\b|[^a-z ]/', ' ')->squish();

        return trim($jenjang.' '.$pokok);
    }
}
