<?php

namespace App\Http\Controllers;

use App\Http\Requests\GantiSandiRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AkunController extends Controller
{
    public function index(Request $request): View
    {
        $pengguna = $request->user()->load('pegawai.unitKerja');
        $lewatQr = $request->session()->has('security');

        return view('akses.akun', ['pengguna' => $pengguna, 'lewatQr' => $lewatQr, 'belum' => $pengguna->belumLengkap($lewatQr)]);
    }

    public function sandi(GantiSandiRequest $request): RedirectResponse
    {
        $request->session()->regenerate(true);
        $request->user()->gantiSandiSendiri($request->validated('sandi_baru'));
        audit('Ganti kata sandi', ['id' => $request->user()->id]);

        return $this->lanjut($request, 'Kata sandi diganti. Sesi di perangkat lain sudah dikeluarkan.');
    }

    public function pertanyaan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pertanyaan' => ['required', Rule::in(array_keys(User::PERTANYAAN))],
            'jawaban' => 'required|string|min:3|max:100',
            'sandi_jawaban' => 'bail|required|string|max:128|current_password',
        ], ['sandi_jawaban.current_password' => 'Kata sandi saat ini tidak sesuai.'],
            ['pertanyaan' => 'Pertanyaan keamanan', 'jawaban' => 'Jawaban', 'sandi_jawaban' => 'Kata sandi saat ini']);
        $request->user()->update([
            'pertanyaan_keamanan' => $data['pertanyaan'], 'jawaban_keamanan' => Hash::make(User::rapikanJawaban($data['jawaban'])),
        ]);
        audit('Atur pertanyaan keamanan', ['id' => $request->user()->id]);

        return $this->lanjut($request, 'Pertanyaan keamanan disimpan.');
    }

    public function foto(Request $request): RedirectResponse
    {
        $request->validate(['foto' => 'required|image|mimes:jpg,jpeg,png,webp|max:10240']);
        $lama = $request->user()->foto_path;
        $request->user()->update(['foto_path' => unggah($request->file('foto'), 'pengguna')]);
        if ($lama) {
            Storage::disk('local')->delete($lama);
        }

        return $this->lanjut($request, 'Foto disimpan.');
    }

    /** Akun yang baru saja lengkap diteruskan ke halaman yang semula dibuka. */
    private function lanjut(Request $request, string $pesan): RedirectResponse
    {
        $tujuan = $request->boolean('melengkapi') && ! $request->user()->belumLengkap($request->session()->has('security')) ? redirect()->intended('/panel') : to_route('akun');

        return $tujuan->with('success', $pesan);
    }
}
