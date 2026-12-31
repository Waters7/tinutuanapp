<?php

namespace App\Http\Controllers;

use App\Domain\Keamanan\MasukSecurity;
use App\Domain\Master\Perangkat;
use App\Http\Requests\MasukRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Storage;

class AksesController extends Controller
{
    /** Bahasa yang tersedia di halaman awal. Halaman lain tetap berbahasa Indonesia. */
    public const BAHASA = ['id' => 'Bahasa Indonesia', 'en' => 'English'];

    public function beranda(Request $r): View|RedirectResponse
    {
        $pilihan = $r->query('bahasa');
        if (is_string($pilihan) && isset(self::BAHASA[$pilihan])) {
            return to_route('home')->withCookie(Cookie::forever('bahasa', $pilihan));
        }
        $bahasa = $r->cookie('bahasa');
        $bahasa = is_string($bahasa) && isset(self::BAHASA[$bahasa]) ? $bahasa : 'id';
        app()->setLocale($bahasa);

        return view('akses.beranda', compact('bahasa'));
    }

    public function masuk(MasukRequest $r)
    {
        $akun = mb_strtolower(trim($r->validated('email')));
        $kolom = str_contains($akun, '@') ? 'email' : 'username';
        if (! Auth::attempt([$kolom => $akun, 'password' => $r->validated('password'), 'aktif' => true])) {
            return back()->withInput($r->only('email'))->withErrors(['email' => 'Nama pengguna, email atau kata sandi salah, atau akun tidak aktif.']);
        }
        $r->session()->regenerate();

        return redirect()->intended('/panel')->withoutCookie(MasukSecurity::KUKI);
    }

    /** Masuk cepat hanya untuk pengembangan, dari komputer yang menjalankan aplikasi ini sendiri. */
    public static function bolehMasukLokal(Request $r): bool
    {
        return app()->isLocal()
            && in_array($r->ip(), ['127.0.0.1', '::1'], true)
            && in_array($r->getHost(), ['127.0.0.1', 'localhost'], true);
    }

    public function masukLokal(Request $r): RedirectResponse
    {
        abort_unless(self::bolehMasukLokal($r), 404);
        Auth::login(User::where('email', 'admin@tinutuan.test')->where('aktif', true)->firstOrFail());
        $r->session()->regenerate();

        return redirect()->intended('/panel');
    }

    public function keluar(Request $r): RedirectResponse
    {
        $security = $r->user()->petugasKeamanan();
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return $security ? to_route('security')->with('pesan', 'Anda sudah keluar.') : redirect('/');
    }

    public function perangkat(Request $r): RedirectResponse
    {
        $token = Perangkat::aktifkan($r->validate(['kode' => 'required|string|max:20'])['kode']);
        if (! $token) {
            return back()->withErrors(['kode' => 'Kode tidak sesuai, sudah dipakai atau kedaluwarsa. Minta kode baru kepada super admin.']);
        }

        return redirect('/kiosk')->withCookie(Cookie::forever(Perangkat::KUKI, $token));
    }

    public function berkas(Request $r)
    {
        $path = $r->query('path');
        $folder = explode('/', $path)[0];
        $user = $r->user();
        abort_unless((int) $r->query('uid') === ($user?->id ?? 0), 403);
        $izin = match ($folder) {
            'aset' => true,
            'pengguna' => $user !== null,
            'pengembalian','peminjaman','pembayaran' => $user?->can('lihat peminjaman') || $user?->can('lihat pinjam'),
            'paket' => $user?->can('lihat paket') || $user?->can('lihat paket sendiri'),
            'tiket' => $user?->can('lihat tiket') || $user?->can('lihat tiket sendiri'),
            default => $user?->can('lihat '.$folder),
        };
        abort_unless($izin, 403);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
