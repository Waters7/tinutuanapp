<?php

namespace App\Domain\Paket;

use App\Domain\Integrasi\TautanWhatsapp;
use App\Domain\Layanan\FormLayanan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KelolaPaket
{
    public function index(Request $request, TautanWhatsapp $wa): View
    {
        $request->validate(['q' => 'nullable|string|max:100', 'status' => 'nullable|in:belum_diambil,diambil,semua,lewat']);
        $staf = $request->is('panel/*');
        $status = $request->query('status', 'belum_diambil');
        $query = Paket::join('pegawai as p', 'p.id', '=', 'paket.pemilik_pegawai_id')
            ->leftJoin('unit_kerja as u', 'u.id', '=', 'p.unit_kerja_id')
            ->select('paket.*', 'p.nama', 'p.no_wa', 'u.nama as unit')->latest('tiba_pada');
        if (! $staf) {
            abort_unless($request->user()->pegawai_id, 403);
            $query->where('pemilik_pegawai_id', $request->user()->pegawai_id);
        }
        $hari = now('Asia/Makassar')->startOfDay();
        $menunggu = (clone $query)->where('status', StatusPaket::BelumDiambil->value);
        $lewat = (clone $menunggu)->where('tiba_pada', '<', now()->subDays(3));
        $statistik = ['Belum diambil' => $menunggu->count(), 'Tiba hari ini' => (clone $query)->where('tiba_pada', '>=', $hari->copy()->utc())->count(),
            'Lewat 3 hari' => $lewat->count(), 'Diambil minggu ini' => (clone $query)->where('diambil_pada', '>=', $hari->startOfWeek()->utc())->count()];
        $antrian = $staf ? (clone $lewat)->reorder('tiba_pada')->select('paket.id', 'paket.kode', 'p.no_wa', 'p.nama')->get()
            ->filter(fn (Paket $paket): bool => $wa->normalisasi($paket->no_wa) !== null)
            ->map(fn (Paket $paket): array => ['url' => route('paket.ingatkan', $paket->id), 'nama' => $paket->nama, 'kode' => $paket->kode])->values() : collect();
        if ($status === 'lewat') {
            $query = $lewat;
        } elseif (in_array($status, ['belum_diambil', 'diambil'], true)) {
            $query->where('status', $status);
        }
        if ($request->filled('q')) {
            $cari = '%'.$request->q.'%';
            $query->where(fn (Builder $q) => $q->whereLike('paket.kode', $cari)->orWhereLike('resi', $cari)
                ->orWhereLike('kurir', $cari)->orWhereLike('p.nama', $cari)->orWhereLike('diambil_oleh', $cari));
        }
        $daftar = $query->paginate(25)->withQueryString();
        $pegawai = $staf ? DB::table('pegawai')->where('aktif', true)->orderBy('nama')->get(['id', 'nama', 'nip']) : [];

        return view('layanan.paket', compact('staf', 'pegawai', 'daftar', 'status', 'antrian', 'statistik'));
    }

    public function ingatkan(int $id): RedirectResponse
    {
        $paket = Paket::findOrFail($id);
        abort_unless($paket->lewatTigaHari(), 409, 'Paket belum melewati tiga hari atau sudah diambil.');
        $pemilik = DB::table('pegawai')->find($paket->pemilik_pegawai_id);
        $url = whatsapp('pengingat', $id, $pemilik->no_wa, ['nama' => $pemilik->nama] + $paket->only('kurir', 'resi', 'kode'));
        abort_unless($url, 409, 'Periksa kembali nomor WhatsApp pemilik.');

        return redirect($url);
    }

    public function baru(FormLayanan $request): RedirectResponse
    {
        $data = $request->safe()->only(['kurir', 'resi', 'pemilik_pegawai_id']);
        $data['foto_path'] = unggah($request->file('foto'), 'paket');
        $paket = DB::transaction(fn () => Paket::create($data + ['kode' => nomor('paket'), 'tiba_pada' => now()]));
        $response = redirect()->route('paket.panel')->with('success', 'Paket '.$paket->kode.' tercatat.');
        if ($request->boolean('kirim')) {
            $pemilik = DB::table('pegawai')->find($paket->pemilik_pegawai_id);
            $url = whatsapp('paket', $paket->id, $pemilik->no_wa, ['nama' => $pemilik->nama] + $paket->only('kurir', 'resi', 'kode'));
            if (! $url) {
                return $response->with('success', 'Paket '.$paket->kode.' tercatat. Periksa nomor WhatsApp pemilik sebelum mengirim pemberitahuan.');
            }
            $response->with('buka_wa', $url);
        }

        return $response;
    }

    public function serah(FormLayanan $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id) {
            $item = Paket::lockForUpdate()->findOrFail($id);
            abort_if($item->status === StatusPaket::Diambil->value, 409);
            $item->update(['status' => StatusPaket::Diambil->value, 'diambil_oleh' => $request->diambil_oleh,
                'diambil_pada' => now(), 'foto_serah_path' => unggah($request->file('foto_serah'), 'paket')]);
        });

        return back()->with('success', 'Serah terima sudah tercatat.');
    }
}
