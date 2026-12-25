<?php

namespace App\Domain\Master;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class Perangkat extends Model
{
    public const KUKI = 'tinutuan_kiosk';

    public const MENIT_KODE = 30;

    protected $table = 'perangkat';

    protected $guarded = ['id'];

    protected $hidden = ['pin_hash', 'token_hash'];

    /** @return array{aktif: string} */
    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    /** Mengenali perangkat buku tamu dari kuki peramban yang sudah diaktifkan. */
    public static function kiosk(Request $request): ?self
    {
        $token = $request->cookie(self::KUKI);
        if (! is_string($token) || $token === '') {
            return null;
        }

        return self::where(['jenis' => 'kiosk', 'aktif' => true, 'token_hash' => hash('sha256', $token)])->first();
    }

    /** Membuat kode sekali pakai. Peramban yang sebelumnya terdaftar langsung kehilangan akses. */
    public function buatKode(): string
    {
        $kode = '';
        for ($i = 0; $i < 8; $i++) {
            $kode .= 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[random_int(0, 31)];
        }
        $this->token_hash = self::hashKode($kode);
        $this->save();

        return substr($kode, 0, 4).'-'.substr($kode, 4);
    }

    /** Menukar kode dengan token tetap untuk satu peramban. */
    public static function aktifkan(string $kode): ?string
    {
        $token = Str::random(64);
        $perangkat = self::where(['jenis' => 'kiosk', 'aktif' => true, 'token_hash' => self::hashKode($kode)])
            ->where('updated_at', '>=', now()->subMinutes(self::MENIT_KODE))->first();
        if (! $perangkat || ! self::whereKey($perangkat->id)->where('token_hash', $perangkat->token_hash)
            ->update(['token_hash' => hash('sha256', $token)])) {
            return null;
        }
        audit('Aktivasi perangkat buku tamu', ['perangkat_id' => $perangkat->id]);

        return $token;
    }

    public function menungguAktivasi(): bool
    {
        return str_starts_with($this->token_hash, 'kode:');
    }

    public function kodeKedaluwarsa(): bool
    {
        return $this->menungguAktivasi() && $this->updated_at->lt(now()->subMinutes(self::MENIT_KODE));
    }

    private static function hashKode(string $kode): string
    {
        return 'kode:'.hash('sha256', preg_replace('/[^A-Z0-9]/', '', strtoupper($kode)));
    }
}
