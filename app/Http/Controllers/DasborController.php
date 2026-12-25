<?php

namespace App\Http\Controllers;

use App\Domain\Kalender\Agenda;
use App\Domain\Kunjungan\FormKunjungan;
use App\Domain\Kunjungan\Layanan;
use App\Domain\Laporan\RekapLayanan;
use App\Domain\Laporan\RingkasanPanel;
use App\Http\Requests\PanggilanDasborRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class DasborController
{
    public function __construct(private RingkasanPanel $panel) {}

    public function __invoke(Request $r): View
    {
        $user = $r->user();
        $hari = CarbonImmutable::now('Asia/Makassar');
        $peran = $user->namaPeran();
        $ringkas = $user->hanyaAgregat();
        $lencana = $this->panel->lencana($user);
        $kartu = [];
        $janji = $kejadian = $pinjam = $loket = $antrian = collect();
        $tunggu = $keputusan = null;
        if ($user->can('lihat kunjungan') || $ringkas) {
            $kartu[] = $this->kunjungan($hari, $ringkas);
        }
        if ($ringkas) {
            $kartu[] = $this->antreanPimpinan($hari);
        } elseif ($user->canAny(['lihat loket', 'lihat laporan', 'lihat kunjungan'])) {
            ['loket' => $loket, 'antrian' => $antrian, 'tunggu' => $tunggu] = $this->panel->antrean($user);
            $catatan = $antrian->where('status', 'terlewat')->count().' terlewat';
            if ($tunggu !== null) {
                $catatan .= ' · Rata-rata tunggu '.str_replace('.', ',', (string) $tunggu).' mnt';
            }
            $kartu[] = ['Antrian menunggu', $antrian->where('status', 'menunggu')->count(), $catatan, '',
                $user->can('lihat loket') ? route('loket') : route('kunjungan.panel')];
        }
        if (isset($lencana['/panel/booking'])) {
            $booking = $this->booking($user);
            $besok = $hari->addDay()->startOfDay();
            $pagi = (clone $booking)->where('b.jadwal_usulan', '>=', $besok->utc())
                ->where('b.jadwal_usulan', '<', $besok->setTime(12, 0)->utc())->count();
            $kartu[] = [$user->can('kelola booking') ? 'Booking perlu konfirmasi' : 'Janji temu menunggu',
                $lencana['/panel/booking'], $pagi.' untuk besok pagi', 'amber', route('booking.panel', ['status' => 'menunggu'])];
            $janji = $booking->orderBy('b.jadwal_usulan')->limit(4)
                ->get(['b.id', 'p.nama', 'p.kategori', 'p.instansi', DB::raw('coalesce(g.nama, j.nama, b.tujuan_lain) as tujuan'), 'g.jabatan', 'b.keperluan', 'b.jadwal_usulan']);
            if ($user->can('kelola booking') && session()->has('booking_id')) {
                $keputusan = DB::table('booking as b')->join('pengunjung as p', 'p.id', '=', 'b.pengunjung_id')
                    ->whereNull('b.deleted_at')->where('b.diputuskan_oleh', $user->id)
                    ->where('b.id', session('booking_id'))->first(['b.id', 'b.kode', 'b.status', 'p.nama', 'p.no_wa']);
            }
        }
        if ($user->can('lihat keamanan')) {
            $baru = DB::table('laporan_kejadian as k')->whereNull('k.deleted_at')->where('k.status', 'baru');
            $berat = (clone $baru)->where('k.tingkat', 'berat')->count();
            $kartu[] = ['Laporan security baru', $lencana['/panel/laporan-kejadian'], $berat.' kejadian berat', 'red', route('lapor.panel', ['status' => 'baru'])];
            $kejadian = $baru->join('pos_jaga as pos', 'pos.id', '=', 'k.pos_jaga_id')
                ->leftJoin('berita_acara as b', 'b.laporan_kejadian_id', '=', 'k.id')
                ->select(['k.id', 'k.kategori', 'k.tingkat', 'k.lokasi', 'k.waktu_kejadian', 'pos.nama as pos', 'b.nomor'])
                ->selectSub(DB::table('foto_kejadian')->whereColumn('laporan_kejadian_id', 'k.id')->whereNull('deleted_at')->selectRaw('count(*)'), 'foto')
                ->latest('k.waktu_kejadian')->limit(3)->get();
        }
        if ($user->hasRole('ketua_tim')) {
            $kartu[] = ['Akses CCTV perlu konfirmasi', $lencana['/panel/cctv'], 'Anda penanggung jawabnya', 'amber', route('cctv.panel', ['status' => 'diajukan'])];
        }
        if ($user->canAny(['lihat peminjaman', 'lihat pinjam'])) {
            $pinjam = $this->panel->peminjaman($user, $hari);
        }
        $agenda = Agenda::where('selesai', '>=', $hari->toDateString())->orderBy('mulai')->limit(3)
            ->get(['judul', 'mulai', 'selesai', 'prodi_kode', 'memblokir_layanan']);
        $pekerjaan = collect(config('menu'))->filter(fn (array $item): bool => isset($lencana[$item[0]]) && ! in_array($item[0], ['/panel/booking', '/panel/laporan-kejadian'], true));

        return view('dasbor', compact('hari', 'peran', 'kartu', 'lencana', 'pekerjaan', 'janji', 'keputusan', 'loket', 'antrian', 'tunggu', 'kejadian', 'pinjam', 'agenda', 'ringkas'));
    }

    private function booking(User $user): Builder
    {
        return DB::table('booking as b')->join('pengunjung as p', 'b.pengunjung_id', '=', 'p.id')
            ->leftJoin('pegawai as g', 'b.pegawai_tujuan_id', '=', 'g.id')
            ->leftJoin('jenis_layanan as j', 'b.jenis_layanan_id', '=', 'j.id')
            ->whereNull('b.deleted_at')->where('b.status', 'menunggu')
            ->when(! $user->can('kelola booking'), fn (Builder $q): Builder => $q->where('g.id', $user->saringanPegawai()));
    }

    /** @return array{string, int|string, string, string, string} */
    private function kunjungan(CarbonImmutable $hari, bool $ringkas): array
    {
        $query = DB::table('kunjungan as k')->join('pengunjung as p', 'p.id', '=', 'k.pengunjung_id')
            ->whereNull('k.deleted_at')->whereBetween('k.waktu_masuk', [$hari->startOfDay()->utc(), $hari->endOfDay()->utc()]);
        if ($ringkas) {
            $rekap = $query->selectRaw('count(*) as jumlah, count(distinct '.RekapLayanan::IDENTITAS.') as orang')->first();

            return ['Kunjungan hari ini', $rekap->orang < 5 ? '< 5' : $rekap->jumlah, 'Semua kategori', '', route('laporan')];
        }
        $kategori = $query->groupBy('p.kategori')->selectRaw('p.kategori, count(*) as jumlah')
            ->orderByDesc('jumlah')->orderBy('p.kategori')->pluck('jumlah', 'kategori');
        $rincian = $kategori->take(2)->map(fn (int $jumlah, string $jenis): string => (FormKunjungan::KATEGORI[$jenis] ?? ucfirst($jenis)).' '.$jumlah);
        if ($kategori->count() > 2) {
            $rincian->push('Lainnya '.$kategori->slice(2)->sum());
        }

        return ['Kunjungan hari ini', $kategori->sum(), $rincian->implode(' · ') ?: 'Semua kategori', '', route('kunjungan.panel')];
    }

    /** @return array{string, int|string, string, string, string} */
    private function antreanPimpinan(CarbonImmutable $hari): array
    {
        $status = DB::table('antrian as a')->join('loket as l', 'l.id', '=', 'a.loket_id')
            ->join('kunjungan as k', 'k.id', '=', 'a.kunjungan_id')->join('pengunjung as p', 'p.id', '=', 'k.pengunjung_id')
            ->whereNull('a.deleted_at')->whereNull('k.deleted_at')->where('l.aktif', true)->where('a.tanggal', $hari->toDateString())
            ->groupBy('a.status')->selectRaw('a.status, count(*) as jumlah, count(distinct '.RekapLayanan::IDENTITAS.') as orang')
            ->get()->keyBy('status');
        $angka = fn (string $jenis): int|string => ($status[$jenis]->orang ?? 0) < 5 ? '< 5' : $status[$jenis]->jumlah;

        return ['Antrian menunggu', $angka('menunggu'), $angka('terlewat').' terlewat', '', route('laporan')];
    }

    public function loket(Request $request): Response
    {
        return response()->view('kunjungan.panel-loket', $this->panel->antrean($request->user()))->header('Cache-Control', 'no-store');
    }

    public function panggil(PanggilanDasborRequest $request): RedirectResponse
    {
        Layanan::loket($request->integer('loket'), 'berikut', $request->integer('berikut'));

        return to_route('panel')->with('pesan', 'Nomor berikutnya sudah dipanggil.');
    }
}
