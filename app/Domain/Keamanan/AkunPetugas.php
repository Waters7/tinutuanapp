<?php

namespace App\Domain\Keamanan;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Akun masuk petugas security. Kata sandi awal hanya tercetak pada slip dan wajib diganti saat pertama masuk. */
final class AkunPetugas
{
    public const PERAN = 'security';

    /** Tanpa huruf dan angka yang mirip, supaya tidak salah saat disalin dari kertas. */
    private const HURUF = 'abcdefghjkmnpqrstuvwxyz23456789';

    /** Membuat akun bagi petugas aktif yang belum memilikinya. Kata sandinya belum diketahui siapa pun sampai slip dibuat. */
    public static function buat(?int $petugas = null): int
    {
        return DB::transaction(function () use ($petugas): int {
            $petugas = PetugasJaga::where('aktif', true)->whereNull('user_id')->when($petugas !== null, fn (Builder $query): Builder => $query->whereKey($petugas))
                ->orderBy('id')->lockForUpdate()->get();
            foreach ($petugas as $satu) {
                $nama = self::namaPengguna($satu->nama);
                $akun = User::create([
                    'name' => $satu->nama, 'username' => $nama, 'email' => $nama.'@tinutuan.local', 'password' => self::sandi(), 'aktif' => true,
                ]);
                $akun->syncRoles(self::PERAN);
                $satu->update(['user_id' => $akun->id]);
            }

            return $petugas->count();
        });
    }

    /**
     * Mengganti kata sandi awal semua akun yang belum pernah dipakai, atau satu petugas yang dipilih.
     *
     * @return list<array{nama: string, pos: string, akun: string, sandi: string}>
     */
    public static function slip(?int $petugas = null): array
    {
        return DB::transaction(fn (): array => PetugasJaga::with(['pos', 'user'])->where('aktif', true)
            ->when($petugas !== null, fn (Builder $query): Builder => $query->whereKey($petugas))
            ->whereHas('user', fn (Builder $akun): Builder => $akun->where('aktif', true)->role(self::PERAN)
                ->when($petugas === null, fn (Builder $query): Builder => $query->whereNull('sandi_diganti_pada')))
            ->orderBy('pos_jaga_id')->orderBy('id')->get()
            ->map(function (PetugasJaga $satu): array {
                $sandi = self::sandi();
                $satu->user->update(['password' => $sandi]);

                return ['nama' => $satu->nama, 'pos' => $satu->pos->nama, 'akun' => $satu->user->username, 'sandi' => $sandi];
            })->values()->all());
    }

    private static function namaPengguna(string $nama): string
    {
        $dasar = str_pad(Str::limit(Str::slug($nama, '.'), 40, ''), 3, '0');
        for ($urutan = 1, $hasil = $dasar; User::where('username', $hasil)->orWhere('email', $hasil.'@tinutuan.local')->exists();) {
            $hasil = $dasar.++$urutan;
        }

        return $hasil;
    }

    private static function sandi(): string
    {
        $huruf = '';
        for ($i = 0; $i < 12; $i++) {
            $huruf .= self::HURUF[random_int(0, strlen(self::HURUF) - 1)];
        }

        return implode('-', str_split($huruf, 4));
    }
}
