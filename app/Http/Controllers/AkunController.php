<?php

namespace App\Http\Controllers;

use App\Http\Requests\GantiSandiRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AkunController extends Controller
{
    public function index(Request $request): View
    {
        return view('akses.akun', ['pengguna' => $request->user()->load('pegawai.unitKerja')]);
    }

    public function sandi(GantiSandiRequest $request): RedirectResponse
    {
        $request->session()->regenerate(true);
        $request->user()->update(['password' => $request->validated('sandi_baru')]);
        audit('Ganti kata sandi', ['id' => $request->user()->id]);

        return to_route('akun')->with('success', 'Kata sandi diganti. Sesi di perangkat lain sudah dikeluarkan.');
    }
}
