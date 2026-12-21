<?php

namespace App\Domain\Aset;

use App\Domain\Kalender\Agenda;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KelolaPinjaman
{
    public const ZONA = 'Asia/Makassar';

    public const SESI = [
        'pagi' => ['08:00', '12:00'],
        'siang' => ['13:00', '16:00'],
        'seharian' => ['08:00', '16:00'],
    ];

    public static function rentang(string $tanggal, string $sesi): array
    {
        return array_map(fn ($jam) => CarbonImmutable::parse("$tanggal $jam", self::ZONA)->utc(), self::SESI[$sesi]);
    }

    public static function cek(Aset $aset, string $tanggal, string $sesi, ?int $abaikan = null): ?string
    {
        [$awal, $akhir] = self::rentang($tanggal, $sesi);
        if ($awal->isPast()) {
            return 'Sesi sudah lewat.';
        }
        if (Agenda::libur($tanggal)) {
            return 'Layanan tutup pada tanggal ini.';
        }
        $bentrok = Peminjaman::terisi($awal, $akhir)->where('aset_id', $aset->id)
            ->when($abaikan, fn ($q) => $q->where('id', '!=', $abaikan))->first();

        return $bentrok ? "Bentrok dengan $bentrok->kode." : null;
    }

    private static function pastikan(bool $valid, string $alasan = 'Status telah berubah. Muat ulang halaman.'): void
    {
        if (! $valid) {
            throw ValidationException::withMessages(['status' => $alasan]);
        }
    }

    public static function ajukan(array $data, bool $sewa): Peminjaman
    {
        return DB::transaction(function () use ($data, $sewa) {
            $aset = Aset::where('aktif', true)->where($sewa ? 'bisa_disewa' : 'bisa_dipinjam', true)
                ->lockForUpdate()->findOrFail($data['aset_id']);
            self::pastikan(! $sewa || $aset->tarif !== null, 'Tarif sewa belum ditetapkan.');
            self::pastikan(! $aset->kapasitas || $aset->kapasitas >= $data['jumlah_peserta'], 'Jumlah peserta melebihi kapasitas aset.');
            $kendala = self::cek($aset, $data['tanggal'], $data['sesi']);
            self::pastikan(! $kendala, $kendala ?? '');
            [$mulai, $selesai] = self::rentang($data['tanggal'], $data['sesi']);
            $user = $sewa ? null : auth()->user();
            $kode = nomor('peminjaman');
            $pinjam = Peminjaman::create([
                'kode' => $kode, 'aset_id' => $aset->id, 'jenis' => $sewa ? 'sewa' : 'pinjam',
                'pemohon_id' => $user?->id, 'pemohon' => $user?->name ?? $data['pemohon'],
                'instansi' => $data['instansi'], 'no_wa' => $user?->pegawai?->no_wa ?? $data['no_wa'] ?? null,
                'mulai' => $mulai, 'selesai' => $selesai, 'keperluan' => $data['keperluan'],
                'jumlah_peserta' => $data['jumlah_peserta'], 'surat_path' => unggah($data['surat'], 'peminjaman'),
                'dibuat_oleh' => $user?->id, 'status' => Status::Diajukan,
                'akses_hash' => hash('sha256', self::akses($kode)),
            ]);
            audit('peminjaman.diajukan', ['kode' => $kode]);

            return $pinjam;
        });
    }

    public static function akses(string $kode): string
    {
        return hash_hmac('sha256', $kode, config('app.key'));
    }

    public static function tautan(Peminjaman $p): string
    {
        return url('/permohonan/'.$p->kode.($p->jenis === 'sewa' ? '?akses='.self::akses($p->kode) : ''));
    }

    public static function boleh(User $user, Peminjaman $p, string $aksi): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return match ($aksi) {
            'setujui', 'tolak_pejabat' => $user->hasRole('pejabat_penyetuju') &&
                DB::table('penyetuju_aset')->where('jenis', $p->aset->jenis)->where('user_id', $user->id)->exists(),
            'bayar', 'tolak_bukti' => $user->hasRole('keuangan') && $p->jenis === 'sewa',
            default => $user->hasRole('admin_umum'),
        };
    }

    private static function tagih(Peminjaman $p): void
    {
        $tarif = $p->aset->tarif;
        self::pastikan($tarif !== null, 'Lengkapi tarif sewa terlebih dahulu.');
        $jatuh = CarbonImmutable::now(self::ZONA)->endOfDay();
        for ($sisa = 3; $sisa > 0;) {
            $jatuh = $jatuh->addDay();
            if (! $jatuh->isWeekend() && ! Agenda::libur($jatuh->toDateString())) {
                $sisa--;
            }
        }
        $pengali = $tarif->satuan === 'jam' ? ceil($p->mulai->diffInHours($p->selesai)) : 1;
        $p->tagihan()->create([
            'jumlah' => $tarif->harga * $pengali, 'kode_tagihan' => nomor('tagihan'),
            'jatuh_tempo' => $jatuh->utc(), 'status' => 'menunggu', 'dibuat_oleh' => auth()->id(),
        ]);
    }

    public static function proses(int $id, string $aksi, array $data): void
    {
        DB::transaction(function () use ($id, $aksi, $data) {
            $p = Peminjaman::lockForUpdate()->findOrFail($id);
            $tagihan = $p->tagihan;
            $hak = $aksi === 'tolak' && $p->status === Status::Diverifikasi ? 'tolak_pejabat' : $aksi;
            abort_unless(self::boleh(auth()->user(), $p, $hak), 403);
            $alasan = $data['alasan'] ?? null;
            switch ($aksi) {
                case 'verifikasi':
                case 'setujui':
                    self::pastikan($p->status === ($aksi === 'verifikasi' ? Status::Diajukan : Status::Diverifikasi));
                    self::pastikan(! Agenda::libur($p->mulai->setTimezone(self::ZONA)->toDateString()), 'Layanan tutup pada tanggal ini.');
                    self::pastikan($p->aset->aktif && ! $p->selesai->isPast(), 'Aset tidak aktif atau sesi telah berakhir.');
                    $p->status = $aksi === 'verifikasi' ? Status::Diverifikasi : Status::Disetujui;
                    if ($p->status === Status::Disetujui && $p->jenis === 'sewa') {
                        self::tagih($p);
                    }
                    break;
                case 'tolak':
                case 'tawarkan':
                    self::pastikan($p->tentatif() && ($aksi !== 'tawarkan' || $p->status === Status::Diajukan));
                    self::pastikan(filled($alasan), 'Tuliskan alasan atau usulan jadwal lain.');
                    $p->status = Status::Ditolak;
                    $p->alasan = $aksi === 'tawarkan' ? 'Ajukan ulang pada jadwal alternatif berikut. '.$alasan : $alasan;
                    break;
                case 'bayar':
                case 'tolak_bukti':
                    self::pastikan($p->status === Status::Disetujui && $tagihan?->status === 'menunggu' && filled($tagihan->bukti_path));
                    if ($aksi === 'tolak_bukti') {
                        self::pastikan(filled($alasan), 'Tuliskan alasan penolakan bukti.');
                        $p->alasan = $alasan;
                        $tagihan->update(['status' => 'ditolak']);
                    } else {
                        $p->alasan = null;
                        $tagihan->update(['status' => 'terverifikasi']);
                    }
                    break;
                case 'pakai':
                    self::pastikan($p->status === Status::Disetujui && ($p->jenis === 'pinjam' || $tagihan?->status === 'terverifikasi'));
                    $p->status = Status::Dipakai;
                    break;
                case 'kembali':
                    self::pastikan($p->status === Status::Dipakai);
                    self::pastikan($p->aset->jenis !== 'kendaraan' || isset($data['km_akhir']), 'Kilometer akhir kendaraan wajib dicatat.');
                    DB::table('pengembalian')->insert([
                        'peminjaman_id' => $id, 'kondisi' => $data['kondisi'], 'catatan' => $data['catatan'] ?? null,
                        'km_akhir' => $data['km_akhir'] ?? null, 'foto_path' => unggah($data['foto'], 'pengembalian'),
                        'dikembalikan_pada' => now(), 'dibuat_oleh' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $p->status = Status::Dikembalikan;
                    break;
                default:
                    abort(404);
            }
            $p->diputuskan_oleh = auth()->id();
            $p->save();
            audit('peminjaman.'.$aksi, ['kode' => $p->kode, 'status' => $p->status->value]);
        });
    }

    public static function batalkanKedaluwarsa(): void
    {
        $kedaluwarsa = fn ($q) => $q->where('jatuh_tempo', '<', now())->where(fn ($x) => $x->whereNull('bukti_path')->orWhere('status', 'ditolak'));
        Peminjaman::where('status', Status::Disetujui)->whereHas('tagihan', $kedaluwarsa)
            ->eachById(function ($p) use ($kedaluwarsa) {
                DB::transaction(function () use ($p, $kedaluwarsa) {
                    $ubah = Peminjaman::whereKey($p->id)->where('status', Status::Disetujui)
                        ->whereHas('tagihan', $kedaluwarsa)->update(['status' => Status::Batal->value, 'alasan' => 'Tagihan jatuh tempo.']);
                    if ($ubah) {
                        audit('peminjaman.batal', ['kode' => $p->kode]);
                    }
                });
            });
    }
}
