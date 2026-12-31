<?php

namespace App\Domain\Keamanan;

use App\Domain\Master\PosJaga;
use App\Http\Requests\MasukRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\ValidationException;

/**
 * Petugas memindai QR di pos jaga, lalu menulis nomor HP yang terdaftar. QR itulah kuncinya, karena nomor HP mudah
 * diketahui orang lain. Cara ini hanya membuka akun yang perannya security saja.
 */
class MasukSecurity
{
    /** Kuki penanda supaya perangkat security kembali ke halaman masuk ini, bukan ke halaman masuk staf. */
    public const KUKI = 'masuk';

    /** Waktu mengisi nomor HP setelah QR dipindai, dalam detik. */
    private const PINDAI = 600;

    /** Batas satu kali masuk, dalam detik. Lebih panjang dari satu shift, tetapi tidak sampai hari berikutnya. */
    private const JAGA = 43200;

    public function form(Request $request): Response|RedirectResponse
    {
        $pos = $this->dipindai($request);
        if (! $pos && $request->user()) {
            $request->session()->reflash();

            return redirect('/panel');
        }

        return response()->view('akses.masuk-security', ['pos' => $pos, 'masuk' => $request->user()])->header('Cache-Control', 'no-store');
    }

    public function pindai(Request $request, PosJaga $pos, string $kunci): RedirectResponse
    {
        if (! $pos->aktif || ! hash_equals($pos->kunciQr(), $kunci)) {
            return to_route('security')->withErrors(['no_hp' => 'QR ini sudah diganti. Pindai QR terbaru di pos jaga, atau minta kepala keamanan mencetaknya lagi.']);
        }
        $request->session()->put('pindai_pos', ['pos' => $pos->id, 'kunci' => $kunci, 'sampai' => now()->timestamp + self::PINDAI]);

        return to_route('security');
    }

    public function masuk(Request $request): RedirectResponse
    {
        $data = $request->validate(['no_hp' => 'required|string|max:20'], ['no_hp.required' => 'Tulis nomor HP Anda.']);
        $pos = $this->dipindai($request);
        if (! $pos) {
            throw ValidationException::withMessages(['no_hp' => 'Waktu pindai sudah habis. Pindai QR di pos jaga sekali lagi.']);
        }
        $petugas = PetugasJaga::dariNomor($data['no_hp']);
        if ($petugas && ! $petugas->user_id) {
            AkunPetugas::buat($petugas->id);
            $petugas->refresh();
        }
        $akun = $petugas?->akunSecurity();
        if (! $akun?->aktif || $akun->getRoleNames()->all() !== [AkunPetugas::PERAN]) {
            throw ValidationException::withMessages(['no_hp' => 'Nomor HP ini belum terdaftar sebagai petugas security. Periksa nomornya, atau hubungi kepala keamanan.']);
        }
        $this->mulai($request, $akun);
        $request->session()->put('security', ['pos' => $pos->id, 'kunci' => $pos->kunciQr(), 'sampai' => now()->timestamp + self::JAGA]);
        audit('Masuk lewat QR pos', ['id' => $akun->id, 'pos' => $pos->nama]);

        return $this->dasbor();
    }

    /** Cadangan bagi kepala keamanan dan petugas yang sedang tidak berada di pos. */
    public function sandi(MasukRequest $request): RedirectResponse
    {
        $akun = User::untukMasuk($request->validated('email'));
        if (! $akun || ! Auth::validate(['id' => $akun->id, 'password' => $request->validated('password'), 'aktif' => true]) || ! $akun->petugasKeamanan()) {
            throw ValidationException::withMessages(['email' => 'Nama pengguna atau kata sandi salah, atau akun ini bukan akun security.']);
        }
        $this->mulai($request, $akun);

        return $this->dasbor();
    }

    /**
     * Sesi dari QR berakhir setelah batas waktunya, atau segera setelah QR pos itu diganti.
     *
     * @param  array{pos: int, kunci: string, sampai: int}  $sesi
     */
    public static function berlaku(array $sesi): bool
    {
        return self::pos($sesi) !== null;
    }

    private function dipindai(Request $request): ?PosJaga
    {
        return self::pos($request->session()->get('pindai_pos'));
    }

    /** @param  array{pos: int, kunci: string, sampai: int}|null  $sesi */
    private static function pos(?array $sesi): ?PosJaga
    {
        if (! $sesi || $sesi['sampai'] <= now()->timestamp) {
            return null;
        }
        $pos = PosJaga::where('aktif', true)->find($sesi['pos']);

        return $pos && hash_equals($pos->kunciQr(), $sesi['kunci']) ? $pos : null;
    }

    /** Petugas sebelumnya pada perangkat yang sama dikeluarkan lebih dulu. */
    private function mulai(Request $request, User $akun): void
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Auth::login($akun);
    }

    private function dasbor(): RedirectResponse
    {
        return redirect('/panel')->withCookie(Cookie::forever(self::KUKI, 'security'));
    }
}
