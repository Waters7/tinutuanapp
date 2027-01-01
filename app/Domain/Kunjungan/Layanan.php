<?php

namespace App\Domain\Kunjungan;

use App\Domain\Master\JamOperasional;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Layanan
{
    public static function hari(): string
    {
        return now('Asia/Makassar')->toDateString();
    }

    /** Membaca nomor antrian yang ditulis bebas, misalnya "l 1" menjadi L-001. */
    public static function kodeAntrian(string $tulisan): ?string
    {
        return preg_match('/^([A-Z]+)[^A-Z0-9]*([0-9]{1,6})$/D', strtoupper(trim($tulisan)), $bagian)
            ? $bagian[1].'-'.str_pad($bagian[2], 3, '0', STR_PAD_LEFT) : null;
    }

    public static function waktu(?string $utc, string $format = 'H.i'): string
    {
        return $utc ? CarbonImmutable::parse($utc, 'UTC')->setTimezone('Asia/Makassar')->locale('id')->translatedFormat($format) : '—';
    }

    public static function catat(array $data): int
    {
        return DB::table('pengunjung')->insertGetId(Arr::only($data, ['nama', 'kategori', 'instansi', 'no_wa', 'nim', 'kode_pendaftar']) + [
            'dibuat_oleh' => auth()->id(), 'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);
    }

    public static function kunjungi(array $data, bool $vip = false, ?object $booking = null): Kunjungan
    {
        return DB::transaction(function () use ($data, $vip, $booking) {
            $kunjungan = Kunjungan::create([
                'kode' => nomor('kunjungan'), 'waktu_masuk' => now('UTC'), 'dibuat_oleh' => auth()->id(),
                'pengunjung_id' => $booking?->pengunjung_id ?? self::catat($data),
                'keperluan' => $data['keperluan'], 'pegawai_tujuan_id' => $data['pegawai_tujuan_id'] ?? null, 'tujuan_lain' => $data['tujuan_lain'] ?? null,
                'is_vip' => $vip, 'booking_id' => $booking?->id, 'foto_path' => $data['foto_path'] ?? null,
            ]);
            if (! empty($data['jenis_layanan_id'])) {
                self::ambil($kunjungan->id, $data['jenis_layanan_id'], booking: $booking !== null);
            }

            return $kunjungan;
        }, 3);
    }

    /** Nomor dari booking memakai awalan B dan urutannya sendiri, misalnya BL-001. */
    private static function ambil(int $kunjungan, int $jenis, ?int $lama = null, bool $booking = false): Antrian
    {
        $layanan = DB::table('jenis_layanan')->find($jenis);
        if (! $layanan || ! DB::table('loket')->where('aktif', 1)->where('id', $layanan->loket_id)->exists()) {
            throw ValidationException::withMessages(['jenis_layanan_id' => 'Loket sedang tidak tersedia.']);
        }
        $kode = nomor('antrian', ($booking ? 'B' : '').$layanan->awalan_antrian);

        return Antrian::create([
            'kunjungan_id' => $kunjungan, 'jenis_layanan_id' => $jenis, 'loket_id' => $layanan->loket_id,
            'tanggal' => self::hari(), 'nomor' => (int) preg_replace('/\D/', '', $kode),
            'kode_tampil' => $kode, 'pengganti_dari_id' => $lama, 'dari_booking' => $booking, 'dibuat_oleh' => auth()->id(),
        ]);
    }

    public static function ulang(string $kode, int $id): void
    {
        DB::transaction(function () use ($kode, $id) {
            $k = Kunjungan::where('kode', $kode)->firstOrFail();
            $a = Antrian::where('kunjungan_id', $k->id)->where('tanggal', self::hari())->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($a->status !== StatusAntrian::Terlewat || Antrian::where('pengganti_dari_id', $id)->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['kode' => 'Nomor ini tidak dapat diganti lagi.']);
            }
            self::ambil($k->id, $a->jenis_layanan_id, $id, $a->dari_booking);
            $k->update(['waktu_keluar' => null]);
        }, 3);
    }

    /** Menutup layanan di loket ini lalu memberi nomor di layanan lain untuk kunjungan yang sama. */
    public static function alihkan(int $loket, int $nomor, int $jenis): string
    {
        return DB::transaction(function () use ($loket, $nomor, $jenis): string {
            abort_unless(DB::table('loket')->where('aktif', 1)->lockForUpdate()->find($loket), 404);
            $a = Antrian::where('loket_id', $loket)->where('tanggal', self::hari())
                ->whereIn('status', ['dipanggil', 'dilayani'])->whereKey($nomor)->lockForUpdate()->first();
            if (! $a) {
                throw ValidationException::withMessages(['aksi' => 'Antrian telah berubah. Periksa kembali nomor yang aktif.']);
            }
            if ((int) DB::table('jenis_layanan')->where('id', $jenis)->value('loket_id') === $loket) {
                throw ValidationException::withMessages(['tujuan' => 'Pilih layanan di loket lain.']);
            }
            $now = now('UTC');
            $a->update(['status' => 'selesai', 'mulai_layan' => $a->mulai_layan ?? $a->dipanggil_pada, 'selesai_pada' => $now]);
            $baru = self::ambil($a->kunjungan_id, $jenis);
            audit('antrian.alih', ['id' => $a->id, 'ke' => $baru->id]);

            return $baru->kode_tampil;
        }, 3);
    }

    /** Mencatat tamu yang pulang tanpa diselesaikan melalui loket. */
    public static function keluar(int $id): string
    {
        return DB::transaction(function () use ($id): string {
            $antrian = Antrian::where('kunjungan_id', $id)->lockForUpdate()->get(['status']);
            $k = Kunjungan::lockForUpdate()->findOrFail($id);
            $pesan = match (true) {
                $k->waktu_keluar !== null => 'Waktu keluar kunjungan ini sudah tercatat.',
                self::waktu($k->waktu_masuk, 'Y-m-d') !== self::hari() => 'Waktu keluar hanya dapat dicatat pada hari kunjungan.',
                $antrian->contains(fn (Antrian $a): bool => in_array($a->status, StatusAntrian::AKTIF, true)) => 'Nomor antrian masih aktif. Selesaikan atau lewati nomor di loket terlebih dahulu.',
                default => null,
            };
            if ($pesan) {
                throw ValidationException::withMessages(['kunjungan' => $pesan]);
            }
            $k->update(['waktu_keluar' => now('UTC')]);
            audit('kunjungan.keluar', ['id' => $k->id]);

            return $k->kode;
        }, 3);
    }

    public static function hariIni(?int $loket = null)
    {
        return DB::table('antrian')->where('tanggal', self::hari())->whereNull('antrian.deleted_at')
            ->when($loket, fn ($q) => $q->where('antrian.loket_id', $loket));
    }

    public static function durasi($baris, string $awal, string $akhir): ?float
    {
        $nilai = $baris->filter(fn ($b) => $b->$awal && $b->$akhir)->avg(fn ($b) => (strtotime($b->$akhir) - strtotime($b->$awal)) / 60);

        return $nilai === null ? null : round($nilai, 1);
    }

    public static function posisi(Kunjungan $kunjungan): array
    {
        $nomor = DB::table('antrian')->join('loket', 'loket.id', '=', 'antrian.loket_id')->where('kunjungan_id', $kunjungan->id)
            ->whereNull('antrian.deleted_at')->latest('antrian.id')->first(['antrian.*', 'loket.nama as loket']);
        $depan = 0;
        $aktif = $menit = null;
        $hariIni = $nomor && $nomor->tanggal === self::hari();
        if ($hariIni) {
            $daftar = self::hariIni($nomor->loket_id)->get();
            $aktif = $daftar->first(fn ($r) => in_array($r->status, ['dipanggil', 'dilayani']))?->kode_tampil;
            if ($nomor->status === 'menunggu') {
                $depan = $daftar->filter(fn ($r) => in_array($r->status, ['dipanggil', 'dilayani']) || ($r->status === 'menunggu' && $r->id < $nomor->id))->count();
            }
            $rata = self::durasi($daftar, 'mulai_layan', 'selesai_pada');
            $menit = $depan === 0 ? 0 : ($rata === null ? null : (int) ceil($depan * $rata));
        }
        $dinilai = DB::table('survei_kepuasan')->where('kunjungan_id', $kunjungan->id)->exists();

        return compact('kunjungan', 'nomor', 'depan', 'aktif', 'menit', 'hariIni', 'dinilai');
    }

    public static function status(): array
    {
        $daftar = self::hariIni()->orderBy('id')->get();
        $loket = DB::table('loket')->leftJoin('jenis_layanan as j', 'j.loket_id', '=', 'loket.id')
            ->where('aktif', 1)->orderBy('loket.id')->get(['loket.id', 'loket.nama', 'j.nama as layanan'])
            ->map(function ($l) use ($daftar) {
                $baris = $daftar->where('loket_id', $l->id);
                $l->nomor = $baris->whereIn('status', ['dipanggil', 'dilayani'])->first()?->kode_tampil;
                $l->sisa = $baris->where('status', 'menunggu')->count();

                return $l;
            });

        return [
            'loket' => $loket,
            'operasional' => JamOperasional::keadaan(),
            'total' => $daftar->where('status', 'menunggu')->count(),
            'rata' => self::durasi($daftar, 'created_at', 'mulai_layan'),
            'terlewat' => $daftar->where('status', 'terlewat')->pluck('kode_tampil')->values(),
        ];
    }

    /** @param  array{bel: bool, dua: bool, kecepatan: float}|null  $suara */
    public static function loket(int $id, string $aksi, ?int $nomor, ?array $suara = null): void
    {
        $pesan = DB::transaction(function () use ($id, $aksi, $nomor, $suara) {
            $loket = DB::table('loket')->where('aktif', 1)->lockForUpdate()->find($id);
            abort_unless($loket, 404);
            if ($suara === null) {
                $pengaturan = DB::table('suara_loket')->where('loket_id', $id)->first();
                $suara = [
                    'bel' => (bool) ($pengaturan->bel ?? true),
                    'dua' => (bool) ($pengaturan->dua ?? false),
                    'kecepatan' => (float) ($pengaturan->kecepatan ?? 0.95),
                ];
            } else {
                DB::table('suara_loket')->updateOrInsert(['loket_id' => $id], $suara + ['updated_at' => now('UTC')]);
            }
            if ($aksi === 'simpan') {
                return null;
            }
            $q = Antrian::where('loket_id', $id)->where('tanggal', self::hari())->lockForUpdate();
            $a = (clone $q)->whereIn('status', ['dipanggil', 'dilayani'])->first();
            $gagal = fn () => throw ValidationException::withMessages(['aksi' => 'Antrian telah berubah. Periksa kembali nomor yang aktif.']);
            if (in_array($aksi, ['berikut', 'lagi', 'dahulukan'])) {
                if ($a) {
                    $gagal();
                }
                $a = match ($aksi) {
                    'berikut' => $q->where('status', 'menunggu')->oldest('id')->first(),
                    'dahulukan' => $q->where('status', 'menunggu')->where('dari_booking', true)->whereKey($nomor)->first(),
                    default => $q->where('status', 'terlewat')->whereKey($nomor)->first(),
                };
                if (! $a || ($nomor !== null && $nomor !== $a->id) || Antrian::where('pengganti_dari_id', $a->id)->lockForUpdate()->first()) {
                    $gagal();
                }
            } elseif (! $a || $a->id !== $nomor) {
                $gagal();
            }

            $now = now('UTC');
            switch ($aksi) {
                case 'mulai':
                    $a->update(['status' => 'dilayani', 'mulai_layan' => $a->mulai_layan ?? $now]);

                    return null;
                case 'selesai':
                    $a->update(['status' => 'selesai', 'mulai_layan' => $a->mulai_layan ?? $a->dipanggil_pada, 'selesai_pada' => $now]);
                    Kunjungan::whereKey($a->kunjungan_id)->update(['waktu_keluar' => $now]);

                    return null;
                case 'lewati':
                    $a->update(['status' => 'terlewat', 'mulai_layan' => null]);

                    return null;
            }
            if ($aksi === 'dahulukan') {
                audit('antrian.dahulukan', ['id' => $a->id]);
            }
            $a->update(['status' => 'dipanggil', 'dipanggil_pada' => $now, 'jumlah_panggil' => $a->jumlah_panggil + 1]);
            $pesan = $suara + ['kode' => $a->kode_tampil, 'nomor' => $a->nomor, 'loket' => $loket->nama];
            $pesan['id'] = DB::table('panggilan')->insertGetId([
                'antrian_id' => $a->id, 'pesan' => json_encode($pesan), 'created_at' => $now, 'updated_at' => $now,
            ]);

            return $pesan;
        }, 3);
        if ($pesan && config('app.realtime') === 'reverb') {
            try {
                event(new AntrianDipanggil($pesan));
            } catch (\Throwable $e) {
                report($e); // Layar juga membaca riwayat, sehingga panggilan tetap terdengar.
            }
        }
    }
}
