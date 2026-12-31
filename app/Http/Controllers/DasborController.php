<?php

namespace App\Http\Controllers;

use App\Domain\Integrasi\Sambungan;
use App\Domain\Kalender\Agenda;
use App\Domain\Keamanan\DasborSecurity;
use App\Domain\Keamanan\JadwalJaga;
use App\Domain\Kunjungan\Janji;
use App\Domain\Kunjungan\Layanan;
use App\Domain\Kunjungan\PusatInformasi;
use App\Domain\Laporan\KartuPanel;
use App\Domain\Laporan\RingkasanPanel;
use App\Domain\Master\PosJaga;
use App\Http\Requests\PanggilanDasborRequest;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DasborController
{
    public function __construct(private RingkasanPanel $panel) {}

    public function __invoke(Request $r, Sambungan $sambungan, KartuPanel $kartu): View
    {
        $user = $r->user();
        if ($halaman = $user->halamanSendiri()) {
            return app($halaman === '/panel/security' ? DasborSecurity::class : PusatInformasi::class)($r);
        }
        $hari = CarbonImmutable::now('Asia/Makassar');
        $peran = $user->namaPeran();
        $ringkas = $user->hanyaAgregat();
        $lencana = $this->panel->lencana($user);
        $antrean = ! $ringkas && $user->canAny(['lihat loket', 'lihat laporan', 'lihat kunjungan']) ? $this->panel->antrean($user) : null;
        $kartu = $kartu->untuk($user, $hari, $lencana, $antrean);
        [$loket, $antrian] = $antrean ? [$antrean['loket'], $antrean['antrian']] : [collect(), collect()];
        $janji = $kejadian = $pinjam = collect();
        $keputusan = $jadwal = $jaga = null;
        if (isset($lencana['/panel/booking'])) {
            $janji = $this->panel->bookingMenunggu($user)->orderBy('b.jadwal_usulan')->limit(4)
                ->get(['b.id', 'p.nama', 'p.kategori', 'p.instansi', DB::raw('coalesce(g.nama, j.nama, b.tujuan_lain) as tujuan'), 'g.jabatan', 'b.keperluan', 'b.jadwal_usulan']);
            if ($user->can('kelola booking') && session()->has('booking_id')) {
                $keputusan = DB::table('booking as b')->join('pengunjung as p', 'p.id', '=', 'b.pengunjung_id')
                    ->whereNull('b.deleted_at')->where('b.diputuskan_oleh', $user->id)
                    ->where('b.id', session('booking_id'))->first(['b.id', 'b.kode', 'b.status', 'p.nama', 'p.no_wa']);
            }
        }
        if ($user->can('lihat kunjungan')) {
            $jadwal = Janji::disetujui(false)['janji'];
        }
        if ($user->can('lihat keamanan')) {
            $bertugas = JadwalJaga::bertugas($hari);
            $jaga = PosJaga::where('aktif', true)->orderBy('id')->pluck('nama', 'id')->map(fn (string $pos, int $id): array => [$pos, $bertugas->get($id, collect())->implode(', ')]);
            $kejadian = DB::table('laporan_kejadian as k')->whereNull('k.deleted_at')->where('k.status', 'baru')
                ->join('pos_jaga as pos', 'pos.id', '=', 'k.pos_jaga_id')
                ->leftJoin('berita_acara as b', 'b.laporan_kejadian_id', '=', 'k.id')
                ->select(['k.id', 'k.kategori', 'k.tingkat', 'k.lokasi', 'k.waktu_kejadian', 'pos.nama as pos', 'b.nomor'])
                ->selectSub(DB::table('foto_kejadian')->whereColumn('laporan_kejadian_id', 'k.id')->whereNull('deleted_at')->selectRaw('count(*)'), 'foto')
                ->latest('k.waktu_kejadian')->limit(3)->get();
        }
        if ($user->canAny(['lihat peminjaman', 'lihat pinjam'])) {
            $pinjam = $this->panel->peminjaman($user, $hari);
        }
        $agenda = Agenda::where('selesai', '>=', $hari->toDateString())->orderBy('mulai')->limit(3)
            ->get(['judul', 'mulai', 'selesai', 'prodi_kode', 'memblokir_layanan']);
        $pekerjaan = collect(config('menu'))->filter(fn (array $item): bool => isset($lencana[$item[0]]) && ! in_array($item[0], ['/panel/booking', '/panel/paket', '/panel/laporan-kejadian'], true));
        $sambungan = $user->hasRole('super_admin') ? $sambungan->daftar() : [];

        return view('dasbor', compact('hari', 'peran', 'kartu', 'lencana', 'pekerjaan', 'janji', 'keputusan', 'loket', 'antrian', 'kejadian', 'pinjam', 'agenda', 'ringkas', 'jadwal', 'jaga', 'sambungan'));
    }

    public function panggil(PanggilanDasborRequest $request): RedirectResponse
    {
        Layanan::loket($request->integer('loket'), 'berikut', $request->integer('berikut'));

        return to_route('panel')->with('pesan', 'Nomor berikutnya sudah dipanggil.');
    }
}
