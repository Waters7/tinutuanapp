<?php

namespace App\Domain\Laporan;

use App\Domain\Kunjungan\Layanan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RingkasanPanel
{
    /** @return array<string, int> */
    public function lencana(User $user): array
    {
        $jumlah = [];
        $hitungan = [
            '/panel/legalisir' => ['kelola legalisir', 'legalisir', ['diterima', 'diproses', 'ditandatangani', 'siap_diambil']],
            '/panel/paket' => ['kelola paket', 'paket', ['belum_diambil']],
            '/panel/tiket' => ['kelola tiket', 'tiket', ['belum', 'proses']],
            '/panel/laporan-kejadian' => ['lihat keamanan', 'laporan_kejadian', ['baru']],
        ];
        foreach ($hitungan as $url => [$izin, $tabel, $status]) {
            if ($user->can($izin)) {
                $jumlah[$url] = DB::table($tabel)->whereNull('deleted_at')->whereIn('status', $status);
            }
        }
        if ($user->can('lihat cctv')) {
            $jumlah['/panel/cctv'] = DB::table('akses_cctv')->whereNull('deleted_at')->where('status', $user->can('setujui cctv') ? 'diajukan' : 'disetujui');
        }
        if ($user->can('kelola booking') || $user->can('lihat booking sendiri')) {
            $jumlah['/panel/booking'] = DB::table('booking')->whereNull('deleted_at')->where('status', 'menunggu')
                ->when(! $user->can('kelola booking'), fn (Builder $q): Builder => $q->where('pegawai_tujuan_id', $user->saringanPegawai()));
        }
        if ($user->can('kelola peminjaman')) {
            $jumlah['/panel/peminjaman'] = DB::table('peminjaman')->whereNull('deleted_at')->where('status', 'diajukan')
                ->when(! $user->hasRole('super_admin'), fn (Builder $q): Builder => $q->where('jenis', $user->hasRole('unit_bisnis') ? 'sewa' : 'pinjam'));
        } elseif ($user->can('setujui pembayaran')) {
            $jumlah['/panel/peminjaman'] = DB::table('pembayaran_sewa as b')->join('peminjaman as p', 'p.id', '=', 'b.peminjaman_id')
                ->whereNull('p.deleted_at')->whereNull('b.deleted_at')->where('p.status', 'disetujui')
                ->where('b.status', 'menunggu')->whereNotNull('b.bukti_path');
        } elseif ($user->can('setujui peminjaman')) {
            $jumlah['/panel/peminjaman'] = DB::table('peminjaman as p')->join('aset as a', 'a.id', '=', 'p.aset_id')
                ->whereNull('p.deleted_at')->where('p.status', 'diverifikasi')
                ->whereIn('a.jenis', DB::table('penyetuju_aset')->where('user_id', $user->id)->select('jenis'));
        }
        if ($user->can('lihat paket sendiri') && ! $user->can('kelola paket') && $user->pegawai_id) {
            $jumlah['/paket'] = DB::table('paket')->whereNull('deleted_at')->where('pemilik_pegawai_id', $user->pegawai_id)->where('status', 'belum_diambil');
        }
        if ($user->can('lihat tiket sendiri') && ! $user->can('kelola tiket')) {
            $jumlah['/tiket'] = DB::table('tiket')->whereNull('deleted_at')->where('pemohon_id', $user->id)->whereIn('status', ['belum', 'proses']);
        }
        if (! $jumlah) {
            return [];
        }

        $query = DB::query();
        foreach (array_values($jumlah) as $index => $subquery) {
            $query->selectSub($subquery->selectRaw('count(*)'), 'jumlah_'.$index);
        }

        return array_combine(array_keys($jumlah), array_map('intval', (array) $query->first()));
    }

    /** @return array{loket: Collection, antrian: Collection, tunggu: ?float} */
    public function antrean(User $user): array
    {
        $loket = DB::table('loket as l')->join('jenis_layanan as j', 'j.id', '=', 'l.jenis_layanan_id')
            ->where('l.aktif', true)
            ->when($user->hasRole('petugas_loket') && ! $user->mengelolaSemuaLoket(), fn (Builder $q): Builder => $q->where('l.id', $user->loket_id))
            ->orderBy('l.id')->get(['l.id', 'l.nama', 'j.nama as layanan']);
        $antrian = Layanan::hariIni()->join('kunjungan as k', 'k.id', '=', 'antrian.kunjungan_id')
            ->whereNull('k.deleted_at')->whereIn('antrian.loket_id', $loket->pluck('id'))->orderBy('antrian.id')
            ->get(['antrian.id', 'antrian.loket_id', 'antrian.status', 'antrian.kode_tampil', 'antrian.created_at', 'antrian.mulai_layan', 'antrian.pengganti_dari_id', 'antrian.dari_booking']);
        $tunggu = Layanan::durasi($antrian, 'created_at', 'mulai_layan');
        $diganti = $antrian->pluck('pengganti_dari_id')->filter()->flip();
        $antrian = $antrian->reject(fn (object $item): bool => $item->status === 'terlewat' && $diganti->has($item->id));

        return compact('loket', 'antrian', 'tunggu');
    }

    /** Booking yang belum diputuskan: semuanya bagi pengelola, miliknya sendiri bagi pegawai. */
    public function bookingMenunggu(User $user): Builder
    {
        return DB::table('booking as b')->join('pengunjung as p', 'b.pengunjung_id', '=', 'p.id')
            ->leftJoin('pegawai as g', 'b.pegawai_tujuan_id', '=', 'g.id')
            ->leftJoin('jenis_layanan as j', 'b.jenis_layanan_id', '=', 'j.id')
            ->whereNull('b.deleted_at')->where('b.status', 'menunggu')
            ->when(! $user->can('kelola booking'), fn (Builder $q): Builder => $q->where('g.id', $user->saringanPegawai()));
    }

    public function peminjaman(User $user, CarbonImmutable $hari): Collection
    {
        $query = DB::table('peminjaman as p')->join('aset as a', 'p.aset_id', '=', 'a.id')->whereNull('p.deleted_at')
            ->whereNotIn('p.status', ['ditolak', 'batal', 'dikembalikan']);
        if (! $user->can('lihat peminjaman')) {
            $query->where('p.pemohon_id', $user->id);
        } elseif ($user->hasRole('unit_bisnis')) {
            $query->where('p.jenis', 'sewa');
        } elseif (! $user->can('kelola peminjaman')) {
            $query->where(function (Builder $batas) use ($user): void {
                $batas->whereIn('a.jenis', DB::table('penyetuju_aset')->where('user_id', $user->id)->select('jenis'));
                if ($user->can('setujui pembayaran')) {
                    $batas->orWhereIn('p.id', DB::table('pembayaran_sewa')->whereNull('deleted_at')->select('peminjaman_id'));
                }
            });
        }

        return $query->where('p.mulai', '<', $hari->addDay()->startOfDay()->utc())
            ->where(function (Builder $q) use ($hari): void {
                $q->where('p.selesai', '>', $hari->startOfDay()->utc())->orWhere('p.status', 'dipakai');
            })
            ->orderBy('p.mulai')->limit(6)->get(['a.nama', 'p.status', 'p.instansi', 'p.mulai', 'p.selesai', 'p.kode', 'p.id']);
    }
}
