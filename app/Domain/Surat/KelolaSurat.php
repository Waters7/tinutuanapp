<?php

namespace App\Domain\Surat;

use App\Domain\Layanan\FormLayanan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KelolaSurat
{
    public function index(Request $request): View
    {
        $request->validate(['q' => 'nullable|string|max:255', 'tanggal' => 'nullable|date_format:Y-m-d',
            'jenis' => 'nullable|in:masuk,keluar', 'disposisi' => 'nullable|in:belum,baru,diproses,selesai',
            'unit' => 'nullable|integer|exists:unit_kerja,id']);
        $masuk = $request->query('jenis') !== 'keluar';
        $data = $masuk ? SuratMasuk::with('disposisi') : SuratKeluar::query();
        if ($masuk && $request->disposisi === 'belum') {
            $data->doesntHave('disposisi');
        } elseif ($masuk && $request->anyFilled(['disposisi', 'unit'])) {
            $data->whereHas('disposisi', function (Builder $q) use ($request): void {
                if ($request->filled('disposisi')) {
                    $q->where('status', $request->disposisi);
                }
                if ($request->filled('unit')) {
                    $q->where('ke_unit_id', $request->unit);
                }
            });
        }
        if ($request->filled('q')) {
            $data->where(function (Builder $q) use ($request, $masuk): void {
                $term = '%'.$request->q.'%';
                $q->where('nomor_surat', 'like', $term)->orWhere('perihal', 'like', $term)
                    ->orWhere($masuk ? 'asal' : 'tujuan', 'like', $term);
                if ($masuk) {
                    $q->orWhere('nomor_agenda', 'like', $term);
                } else {
                    $q->orWhere('kode_klasifikasi', 'like', $term)->orWhere('penandatangan', 'like', $term);
                }
            });
        }
        if ($request->filled('tanggal')) {
            $data->where(function (Builder $q) use ($request, $masuk): void {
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

    public function baru(FormLayanan $request): RedirectResponse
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

    public function disposisi(FormLayanan $request, SuratMasuk $surat): RedirectResponse
    {
        DB::transaction(function () use ($surat, $request): void {
            $agenda = SuratMasuk::lockForUpdate()->findOrFail($surat->id);
            if ($agenda->disposisi()->where('ke_unit_id', $request->ke_unit_id)->where('status', '!=', 'selesai')->exists()) {
                throw ValidationException::withMessages(['ke_unit_id' => 'Unit ini masih memiliki disposisi aktif untuk surat tersebut.']);
            }
            $agenda->disposisi()->create($request->validated());
        });

        return back()->with('success', 'Disposisi dicatat.');
    }

    public function tahap(FormLayanan $request, SuratMasuk $surat, int $id): RedirectResponse
    {
        DB::transaction(function () use ($surat, $request, $id): void {
            $agenda = SuratMasuk::lockForUpdate()->findOrFail($surat->id);
            $disposisi = $agenda->disposisi()->lockForUpdate()->findOrFail($id);
            if ($disposisi->status !== $request->status) {
                throw ValidationException::withMessages(['status' => 'Status disposisi telah berubah. Periksa kembali sebelum melanjutkan.']);
            }
            $disposisi->update(['status' => $request->status === 'baru' ? 'diproses' : 'selesai']);
        });

        return back()->with('success', 'Status disposisi diperbarui.');
    }
}
