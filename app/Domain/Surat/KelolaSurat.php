<?php

namespace App\Domain\Surat;

use App\Domain\Laporan\UnduhData;
use App\Domain\Layanan\FormLayanan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KelolaSurat
{
    public function index(Request $request): View|BinaryFileResponse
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
        $unit = DB::table('unit_kerja')->orderBy('nama')->pluck('nama', 'id');
        if ($request->query('format') === 'xlsx') {
            $isi = $data->latest('id')->limit(UnduhData::BATAS + 1)->get();

            return $masuk
                ? UnduhData::xlsx('surat-masuk', ['Nomor agenda', 'Nomor surat', 'Asal', 'Perihal', 'Tanggal surat', 'Tanggal terima', 'Disposisi'], $isi, fn (SuratMasuk $s): array => [
                    $s->nomor_agenda, $s->nomor_surat, $s->asal, $s->perihal, $s->tanggal_surat, $s->tanggal_terima,
                    $s->disposisi->map(fn (Disposisi $d): string => ($unit[$d->ke_unit_id] ?? '—').' ('.$d->status.')')->implode('; '),
                ])
                : UnduhData::xlsx('surat-keluar', ['Nomor surat', 'Klasifikasi', 'Tujuan', 'Perihal', 'Penandatangan', 'Tanggal surat'], $isi, fn (SuratKeluar $s): array => [
                    $s->nomor_surat, $s->kode_klasifikasi, $s->tujuan, $s->perihal, $s->penandatangan, $s->tanggal_surat,
                ]);
        }
        $daftar = $data->latest('id')->paginate(30)->withQueryString();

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

    /** Nomor agenda dan nomor surat keluar tetap. Berkas lama dicatat di audit bila diganti. */
    public function ubah(FormLayanan $request, int $id): RedirectResponse
    {
        $data = $request->safe()->except('file');
        if ($request->hasFile('file')) {
            $data['file_path'] = unggah($request->file('file'), 'surat');
        }
        DB::transaction(function () use ($request, $id, $data): void {
            $model = $request->routeIs('surat.masuk.ubah') ? new SuratMasuk : new SuratKeluar;
            $surat = $model->newQuery()->lockForUpdate()->findOrFail($id);
            $berkasLama = isset($data['file_path']) ? $surat->file_path : null;
            $surat->update($data);
            audit($surat->getTable().'.ubah', ['id' => $surat->id] + array_filter(['berkas_lama' => $berkasLama]));
        });

        return back()->with('success', 'Data surat diperbarui.');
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
