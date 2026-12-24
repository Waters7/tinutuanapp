<?php

namespace App\Http\Controllers;

use App\Domain\Laporan\RekapLayanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DasborController
{
    public function __invoke(Request $r)
    {
        $user = $r->user();
        $hari = now('Asia/Makassar')->toImmutable();
        $rentang = [$hari->startOfDay()->utc(), $hari->endOfDay()->utc()];
        $peran = ucwords(str_replace('_', ' ', $user->getRoleNames()->first() ?? ''));
        $ringkas = $user->hasRole('pimpinan');
        $angka = fn (int $jumlah, int $orang): int|string => $ringkas && $orang < 5 ? '< 5' : $jumlah;
        $kartu = [];
        $janji = $kejadian = $pinjam = $loket = $antrian = collect();
        if ($user->can('lihat kunjungan') || $ringkas) {
            $kunjungan = DB::table('kunjungan as k')->whereNull('k.deleted_at')->whereBetween('k.waktu_masuk', $rentang)
                ->selectRaw('count(*) as jumlah');
            if ($ringkas) {
                $kunjungan->join('pengunjung as p', 'p.id', '=', 'k.pengunjung_id')
                    ->selectRaw('count(distinct '.RekapLayanan::IDENTITAS.') as orang');
            }
            $rekap = $kunjungan->first();
            $kartu[] = ['Kunjungan hari ini', $angka($rekap->jumlah, $rekap->orang ?? 0), 'Semua kategori', '', $ringkas ? '/panel/laporan' : '/panel/kunjungan'];
        }
        if ($user->can('lihat loket') || $user->can('lihat laporan') || $user->can('lihat kunjungan')) {
            $loket = DB::table('loket as l')->join('jenis_layanan as j', 'j.id', '=', 'l.jenis_layanan_id')
                ->where('l.aktif', 1)->when($user->hasRole('petugas_loket'), fn ($q) => $q->where('l.id', $user->loket_id))->orderBy('l.id')->get(['l.id', 'l.nama', 'j.nama as layanan']);
            $nomor = DB::table('antrian as a')->whereNull('a.deleted_at')->whereIn('a.loket_id', $loket->pluck('id'))->where('a.tanggal', $hari->toDateString());
            if ($ringkas) {
                $status = $nomor->join('kunjungan as k', 'k.id', '=', 'a.kunjungan_id')->whereNull('k.deleted_at')
                    ->join('pengunjung as p', 'p.id', '=', 'k.pengunjung_id')->groupBy('a.status')
                    ->selectRaw('a.status, count(*) as jumlah, count(distinct '.RekapLayanan::IDENTITAS.') as orang')->get()->keyBy('status');
                $hitung = fn (string $jenis): int|string => $angka($status[$jenis]->jumlah ?? 0, $status[$jenis]->orang ?? 0);
            } else {
                $antrian = $nomor->get(['loket_id', 'status', 'kode_tampil']);
                $hitung = fn (string $jenis): int => $antrian->where('status', $jenis)->count();
            }
            $kartu[] = ['Antrian menunggu', $hitung('menunggu'), $hitung('terlewat').' terlewat', '', $user->can('lihat loket') ? '/panel/loket' : ($ringkas ? '/panel/laporan' : '/panel/kunjungan')];
        }
        if ($user->can('kelola booking') || $user->can('lihat booking sendiri')) {
            $booking = DB::table('booking as b')->join('pengunjung as p', 'b.pengunjung_id', '=', 'p.id')->join('pegawai as g', 'b.pegawai_tujuan_id', '=', 'g.id')
                ->whereNull('b.deleted_at')->where('b.status', 'menunggu')->when(! $user->can('kelola booking'), fn ($q) => $q->where('g.id', $user->pegawai_id));
            $kartu[] = ['Booking menunggu', $booking->count(), 'Perlu konfirmasi', 'amber', '/panel/booking'];
            $janji = $booking->orderBy('jadwal_usulan')->limit(4)->get(['p.nama', 'p.kategori', 'g.nama as tujuan', 'b.keperluan', 'b.jadwal_usulan']);
        }
        if ($user->can('lihat keamanan')) {
            $baru = DB::table('laporan_kejadian')->whereNull('deleted_at')->where('status', 'baru');
            $berat = (clone $baru)->where('tingkat', 'berat')->count();
            $kartu[] = ['Laporan security baru', $baru->count(), $berat.' kejadian berat', 'red', '/panel/laporan-kejadian'];
            $kejadian = $baru->latest('id')->limit(3)->get();
        }
        if ($user->can('lihat peminjaman') || $user->can('lihat pinjam')) {
            $pinjam = DB::table('peminjaman as p')->join('aset as a', 'p.aset_id', '=', 'a.id')->whereNull('p.deleted_at')
                ->whereNotIn('p.status', ['ditolak', 'batal', 'dikembalikan'])
                ->when(! $user->can('lihat peminjaman'), fn ($q) => $q->where('pemohon_id', $user->id))
                ->when($user->hasRole('pejabat_penyetuju'), fn ($q) => $q->whereIn('a.jenis', DB::table('penyetuju_aset')->where('user_id', $user->id)->select('jenis')))
                ->when($user->hasRole('keuangan'), fn ($q) => $q->where('p.jenis', 'sewa'))
                ->where('mulai', '<=', $rentang[1])->where('selesai', '>=', $rentang[0])->orderBy('mulai')->limit(6)->get(['a.nama', 'p.status', 'p.instansi', 'p.mulai']);
        }
        $lain = [];
        foreach ([['legalisir', 'Legalisir', 'kelola legalisir', 'diambil'], ['paket', 'Paket', 'kelola paket', 'diambil'], ['tiket', 'Tiket', 'kelola tiket', 'selesai'], ['peminjaman', 'Peminjaman', 'lihat peminjaman', 'dikembalikan']] as [$tabel,$judul,$izin,$akhir]) {
            if (! $user->can($izin) || ($tabel === 'peminjaman' && ! $user->can('kelola peminjaman'))) {
                continue;
            }
            $lain[] = [$judul, DB::table($tabel)->whereNull('deleted_at')->whereNotIn('status', [$akhir, 'ditolak', 'batal'])->count(), '/panel/'.$tabel];
        }

        return view('dasbor', compact('hari', 'peran', 'kartu', 'lain', 'janji', 'loket', 'antrian', 'kejadian', 'pinjam', 'ringkas'));
    }
}
