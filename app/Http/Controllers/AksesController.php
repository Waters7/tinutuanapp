<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasukRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AksesController extends Controller
{
    public function masuk(MasukRequest $r)
    {
        if (! Auth::attempt($r->validated() + ['aktif' => true])) {
            return back()->withInput($r->only('email'))->withErrors(['email' => 'Email atau kata sandi salah, atau akun tidak aktif.']);
        }
        $r->session()->regenerate();

        return redirect()->intended('/panel');
    }

    public function keluar(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/');
    }

    public function perangkat(Request $r, string $jenis)
    {
        abort_unless($jenis === 'loket', 404);
        $token = $r->validate(['token' => 'required|string|max:255'])['token'];
        $id = DB::table('perangkat')->where(['jenis' => $jenis, 'aktif' => true, 'token_hash' => hash('sha256', $token)])->value('id');
        if (! $id) {
            return back()->withErrors(['token' => 'Token tidak sesuai atau sudah nonaktif.']);
        }
        session(['perangkat.'.$jenis => $id]);

        return redirect('/panel/loket');
    }

    public function berkas(Request $r)
    {
        $path = $r->query('path');
        $folder = explode('/', $path)[0];
        $user = $r->user();
        abort_unless((int) $r->query('uid') === ($user?->id ?? 0), 403);
        $izin = match ($folder) {
            'aset' => true,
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
