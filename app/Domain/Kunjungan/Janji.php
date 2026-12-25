<?php

namespace App\Domain\Kunjungan;

use App\Domain\Integrasi\TautanWhatsapp;
use App\Domain\Kalender\Agenda;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Janji
{
    public const JAM = ['08:30', '09:00', '09:30', '10:00', '10:30', '11:00', '13:30', '14:00', '14:30'];

    public static function jadwal(int $pegawai, ?int $kecuali = null): Builder
    {
        return DB::table('booking')->whereNull('deleted_at')->where('pegawai_tujuan_id', $pegawai)
            ->when($kecuali, fn ($q) => $q->where('id', '!=', $kecuali))
            ->whereIn('status', ['menunggu', 'disetujui', 'dijadwalkan_ulang', 'hadir']);
    }

    /** @return list<array{tanggal: string, label: string, jam: array<string, bool>}> */
    public static function ketersediaan(int $pegawai, ?string $tanggal = null): array
    {
        abort_unless(DB::table('pegawai')->where('aktif', 1)->where('id', $pegawai)->exists(), 404);
        $sekarang = CarbonImmutable::now('Asia/Makassar');
        $awal = $tanggal ? CarbonImmutable::parse($tanggal, 'Asia/Makassar') : $sekarang->startOfDay();
        $akhir = $tanggal ? $awal : $awal->addDays(13);
        $terisi = self::jadwal($pegawai)
            ->whereRaw('coalesce(jadwal_final,jadwal_usulan) between ? and ?', [$awal->utc(), $akhir->endOfDay()->utc()])
            ->get(['jadwal_final', 'jadwal_usulan'])
            ->map(fn (object $b): string => Layanan::waktu($b->jadwal_final ?? $b->jadwal_usulan, 'Y-m-d\TH:i'));
        $libur = Agenda::where('memblokir_layanan', true)->where('mulai', '<=', $akhir->toDateString())
            ->where('selesai', '>=', $awal->toDateString())->get(['mulai', 'selesai']);
        $hari = [];
        for ($d = $awal; $d <= $akhir; $d = $d->addDay()) {
            if (! $tanggal && $d->isWeekend()) {
                continue;
            }
            $tgl = $d->toDateString();
            $tutup = $d->isWeekend() || $libur->contains(fn (Agenda $agenda): bool => $agenda->mulai <= $tgl && $agenda->selesai >= $tgl);
            $jam = [];
            foreach (self::JAM as $j) {
                $slot = $tgl.'T'.$j;
                $jam[$j] = ! $tutup && $slot > $sekarang->format('Y-m-d\TH:i') && ! $terisi->contains($slot);
            }
            $hari[] = ['tanggal' => $tgl, 'label' => $d->locale('id')->translatedFormat('D, j M'), 'jam' => $jam];
        }

        return $hari;
    }

    private static function pastikan(int $pegawai, string $jadwal, ?int $kecuali = null): CarbonImmutable
    {
        $saat = CarbonImmutable::parse($jadwal, 'Asia/Makassar');
        $tujuan = DB::table('pegawai')->where('aktif', 1)->lockForUpdate()->find($pegawai);
        if (! $tujuan || ! $saat->isFuture() || ! $saat->isWeekday() || ! in_array($saat->format('H:i'), self::JAM)
            || Agenda::libur($saat->toDateString())
            || self::jadwal($pegawai, $kecuali)->whereRaw('coalesce(jadwal_final,jadwal_usulan) = ?', [$saat->utc()->toDateTimeString()])->lockForUpdate()->first()) {
            throw ValidationException::withMessages([($kecuali ? 'jadwal_final' : 'jadwal_usulan') => 'Jadwal tidak tersedia. Pilih hari kerja dan jam lain.']);
        }

        return $saat->utc();
    }

    public static function buat(array $data): string
    {
        return DB::transaction(function () use ($data) {
            $waktu = self::pastikan($data['pegawai_tujuan_id'], $data['jadwal_usulan']);
            $kode = nomor('booking');
            DB::table('booking')->insert([
                'pengunjung_id' => Layanan::catat($data), 'pegawai_tujuan_id' => $data['pegawai_tujuan_id'],
                'kode' => $kode, 'jadwal_usulan' => $waktu, 'keperluan' => $data['keperluan'],
                'created_at' => now('UTC'), 'updated_at' => now('UTC'), 'dibuat_oleh' => auth()->id(),
            ]);
            audit('booking.menunggu', compact('kode'));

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
                'status' => $data['status'], 'jadwal_final' => $jadwal ? self::pastikan($b->pegawai_tujuan_id, $jadwal, $id) : null,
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
                throw ValidationException::withMessages(['kode' => 'Janji temu ini tidak dapat dibatalkan lagi.']);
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
