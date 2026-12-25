<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LupaSandiController extends Controller
{
    /** Jawaban salah per akun sebelum pemulihan ditutup selama sehari. */
    private const BATAS = 5;

    /** Hash acak yang tidak cocok dengan jawaban apa pun, agar lama proses akun yang tidak ada tetap sama. */
    private const HASH_KOSONG = '$2y$12$x5b4JP06NMAgKs.j3e4vduD1NLmRG4ndQ7p9yawLkXksftkYa.m/O';

    public function form(Request $request): View|RedirectResponse
    {
        $akun = $request->session()->get('pulihkan');

        return view('akses.lupa-sandi', ['pertanyaan' => $akun ? $this->pertanyaan($akun) : null]);
    }

    public function akun(Request $request): RedirectResponse
    {
        $data = $request->validate(['akun' => 'required|string|max:255'], attributes: ['akun' => 'Nama pengguna atau email']);
        $request->session()->put('pulihkan', mb_strtolower(trim($data['akun'])));

        return to_route('sandi.lupa');
    }

    public function batal(Request $request): RedirectResponse
    {
        $request->session()->forget('pulihkan');

        return to_route('sandi.lupa');
    }

    public function ganti(Request $request): RedirectResponse
    {
        $akun = $request->session()->get('pulihkan');
        if (! $akun) {
            return to_route('sandi.lupa');
        }
        $data = $request->validate(
            ['jawaban' => 'required|string|max:100', 'sandi_baru' => 'bail|required|string|min:10|max:128|confirmed'],
            ['sandi_baru.confirmed' => 'Pengulangan kata sandi baru tidak sama.'],
            ['jawaban' => 'Jawaban', 'sandi_baru' => 'Kata sandi baru'],
        );
        $user = User::untukMasuk($akun);
        $kunci = 'pulihkan:'.($user?->id ?? hash('sha256', $akun));
        if (RateLimiter::tooManyAttempts($kunci, self::BATAS)) {
            throw ValidationException::withMessages(['jawaban' => 'Terlalu banyak jawaban salah. Coba lagi besok atau minta super admin mengganti kata sandi Anda.']);
        }
        RateLimiter::hit($kunci, 86400);
        $cocok = Hash::check(User::rapikanJawaban($data['jawaban']), $user?->jawaban_keamanan ?? self::HASH_KOSONG);
        if (! $cocok || ! $user?->jawaban_keamanan || ! $user->aktif) {
            throw ValidationException::withMessages(['jawaban' => 'Jawaban tidak cocok. Bila pertanyaan keamanan belum pernah diisi, minta super admin mengganti kata sandi Anda.']);
        }
        RateLimiter::clear($kunci);
        $request->session()->forget('pulihkan');
        $request->session()->regenerate(true);
        $user->gantiSandiSendiri($data['sandi_baru']);
        activity()->causedBy($user)->withProperties(['id' => $user->id])->log('Pulihkan kata sandi');

        return to_route('login')->with('success', 'Kata sandi diganti. Silakan masuk dengan kata sandi baru.');
    }

    /** Akun yang tidak dikenal mendapat pertanyaan tetap agar keberadaannya tidak dapat ditebak. */
    private function pertanyaan(string $akun): string
    {
        $daftar = array_keys(User::PERTANYAAN);
        $kunci = User::untukMasuk($akun)?->pertanyaan_keamanan
            ?? $daftar[hexdec(substr(hash_hmac('sha256', $akun, (string) config('app.key')), 0, 6)) % count($daftar)];

        return User::PERTANYAAN[$kunci];
    }
}
