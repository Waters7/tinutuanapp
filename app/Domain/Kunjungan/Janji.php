<?php

namespace App\Domain\Kunjungan;

use App\Domain\Integrasi\TautanWhatsapp;
use App\Domain\Kalender\Agenda;
use App\Domain\Master\JamOperasional;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Janji
{
    /** Banyaknya kedatangan yang diterima per jam. Pegawai hanya menerima satu tamu. */
    public const KAPASITAS = ['pegawai_tujuan_id' => 1, 'jenis_layanan_id' => 3];

    private static function jadwal(string $kolom, int $tujuan, ?int $kecuali = null): Builder
    {
        return DB::table('booking')->whereNull('deleted_at')->where($kolom, $tujuan)
            ->when($kecuali, fn ($q) => $q->where('id', '!=', $kecuali))
            ->whereIn('status', ['menunggu', 'disetujui', 'dijadwalkan_ulang', 'hadir']);
    }

    private static function tujuan(string $kolom): Builder
    {
        return $kolom === 'pegawai_tujuan_id'
            ? DB::table('pegawai')->where('aktif', 1)
            : self::layanan();
    }

    /** @return 'pegawai_tujuan_id'|'jenis_layanan_id'|null */
    private static function kolomTujuan(object $booking): ?string
    {
        return match (true) {
            ! empty($booking->jenis_layanan_id) => 'jenis_layanan_id',
            ! empty($booking->pegawai_tujuan_id) => 'pegawai_tujuan_id',
            default => null,
        };
    }

    /** Layanan terpadu yang loketnya sedang dibuka untuk booking. */
    public static function layanan(): Builder
    {
        return DB::table('jenis_layanan')->whereIn('loket_id', DB::table('loket')->where('aktif', 1)->select('id'));
    }

    /**
     * Tanpa kolom, jadwal hanya mengikuti jam buka karena tujuan yang diketik tidak memiliki batas kedatangan.
     *
     * @param  'pegawai_tujuan_id'|'jenis_layanan_id'|null  $kolom
     * @return list<array{tanggal: string, label: string, jam: array<string, bool>}>
     */
    public static function ketersediaan(?string $kolom, int $tujuan = 0, ?string $tanggal = null): array
    {
        abort_unless($kolom === null || self::tujuan($kolom)->where('id', $tujuan)->exists(), 404);
        $sekarang = CarbonImmutable::now('Asia/Makassar');
        $awal = $tanggal ? CarbonImmutable::parse($tanggal, 'Asia/Makassar') : $sekarang->startOfDay();
        $akhir = $tanggal ? $awal : $awal->addDays(13);
        $terisi = $kolom === null ? collect() : self::jadwal($kolom, $tujuan)
            ->whereRaw('coalesce(jadwal_final,jadwal_usulan) between ? and ?', [$awal->utc(), $akhir->endOfDay()->utc()])
            ->get(['jadwal_final', 'jadwal_usulan'])
            ->map(fn (object $b): string => Layanan::waktu($b->jadwal_final ?? $b->jadwal_usulan, 'Y-m-d\TH:i'))->countBy();
        $libur = Agenda::where('memblokir_layanan', true)->where('mulai', '<=', $akhir->toDateString())
            ->where('selesai', '>=', $awal->toDateString())->get(['mulai', 'selesai']);
        $operasional = JamOperasional::semua();
        $hari = [];
        for ($d = $awal; $d <= $akhir; $d = $d->addDay()) {
            $jadwal = $operasional[$d->dayOfWeekIso];
            if (! $tanggal && ! $jadwal['aktif']) {
                continue;
            }
            $tgl = $d->toDateString();
            $tutup = ! $jadwal['aktif'] || $libur->contains(fn (Agenda $agenda): bool => $agenda->mulai <= $tgl && $agenda->selesai >= $tgl);
            $jam = [];
            foreach (JamOperasional::slot($jadwal) as $j) {
                $slot = $tgl.'T'.$j;
                $jam[$j] = ! $tutup && $slot > $sekarang->format('Y-m-d\TH:i') && ($kolom === null || $terisi->get($slot, 0) < self::KAPASITAS[$kolom]);
            }
            $hari[] = ['tanggal' => $tgl, 'label' => $d->locale('id')->translatedFormat('D, j M'), 'jam' => $jam];
        }

        return $hari;
    }

    /** Booking mendatang yang jadwalnya jatuh saat loket tutup. */
    public static function diLuarJam(): int
    {
        return DB::table('booking')->whereNull('deleted_at')->whereIn('status', ['menunggu', 'disetujui', 'dijadwalkan_ulang'])
            ->whereRaw('coalesce(jadwal_final,jadwal_usulan) > ?', [now('UTC')->toDateTimeString()])
            ->selectRaw('coalesce(jadwal_final,jadwal_usulan) as jadwal')->selectRaw('count(*) as jumlah')->groupByRaw('coalesce(jadwal_final,jadwal_usulan)')->get()
            ->reject(function (object $b): bool {
                $saat = CarbonImmutable::parse($b->jadwal, 'UTC')->setTimezone('Asia/Makassar');

                return JamOperasional::melayani($saat) && ! Agenda::libur($saat->toDateString());
            })
            ->sum('jumlah');
    }

    private static function pastikan(?string $kolom, int $tujuan, string $jadwal, ?int $kecuali = null): CarbonImmutable
    {
        $saat = CarbonImmutable::parse($jadwal, 'Asia/Makassar');
        $ada = $kolom === null || self::tujuan($kolom)->lockForUpdate()->find($tujuan);
        if (! $ada || ! $saat->isFuture() || ! JamOperasional::melayani($saat)
            || Agenda::libur($saat->toDateString())
            || $kolom !== null && self::jadwal($kolom, $tujuan, $kecuali)->whereRaw('coalesce(jadwal_final,jadwal_usulan) = ?', [$saat->utc()->toDateTimeString()])
                ->lockForUpdate()->get(['id'])->count() >= self::KAPASITAS[$kolom]) {
            throw ValidationException::withMessages([($kecuali ? 'jadwal_final' : 'jadwal_usulan') => 'Jadwal tidak tersedia. Pilih hari dan jam lain saat loket buka.']);
        }

        return $saat->utc();
    }

    /** Kedatangan untuk layanan terpadu langsung disetujui, sedangkan janji dengan pegawai menunggu konfirmasi. */
    public static function buat(array $data): string
    {
        return DB::transaction(function () use ($data) {
            $kolom = self::kolomTujuan((object) $data);
            $status = $kolom === 'jenis_layanan_id' ? 'disetujui' : 'menunggu';
            $waktu = self::pastikan($kolom, (int) ($kolom ? $data[$kolom] : 0), $data['jadwal_usulan']);
            $kode = nomor('booking');
            DB::table('booking')->insert([
                'pengunjung_id' => Layanan::catat($data), 'pegawai_tujuan_id' => $data['pegawai_tujuan_id'] ?? null,
                'jenis_layanan_id' => $data['jenis_layanan_id'] ?? null, 'tujuan_lain' => $data['tujuan_lain'] ?? null, 'status' => $status,
                'jadwal_final' => $status === 'disetujui' ? $waktu : null,
                'kode' => $kode, 'jadwal_usulan' => $waktu, 'keperluan' => $data['keperluan'],
                'created_at' => now('UTC'), 'updated_at' => now('UTC'), 'dibuat_oleh' => auth()->id(),
            ]);
            audit('booking.'.$status, compact('kode'));

            return $kode;
        }, 3);
    }

    public static function putuskan(int $id, array $data): void
    {
        DB::transaction(function () use ($id, $data) {
            $b = DB::table('booking')->whereNull('deleted_at')->lockForUpdate()->find($id);
            abort_unless($b, 404);
            $awal = Layanan::waktu($b->jadwal_final ?? $b->jadwal_usulan, 'Y-m-d\TH:i');
            if (! in_array($b->status, ['menunggu', 'disetujui', 'dijadwalkan_ulang'])
                || ($data['status_awal'] ?? $b->status) !== $b->status
                || ($data['jadwal_awal'] ?? $awal) !== $awal) {
                throw ValidationException::withMessages(['status' => 'Booking sudah berubah. Periksa kembali jadwal dan status terbaru.']);
            }
            if ($data['status'] === 'dijadwalkan_ulang' && $data['jadwal_final'] === $awal) {
                throw ValidationException::withMessages(['jadwal_final' => 'Pilih jadwal baru yang berbeda dari jadwal saat ini.']);
            }
            $jadwal = match ($data['status']) {
                'ditolak' => null,
                'disetujui' => $awal,
                default => $data['jadwal_final'],
            };
            DB::table('booking')->where('id', $id)->update([
                'status' => $data['status'], 'jadwal_final' => $jadwal
                    ? self::pastikan(self::kolomTujuan($b), $b->jenis_layanan_id ?? $b->pegawai_tujuan_id ?? 0, $jadwal, $id) : null,
                'alasan' => $data['alasan'] ?? null, 'diputuskan_oleh' => auth()->id(), 'updated_at' => now('UTC'),
            ]);
            audit('booking.'.$data['status'], compact('id'));
        }, 3);
    }

    /** Kode booking berurutan, sehingga pemohon juga dicocokkan dengan nomor WhatsApp. */
    public static function batalkan(string $kode, string $noWa): string
    {
        return DB::transaction(function () use ($kode, $noWa): string {
            $b = DB::table('booking')->where('kode', $kode)->whereNull('deleted_at')->lockForUpdate()->first();
            $wa = app(TautanWhatsapp::class);
            $nomor = $wa->normalisasi($noWa);
            $pemohon = $b ? DB::table('pengunjung')->where('id', $b->pengunjung_id)->value('no_wa') : null;
            if (! $nomor || $nomor !== $wa->normalisasi($pemohon)) {
                throw ValidationException::withMessages(['no_wa' => 'Kode booking dan nomor WhatsApp tidak cocok.']);
            }
            if (! in_array($b->status, ['menunggu', 'disetujui', 'dijadwalkan_ulang'], true)
                || CarbonImmutable::parse($b->jadwal_final ?? $b->jadwal_usulan, 'UTC')->isPast()) {
                throw ValidationException::withMessages(['kode' => 'Booking ini tidak dapat dibatalkan lagi.']);
            }
            DB::table('booking')->where('id', $b->id)->update([
                'status' => 'dibatalkan', 'alasan' => 'Dibatalkan pemohon.', 'updated_at' => now('UTC'),
            ]);
            audit('booking.dibatalkan', ['id' => $b->id]);

            return $b->kode;
        }, 3);
    }

    public static function hadir(string $kode): Kunjungan
    {
        return DB::transaction(function () use ($kode) {
            $b = DB::table('booking')->where('kode', $kode)->whereNull('deleted_at')->lockForUpdate()->first();
            if (! $b || ! in_array($b->status, ['disetujui', 'dijadwalkan_ulang']) || Layanan::waktu($b->jadwal_final, 'Y-m-d') !== Layanan::hari()) {
                throw ValidationException::withMessages(['kode' => 'Booking tidak dapat dipakai. Pastikan sudah disetujui dan tanggalnya hari ini.']);
            }
            DB::table('booking')->where('id', $b->id)->update(['status' => 'hadir', 'updated_at' => now('UTC')]);
            audit('booking.hadir', compact('kode'));

            return Layanan::kunjungi((array) $b, false, $b);
        });
    }
}
