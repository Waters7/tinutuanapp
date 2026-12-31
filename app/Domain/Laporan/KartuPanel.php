<?php

namespace App\Domain\Laporan;

use App\Domain\Kunjungan\FormKunjungan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Angka penting hari ini menurut izin pengguna. Dipakai dasbor dan halaman panggil antrian. */
final class KartuPanel
{
    public function __construct(private RingkasanPanel $panel) {}

    /**
     * @param  array<string, int>  $lencana
     * @param  array{loket: Collection, antrian: Collection, tunggu: ?float}|null  $antrean
     * @return list<array{string, int|string, string, string, string}> judul, nilai, catatan, warna dan alamat
     */
    public function untuk(User $user, CarbonImmutable $hari, array $lencana, ?array $antrean): array
    {
        $ringkas = $user->hanyaAgregat();
        $kartu = [];
        if ($user->can('lihat kunjungan') || $ringkas) {
            $kartu[] = $this->kunjungan($hari, $ringkas);
        }
        if ($ringkas) {
            $kartu[] = $this->antreanPimpinan($hari);
        } elseif ($antrean) {
            $catatan = $antrean['antrian']->where('status', 'terlewat')->count().' terlewat';
            if ($antrean['tunggu'] !== null) {
                $catatan .= ' · Rata-rata tunggu '.str_replace('.', ',', (string) $antrean['tunggu']).' mnt';
            }
            $kartu[] = ['Antrian menunggu', $antrean['antrian']->where('status', 'menunggu')->count(), $catatan, '',
                $user->can('lihat loket') ? route('loket') : route('kunjungan.panel')];
        }
        if (isset($lencana['/panel/booking'])) {
            $besok = $hari->addDay()->startOfDay();
            $pagi = $this->panel->bookingMenunggu($user)->where('b.jadwal_usulan', '>=', $besok->utc())
                ->where('b.jadwal_usulan', '<', $besok->setTime(12, 0)->utc())->count();
            $kartu[] = [$user->can('kelola booking') ? 'Booking perlu konfirmasi' : 'Janji temu menunggu',
                $lencana['/panel/booking'], $pagi.' untuk besok pagi', $lencana['/panel/booking'] ? 'amber' : '', route('booking.panel', ['status' => 'menunggu'])];
        }
        if ($user->can('lihat laporan')) {
            $kartu[] = $this->survei($hari, $ringkas);
        }
        if (isset($lencana['/panel/paket'])) {
            $diterima = DB::table('paket')->whereNull('deleted_at')->where('tiba_pada', '>=', $hari->startOfDay()->utc())->count();
            $kartu[] = ['Paket belum diambil', $lencana['/panel/paket'], $diterima.' diterima hari ini', '', route('paket.panel')];
        }
        if ($user->can('lihat keamanan')) {
            $berat = DB::table('laporan_kejadian')->whereNull('deleted_at')->where(['status' => 'baru', 'tingkat' => 'berat'])->count();
            $kartu[] = ['Laporan security baru', $lencana['/panel/laporan-kejadian'], $berat.' kejadian berat', $lencana['/panel/laporan-kejadian'] ? 'red' : '', route('lapor.panel', ['status' => 'baru'])];
        }
        if ($user->hasRole('ketua_tim')) {
            $kartu[] = ['Akses CCTV perlu konfirmasi', $lencana['/panel/cctv'], 'Anda penanggung jawabnya', $lencana['/panel/cctv'] ? 'amber' : '', route('cctv.panel', ['status' => 'diajukan'])];
        }

        return $kartu;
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

    /** @return array{string, string, string, string, string} */
    private function survei(CarbonImmutable $hari, bool $ringkas): array
    {
        $survei = DB::table('survei_kepuasan')->whereNull('deleted_at')->where('created_at', '>=', $hari->startOfDay()->utc())
            ->selectRaw('count(*) as jumlah, avg(nilai) as rata')->first();
        $rahasia = $ringkas && $survei->jumlah < 5;

        return ['Nilai survei hari ini', $rahasia || ! $survei->jumlah ? '–' : number_format((float) $survei->rata, 1, ',').' / 5',
            $rahasia ? 'Kurang dari lima penilaian' : ($survei->jumlah ? $survei->jumlah.' penilaian' : 'Belum ada penilaian'), '', route('laporan')];
    }
}
