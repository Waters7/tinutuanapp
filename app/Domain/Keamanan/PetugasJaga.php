<?php

namespace App\Domain\Keamanan;

use App\Domain\Integrasi\TautanWhatsapp;
use App\Domain\Master\PosJaga;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class PetugasJaga extends Model
{
    protected $table = 'petugas_jaga';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'terakhir_masuk' => 'datetime'];
    }

    public function pos(): BelongsTo
    {
        return $this->belongsTo(PosJaga::class, 'pos_jaga_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return Collection<int, string> */
    public static function namaDi(int $pos): Collection
    {
        return self::where('pos_jaga_id', $pos)->where('aktif', true)->orderBy('id')->pluck('nama');
    }

    /** Nomor HP menjadi tanda pengenal saat masuk, sehingga nomor yang dipakai dua petugas tidak mengenali siapa pun. */
    public static function dariNomor(string $hp): ?self
    {
        $cocok = self::pemilik($hp);

        return $cocok->count() === 1 ? $cocok->first() : null;
    }

    /** @return Collection<int, self> petugas aktif dengan nomor itu, bagaimanapun cara penulisannya */
    public static function pemilik(string $hp): Collection
    {
        $wa = app(TautanWhatsapp::class);
        $nomor = $wa->normalisasi($hp);

        return $nomor ? self::where('aktif', true)->whereNotNull('no_wa')->get()->filter(fn (self $satu): bool => $wa->normalisasi($satu->no_wa) === $nomor)->values() : collect();
    }

    /** Pos yang QR-nya dipindai saat masuk, atau pos tempat petugas itu terdaftar. */
    public static function posSekarang(User $user): ?PosJaga
    {
        $id = session('security.pos') ?? self::where('user_id', $user->id)->where('aktif', true)->value('pos_jaga_id');

        return $id ? PosJaga::where('aktif', true)->find($id) : null;
    }

    /** Akun yang perannya sudah diubah super admin tidak lagi mengikuti daftar petugas. */
    public function akunSecurity(): ?User
    {
        return $this->user?->hasRole(AkunPetugas::PERAN) ? $this->user : null;
    }

    /** @return array{0: string, 1: string} keterangan dan warna label */
    public function keadaanAkun(): array
    {
        return match (true) {
            $this->user && ! $this->user->aktif => ['Akun nonaktif', 'merah'],
            $this->terakhir_masuk !== null => ['Masuk '.$this->terakhir_masuk->tz('Asia/Makassar')->locale('id')->translatedFormat('j M H.i'), ''],
            $this->no_wa === null => ['Nomor HP kosong', 'merah'],
            default => ['Belum pernah masuk', 'kuning'],
        };
    }
}
