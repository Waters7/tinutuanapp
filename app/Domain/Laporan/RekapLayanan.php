<?php

namespace App\Domain\Laporan;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RekapLayanan
{
    /** Kiosk membuat baris pengunjung baru untuk tiap kedatangan. */
    public const IDENTITAS = "coalesce(nullif(lower(trim(p.nim)), ''), nullif(lower(trim(p.kode_pendaftar)), ''), lower(trim(p.nama)))";

    public const MODUL = [
        'ringkasan' => 'Semua layanan',
        'kunjungan' => 'Kunjungan',
        'booking' => 'Booking',
        'legalisir' => 'Legalisir',
        'paket' => 'Paket',
        'surat' => 'Surat',
        'tiket' => 'Tiket pegawai',
        'peminjaman' => 'Peminjaman dan sewa',
        'keamanan' => 'Keamanan',
        'cctv' => 'Akses CCTV',
    ];

    public const SUMBER = [
        'kunjungan' => ['kunjungan', 'waktu_masuk', 'pengunjung_id', 'Waktu masuk'],
        'booking' => ['booking', 'created_at', 'pengunjung_id', 'Tanggal pengajuan'],
        'legalisir' => ['legalisir', 'created_at', 'mahasiswa_alumni_id', 'Tanggal pengajuan'],
        'paket' => ['paket', 'tiba_pada', 'coalesce(pemilik_pegawai_id, no_hp)', 'Tanggal tiba'],
        'tiket' => ['tiket', 'created_at', 'coalesce(pemohon_id, no_wa)', 'Tanggal pengajuan'],
        'peminjaman' => ['peminjaman', 'mulai', 'pemohon_id', 'Awal pemakaian'],
        'keamanan' => ['laporan_kejadian', 'waktu_kejadian', 'nama_petugas', 'Waktu kejadian'],
        'cctv' => ['akses_cctv', 'created_at', 'no_wa', 'Tanggal pengajuan'],
    ];

    /** @return array{CarbonImmutable, CarbonImmutable} */
    public static function rentang(string $periode, CarbonImmutable $waktu): array
    {
        return match ($periode) {
            'tahunan' => [$waktu->startOfYear(), $waktu->endOfYear()],
            'bulanan' => [$waktu->startOfMonth(), $waktu->endOfMonth()],
            default => [$waktu->startOfDay(), $waktu->endOfDay()],
        };
    }

    /** @return array<string, string> */
    public function pilihan(User $user): array
    {
        if ($user->hasAnyRole(['super_admin', 'ketua_tim']) || $user->hanyaAgregat()) {
            return self::MODUL;
        }

        return array_diff_key(self::MODUL, ['peminjaman' => true, 'keamanan' => true, 'cctv' => true]);
    }

    /**
     * @param  array<string, string>  $pilihan
     * @return array{list<array{string, string, string, int}>, bool}
     */
    public function hitung(array $pilihan, CarbonImmutable $awal, CarbonImmutable $akhir, bool $ringkas): array
    {
        $baris = [];
        $tersembunyi = false;
        foreach ($pilihan as $modul => $nama) {
            if ($modul === 'ringkasan') {
                continue;
            }
            if ($modul === 'surat') {
                foreach (['Masuk' => ['surat_masuk', 'tanggal_terima', 'Tanggal terima'], 'Keluar' => ['surat_keluar', 'tanggal_surat', 'Tanggal surat']] as $arah => [$tabel, $tanggal, $acuan]) {
                    $jumlah = DB::table($tabel)->whereNull('deleted_at')
                        ->whereBetween($tanggal, [$awal->toDateString(), $akhir->toDateString()])->count();
                    if ($ringkas && $jumlah < 5) {
                        $tersembunyi = $tersembunyi || $jumlah > 0;
                    } elseif ($jumlah > 0) {
                        $baris[] = [$nama, $arah, $acuan, $jumlah];
                    }
                }

                continue;
            }

            [$tabel, $tanggal, $orang, $acuan] = self::SUMBER[$modul];
            $query = DB::table($tabel)->whereNull("$tabel.deleted_at")
                ->whereBetween("$tabel.$tanggal", [$awal->utc(), $akhir->utc()])
                ->selectRaw('count(*) as jumlah');
            if ($modul === 'kunjungan') {
                $query->selectRaw("case when waktu_keluar is not null then 'selesai' when waktu_masuk >= ? then 'masih_berkunjung' else 'keluar_tidak_tercatat' end as status", [
                    CarbonImmutable::today('Asia/Makassar')->utc()->toDateTimeString(),
                ]);
            } else {
                $query->addSelect('status');
            }
            if ($modul === 'peminjaman') {
                $query->addSelect('jenis')->groupBy('jenis')->orderBy('jenis');
                $orang = "case when jenis = 'sewa' then no_wa else pemohon_id end";
            }
            if ($ringkas) {
                if (in_array($modul, ['kunjungan', 'booking'], true)) {
                    $query->join('pengunjung as p', 'p.id', '=', "$tabel.pengunjung_id");
                    $orang = self::IDENTITAS;
                }
                $query->selectRaw("count(distinct $orang) as orang");
            }

            foreach ($query->groupBy('status')->orderBy('status')->get() as $grup) {
                if ($ringkas && $grup->orang < 5) {
                    $tersembunyi = true;

                    continue;
                }
                $layanan = $modul === 'peminjaman' ? ($grup->jenis === 'sewa' ? 'Sewa' : 'Peminjaman') : $nama;
                $baris[] = [$layanan, ucfirst(str_replace('_', ' ', $grup->status)), $acuan, (int) $grup->jumlah];
            }
        }

        return [$baris, $tersembunyi];
    }
}
