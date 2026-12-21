<?php

namespace App\Domain\Paket;

use App\Domain\Layanan\FormLayanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KelolaPaket
{
    public function index(Request $request)
    {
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
        $lewat = (clone $menunggu)->where('tiba_pada', '<', now()->subDays(3))->get();
        $statistik = ['Belum diambil' => $menunggu->count(), 'Tiba hari ini' => (clone $query)->where('tiba_pada', '>=', $hari->copy()->utc())->count(),
            'Lewat 3 hari' => $lewat->count(), 'Diambil minggu ini' => (clone $query)->where('diambil_pada', '>=', $hari->startOfWeek()->utc())->count()];
        if (in_array($status, ['belum_diambil', 'diambil'], true)) {
            $query->where('status', $status);
        }
        $daftar = $query->paginate(25)->withQueryString();
        $pegawai = $staf ? DB::table('pegawai')->where('aktif', true)->orderBy('nama')->get(['id', 'nama', 'nip']) : [];

        return view('layanan.paket', compact('staf', 'pegawai', 'daftar', 'status', 'lewat', 'statistik'));
    }

    public function baru(FormLayanan $request)
    {
        $data = $request->safe()->only(['kurir', 'resi', 'pemilik_pegawai_id']);
        $data['foto_path'] = unggah($request->file('foto'), 'paket');
        $paket = DB::transaction(fn () => Paket::create($data + ['kode' => nomor('paket'), 'tiba_pada' => now()]));
        $response = redirect('/panel/paket')->with('success', 'Paket '.$paket->kode.' tercatat.');
        if ($request->boolean('kirim')) {
            $pemilik = DB::table('pegawai')->find($paket->pemilik_pegawai_id);
            $response->with('buka_wa', whatsapp('paket', $paket->id, $pemilik->no_wa, ['nama' => $pemilik->nama] + $paket->only('kurir', 'resi', 'kode')));
        }

        return $response;
    }

    public function serah(FormLayanan $request, int $id)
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
