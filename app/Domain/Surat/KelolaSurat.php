<?php

namespace App\Domain\Surat;

use App\Domain\Layanan\FormLayanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KelolaSurat
{
    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:255', 'tanggal' => 'nullable|date_format:Y-m-d']);
        $masuk = $request->query('jenis') !== 'keluar';
        $data = $masuk ? SuratMasuk::with('disposisi') : SuratKeluar::query();
        if ($request->filled('q')) {
            $data->where(function ($q) use ($request, $masuk) {
                $term = '%'.$request->q.'%';
                $q->where('nomor_surat', 'like', $term)->orWhere('perihal', 'like', $term)
                    ->orWhere($masuk ? 'asal' : 'tujuan', 'like', $term);
                if ($masuk) {
                    $q->orWhere('nomor_agenda', 'like', $term);
                }
            });
        }
        if ($request->filled('tanggal')) {
            $data->where(function ($q) use ($request, $masuk) {
                $q->where('tanggal_surat', $request->tanggal);
                if ($masuk) {
                    $q->orWhere('tanggal_terima', $request->tanggal);
                }
            });
        }
        $daftar = $data->latest('id')->paginate(30)->withQueryString();
        $unit = DB::table('unit_kerja')->orderBy('nama')->pluck('nama', 'id');

        return view('layanan.surat', compact('daftar', 'masuk', 'unit'));
    }

    public function baru(FormLayanan $request)
    {
        $data = $request->safe()->except('file');
        if ($request->hasFile('file')) {
            $data['file_path'] = unggah($request->file('file'), 'surat');
        }
        $surat = DB::transaction(fn () => $request->routeIs('surat.masuk')
            ? SuratMasuk::create($data + ['nomor_agenda' => nomor('surat_masuk')])
            : SuratKeluar::create($data + ['nomor_surat' => nomor('surat_keluar', $data['kode_klasifikasi'])]));

        return back()->with('success', 'Nomor tercatat '.($surat->nomor_agenda ?? $surat->nomor_surat));
    }

    public function disposisi(FormLayanan $request, SuratMasuk $surat)
    {
        $surat->disposisi()->create($request->validated());

        return back()->with('success', 'Disposisi dicatat.');
    }
}
