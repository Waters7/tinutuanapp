<?php

namespace App\Domain\Paket;

use App\Domain\Integrasi\TautanWhatsapp;
use App\Domain\Keamanan\PetugasJaga;
use App\Domain\Laporan\UnduhData;
use App\Domain\Layanan\FormLayanan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KelolaPaket
{
    public function index(Request $request, TautanWhatsapp $wa): View|BinaryFileResponse
    {
        $request->validate(['q' => 'nullable|string|max:100', 'status' => 'nullable|in:belum_diambil,diambil,semua,lewat,hari_ini,minggu_ini']);
        $staf = $request->is('panel/*');
        $status = $request->query('status', 'belum_diambil');
        $query = Paket::leftJoin('pegawai as p', 'p.id', '=', 'paket.pemilik_pegawai_id')
            ->leftJoin('unit_kerja as u', 'u.id', '=', 'p.unit_kerja_id')
            ->select('paket.*', 'u.nama as unit')->selectRaw('coalesce(paket.no_hp, p.no_wa) as nomor_wa')->latest('tiba_pada');
        if (! $staf) {
            $query->where('pemilik_pegawai_id', $request->user()->saringanPegawai());
        }
        $hari = now('Asia/Makassar')->startOfDay()->toImmutable();
        $menunggu = (clone $query)->where('status', StatusPaket::BelumDiambil->value);
        $lewat = (clone $menunggu)->where('tiba_pada', '<', now()->subDays(3));
        $filter = [
            'belum_diambil' => $menunggu,
            'hari_ini' => (clone $query)->where('tiba_pada', '>=', $hari->utc())->where('tiba_pada', '<', $hari->addDay()->utc()),
            'lewat' => $lewat,
            'minggu_ini' => (clone $query)->where('diambil_pada', '>=', $hari->startOfWeek()->utc())->where('diambil_pada', '<', $hari->startOfWeek()->addWeek()->utc()),
        ];
        $statistik = array_map(fn (Builder $paket): int => $paket->count(), $filter);
        $antrian = $staf ? (clone $lewat)->reorder('tiba_pada')->get()
            ->filter(fn (Paket $paket): bool => $wa->normalisasi($paket->nomor_wa) !== null)
            ->map(fn (Paket $paket): array => ['url' => route('paket.ingatkan', $paket->id), 'nama' => $paket->nama_penerima, 'kode' => $paket->kode])->values() : collect();
        if ($status === 'diambil') {
            $query->where('status', StatusPaket::Diambil->value);
        } else {
            $query = $filter[$status] ?? $query;
        }
        if ($request->filled('q')) {
            $cari = '%'.$request->q.'%';
            $query->where(fn (Builder $q) => $q->whereLike('paket.kode', $cari)->orWhereLike('resi', $cari)
                ->orWhereLike('kurir', $cari)->orWhereLike('nama_penerima', $cari)->orWhereLike('no_hp', $cari)->orWhereLike('diambil_oleh', $cari)->orWhereLike('lokasi', $cari)->orWhereLike('diterima_oleh', $cari));
        }
        if ($request->query('format') === 'xlsx') {
            return UnduhData::xlsx('paket', ['Kode', 'Milik', 'Nomor HP', 'Unit', 'Lokasi', 'Diterima oleh', 'Nama petugas', 'Tiba (WITA)', 'Status', 'Diambil oleh', 'Diambil (WITA)'],
                $query->limit(UnduhData::BATAS + 1)->get(), fn (Paket $p): array => [
                    $p->kode, $p->nama_penerima, $p->nomor_wa, $p->unit, $p->lokasi, Paket::PENERIMA[$p->diterima_sebagai] ?? null, $p->diterima_oleh, UnduhData::waktu($p->tiba_pada),
                    UnduhData::label($p->status), $p->diambil_oleh, UnduhData::waktu($p->diambil_pada),
                ]);
        }
        $daftar = $query->paginate(25)->withQueryString();

        return view('layanan.paket', compact('staf', 'wa', 'daftar', 'status', 'antrian', 'statistik'));
    }

    public function ingatkan(int $id): RedirectResponse
    {
        $paket = Paket::findOrFail($id);
        abort_unless($paket->lewatTigaHari(), 409, 'Paket belum melewati tiga hari atau sudah diambil.');
        $url = whatsapp('pengingat', $id, $paket->nomor(), $paket->isiPesan());
        abort_unless($url, 409, 'Periksa kembali nomor HP penerima.');

        return redirect($url);
    }

    /** Formulir tanpa login. Nama pegawai dan daftar paket tidak ditampilkan di sini. */
    public function publik(): View
    {
        return view('layanan.terima-paket', ['staf' => false, 'pegawai' => collect(), 'nomor' => collect(), 'hariIni' => collect(), 'petugas' => [], 'sendiri' => [],
            'baru' => session('paket_baru') ? Paket::find(session('paket_baru')) : null]);
    }

    public function terima(Request $request, TautanWhatsapp $wa): View
    {
        $staf = true;
        $petugas = [
            'security' => PetugasJaga::where('aktif', true)->orderBy('nama')->distinct()->pluck('nama'),
            'resepsionis' => User::role('resepsionis')->where('aktif', true)->orderBy('name')->pluck('name'),
        ];
        $peran = collect(array_keys(Paket::PENERIMA))->first(fn (string $nama): bool => $request->user()->hasRole($nama));
        $sendiri = $peran ? ['diterima_sebagai' => $peran, 'diterima_oleh' => $request->user()->name] : [];
        $pegawai = DB::table('pegawai as p')->leftJoin('unit_kerja as u', 'u.id', '=', 'p.unit_kerja_id')
            ->where('p.aktif', true)->orderBy('p.nama')->get(['p.nama', 'p.no_wa', 'u.nama as unit']);
        $nomor = $pegawai->groupBy(fn (object $p): string => mb_strtolower($p->nama))
            ->filter(fn (Collection $senama): bool => $senama->count() === 1)
            ->map(fn (Collection $senama): ?string => $wa->samar($senama->first()->no_wa))->filter();
        $hari = now('Asia/Makassar')->startOfDay()->utc();
        $hariIni = Paket::where('tiba_pada', '>=', $hari)->latest('tiba_pada')->latest('id')->limit(8)->get();
        $baru = session('paket_baru') ? Paket::find(session('paket_baru')) : null;

        return view('layanan.terima-paket', compact('staf', 'pegawai', 'nomor', 'hariIni', 'baru', 'petugas', 'sendiri'));
    }

    public function baru(FormLayanan $request, TautanWhatsapp $wa): RedirectResponse
    {
        $data = $this->penerima($request, $wa) + $request->safe()->only(['lokasi', 'diterima_sebagai', 'diterima_oleh']);
        $data['foto_path'] = unggah($request->file('foto'), 'paket');
        $paket = DB::transaction(fn () => Paket::create($data + ['kode' => nomor('paket'), 'tiba_pada' => now()]));

        return redirect()->route($request->routeIs('paket.publik.baru') ? 'paket.publik' : 'paket.terima')
            ->withInput($request->safe()->only(['lokasi', 'diterima_sebagai', 'diterima_oleh']))->with('success', 'Paket '.$paket->kode.' tercatat.')->with('paket_baru', $paket->id);
    }

    /**
     * Paket muncul di halaman Paket saya bila nomornya cocok dengan satu pegawai aktif.
     * Nama hanya dipakai bila nomor dikosongkan atau pegawai itu belum punya nomor.
     *
     * @return array{nama_penerima: string, no_hp: ?string, pemilik_pegawai_id: ?int}
     */
    private function penerima(FormLayanan $request, TautanWhatsapp $wa): array
    {
        $nama = trim($request->validated('nama'));
        $nomor = $wa->normalisasi($request->validated('no_hp'));
        $pegawai = DB::table('pegawai')->where('aktif', true)->get(['id', 'nama', 'no_wa']);
        $senama = $pegawai->filter(fn (object $p): bool => mb_strtolower($p->nama) === mb_strtolower($nama));
        $cocok = $nomor ? $pegawai->filter(fn (object $p): bool => $wa->normalisasi($p->no_wa) === $nomor) : $senama;
        if ($nomor && $cocok->isEmpty() && $senama->count() === 1 && ! $wa->normalisasi($senama->first()->no_wa)) {
            $cocok = $senama;
        }
        $pemilik = $cocok->count() === 1 ? $cocok->first() : null;
        if (! $nomor && ! $wa->normalisasi($pemilik?->no_wa)) {
            throw ValidationException::withMessages(['no_hp' => 'Isi nomor HP penerima. Nomornya belum ada di data pegawai.']);
        }

        return ['nama_penerima' => $nama, 'no_hp' => $nomor ? '0'.substr($nomor, 2) : null, 'pemilik_pegawai_id' => $pemilik?->id];
    }

    public function koreksi(FormLayanan $request, TautanWhatsapp $wa, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $wa, $id): void {
            $item = Paket::lockForUpdate()->findOrFail($id);
            abort_if($item->status === StatusPaket::Diambil->value, 409, 'Paket sudah diserahkan.');
            $nomorLama = $wa->normalisasi($item->nomor());
            $item->fill($this->penerima($request, $wa) + array_filter($request->safe()->only('lokasi')));
            if ($wa->normalisasi($item->nomor()) !== $nomorLama) {
                $item->fill(['wa_dikirim_pada' => null, 'wa_pengingat_terakhir' => null]);
            }
            $item->save();
            audit('paket.koreksi', ['id' => $item->id]);
        });

        return back()->with('success', 'Data paket diperbaiki. Kabari penerima bila nomornya berubah.');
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
