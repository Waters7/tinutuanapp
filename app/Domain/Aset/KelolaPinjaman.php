<?php

namespace App\Domain\Aset;

use App\Domain\Kalender\Agenda;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

    /**
     * Sesi pagi dan siang bisa memakai satu unit yang sama secara bergantian.
     *
     * @param  iterable<Peminjaman>  $jadwal
     * @return array{jumlah: int, terakhir: ?Peminjaman}
     */
    public static function pemakaianPuncak(iterable $jadwal, CarbonInterface $awal, CarbonInterface $akhir): array
    {
        $perubahan = [];
        $masuk = [];
        foreach ($jadwal as $item) {
            if ($item->mulai >= $akhir || $item->selesai <= $awal) {
                continue;
            }
            $mulai = $item->mulai->getTimestamp();
            $selesai = $item->selesai->getTimestamp();
            $perubahan[$mulai] = ($perubahan[$mulai] ?? 0) + 1;
            $perubahan[$selesai] = ($perubahan[$selesai] ?? 0) - 1;
            $masuk[$mulai] = $item;
        }
        ksort($perubahan);
        $aktif = $jumlah = 0;
        $terakhir = null;
        foreach ($perubahan as $waktu => $selisih) {
            $aktif += $selisih;
            if ($aktif > $jumlah) {
                $jumlah = $aktif;
                $terakhir = $masuk[$waktu];
            }
        }

        return compact('jumlah', 'terakhir');
    }

    private static function bentrok(Aset $aset, CarbonInterface $awal, CarbonInterface $akhir, ?int $abaikan = null): ?string
    {
        $jadwal = Peminjaman::terisi($awal, $akhir)->where('aset_id', $aset->id)
            ->when($abaikan, fn ($q) => $q->whereKeyNot($abaikan))
            ->get(['kode', 'mulai', 'selesai']);

        return self::kodeBentrok($aset, $awal, $akhir, $jadwal);
    }

    /** @param Collection<int, Peminjaman> $jadwal */
    public static function kodeBentrok(Aset $aset, CarbonInterface $awal, CarbonInterface $akhir, Collection $jadwal): ?string
    {
        if ($jadwal->count() < $aset->unit_jumlah) {
            return null;
        }
        $puncak = self::pemakaianPuncak($jadwal, $awal, $akhir);

        return $puncak['jumlah'] >= $aset->unit_jumlah ? $puncak['terakhir']?->kode : null;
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
        $bentrok = self::bentrok($aset, $awal, $akhir, $abaikan);

        return $bentrok ? "Bentrok dengan $bentrok." : null;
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

    /**
     * Jenis aset yang boleh disetujui pengguna ini. Jenis yang belum ditugaskan kepada siapa pun dapat disetujui semua ketua tim.
     *
     * @return list<string>
     */
    public static function jenisDisetujui(User $user): array
    {
        if (! $user->hasRole('ketua_tim')) {
            return [];
        }
        $tugas = DB::table('penyetuju_aset')->whereIn('user_id', User::role('ketua_tim')->where('aktif', true)->select('id'))->get(['user_id', 'jenis'])->groupBy('jenis');

        return array_values(array_filter(Aset::JENIS, fn (string $jenis): bool => ! $tugas->has($jenis) || $tugas[$jenis]->contains('user_id', $user->id)));
    }

    /** Sewa dari pihak luar ditangani ketua tim. Admin layanan terpadu menangani pinjaman internal dan serah terima. */
    public static function boleh(User $user, Peminjaman $p, string $aksi): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return match ($aksi) {
            'setujui', 'tolak_pejabat' => in_array($p->aset->jenis, self::jenisDisetujui($user), true),
            'bayar', 'tolak_bukti' => $user->hasRole('keuangan') && $p->jenis === 'sewa',
            default => ($p->jenis === 'sewa' && $user->hasRole('ketua_tim'))
                || ($user->hasRole('admin_layanan') && ($p->jenis === 'pinjam' || in_array($aksi, ['pakai', 'kembali'], true))),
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
        $p->tagihan()->create([
            'jumlah' => $tarif->biaya($p->mulai, $p->selesai), 'kode_tagihan' => nomor('tagihan'),
            'jatuh_tempo' => $jatuh->utc(), 'status' => 'menunggu', 'dibuat_oleh' => auth()->id(),
        ]);
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private static function jadwalAlternatif(Peminjaman $p, string $tanggal, string $sesi): array
    {
        $aset = Aset::lockForUpdate()->findOrFail($p->aset_id);
        self::pastikan($aset->aktif && ($p->jenis === 'sewa' ? $aset->bisa_disewa : $aset->bisa_dipinjam), 'Aset tidak tersedia.');
        [$mulai, $selesai] = self::rentang($tanggal, $sesi);
        self::pastikan(! $mulai->equalTo($p->mulai) || ! $selesai->equalTo($p->selesai), 'Pilih jadwal yang berbeda dari jadwal awal.');
        $kendala = self::cek($aset, $tanggal, $sesi, $p->id);
        self::pastikan(! $kendala, $kendala ?? '');

        return [$mulai, $selesai];
    }

    public static function jawab(Peminjaman $permohonan, string $idTawaran, bool $terima): void
    {
        DB::transaction(function () use ($permohonan, $idTawaran, $terima): void {
            $p = Peminjaman::lockForUpdate()->findOrFail($permohonan->id);
            $tawaran = $p->tawaran;
            self::pastikan($p->status === Status::Diajukan && ($tawaran['id'] ?? null) === $idTawaran, 'Tawaran telah berubah. Muat ulang halaman.');
            if ($terima) {
                [$p->mulai, $p->selesai] = self::jadwalAlternatif($p, $tawaran['tanggal'], $tawaran['sesi']);
            }
            $p->alasan = $terima ? 'Pemohon menerima jadwal baru.' : 'Pemohon memilih jadwal awal.';
            $p->tawaran = null;
            $p->save();
            audit('peminjaman.'.($terima ? 'terima_jadwal' : 'tolak_jadwal'), [
                'kode' => $p->kode, 'tanggal' => $tawaran['tanggal'], 'sesi' => $tawaran['sesi'],
            ]);
        }, 3);
    }

    public static function batalkanPemohon(Peminjaman $permohonan): void
    {
        DB::transaction(function () use ($permohonan): void {
            $p = Peminjaman::lockForUpdate()->findOrFail($permohonan->id);
            self::pastikan($p->dapatDibatalkan(), 'Permohonan ini tidak dapat dibatalkan lagi. Hubungi '.($p->jenis === 'sewa' ? 'Ketua Tim Umum.' : 'Layanan Terpadu.'));
            $p->update(['status' => Status::Batal, 'alasan' => 'Dibatalkan pemohon.', 'tawaran' => null]);
            audit('peminjaman.batal', ['kode' => $p->kode, 'id' => $p->id]);
        }, 3);
    }

    public static function proses(int $id, string $aksi, array $data): void
    {
        DB::transaction(function () use ($id, $aksi, $data) {
            $p = Peminjaman::lockForUpdate()->findOrFail($id);
            if (in_array($aksi, ['verifikasi', 'setujui', 'pakai'], true)) {
                $p->setRelation('aset', Aset::lockForUpdate()->findOrFail($p->aset_id));
            }
            $hak = $aksi === 'tolak' && $p->status === Status::Diverifikasi ? 'tolak_pejabat' : $aksi;
            abort_unless(self::boleh(auth()->user(), $p, $hak), 403);
            $alasan = $data['alasan'] ?? null;
            switch ($aksi) {
                case 'verifikasi':
                case 'setujui':
                    self::pastikan($p->status === ($aksi === 'verifikasi' ? Status::Diajukan : Status::Diverifikasi));
                    self::pastikan(! $p->tawaran, 'Tunggu jawaban pemohon atas tawaran jadwal.');
                    self::pastikan(! Agenda::libur($p->mulai->setTimezone(self::ZONA)->toDateString()), 'Layanan tutup pada tanggal ini.');
                    self::pastikan($p->aset->aktif && ! $p->selesai->isPast(), 'Aset tidak aktif atau sesi telah berakhir.');
                    self::pastikan(! self::bentrok($p->aset, $p->mulai, $p->selesai, $p->id), 'Jadwal bentrok dengan permohonan lain.');
                    if ($aksi === 'verifikasi' && $p->jenis === 'sewa' && ! $p->aset->tarif) {
                        $tarif = array_filter(Arr::only($data, ['harga', 'satuan', 'dasar_penetapan']));
                        self::pastikan(count($tarif) === 3, 'Isi tarif sewa, satuan dan dasar penetapannya terlebih dahulu.');
                        $p->aset->tarif()->create($tarif);
                        $p->aset->unsetRelation('tarif');
                    }
                    $p->alasan = null;
                    $p->status = $aksi === 'verifikasi' ? Status::Diverifikasi : Status::Disetujui;
                    if ($p->status === Status::Disetujui && $p->jenis === 'sewa') {
                        self::tagih($p);
                    }
                    break;
                case 'tawarkan':
                    self::pastikan($p->status === Status::Diajukan);
                    self::jadwalAlternatif($p, $data['tanggal'], $data['sesi']);
                    $p->tawaran = [
                        'id' => (string) Str::uuid(), 'tanggal' => $data['tanggal'],
                        'sesi' => $data['sesi'], 'alasan' => $alasan,
                    ];
                    $p->alasan = null;
                    break;
                case 'tolak':
                    self::pastikan($p->tentatif());
                    self::pastikan(filled($alasan), 'Tuliskan alasan penolakan.');
                    $p->status = Status::Ditolak;
                    $p->tawaran = null;
                    $p->alasan = $alasan;
                    break;
                case 'batalkan':
                    self::pastikan($p->status === Status::Disetujui && $p->dapatDibatalkan(), 'Permohonan yang sudah dibayar, dipakai, atau berakhir tidak dapat dibatalkan.');
                    self::pastikan(filled($alasan), 'Tuliskan alasan pembatalan.');
                    $p->status = Status::Batal;
                    $p->alasan = $alasan;
                    break;
                case 'bayar':
                case 'tolak_bukti':
                    $tagihan = $p->tagihan;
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
                    self::pastikan($p->status === Status::Disetujui && ($p->jenis === 'pinjam' || $p->tagihan?->status === 'terverifikasi'));
                    self::pastikan($p->aset->siapDiserahkan() > 0, 'Belum ada unit yang bisa diserahkan. Periksa aset dan pengembalian sebelumnya.');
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
        $kedaluwarsa = fn ($q) => $q->where('jatuh_tempo', '<', now())
            ->where(fn ($x) => $x->where(fn ($t) => $t->where('status', 'menunggu')->whereNull('bukti_path'))
                ->orWhere('status', 'ditolak'));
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
