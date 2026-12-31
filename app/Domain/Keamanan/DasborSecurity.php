<?php

namespace App\Domain\Keamanan;

use App\Domain\Master\PosJaga;
use App\Domain\Paket\Paket;
use App\Domain\Paket\StatusPaket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Dasbor yang isinya hanya urusan jaga. Petugas melihat posnya sendiri, sedangkan kepala keamanan melihat semua pos. */
class DasborSecurity
{
    /** Banyaknya hari ke depan yang ditampilkan. */
    private const HARI = 7;

    /** Banyaknya baris pada tiap daftar. Selebihnya dibuka di menunya. */
    private const BARIS = 5;

    public function __invoke(Request $request): View
    {
        $kini = CarbonImmutable::now('Asia/Makassar');

        return $request->user()->can('kelola keamanan') ? $this->semuaPos($kini) : $this->satuPos($request->user(), $kini);
    }

    private function satuPos(User $user, CarbonImmutable $kini): View
    {
        $pos = PetugasJaga::posSekarang($user);
        $kampus = in_array($pos?->nama, Paket::LOKASI, true) ? $pos->nama : null;
        $paket = Paket::where('status', StatusPaket::BelumDiambil->value)->when($kampus, fn (Builder $query): Builder => $query->where('lokasi', $kampus));

        return view('layanan.dasbor-security', [
            'kini' => $kini, 'kepala' => false, 'pos' => $pos, 'nama' => $user->name,
            'tugas' => $this->tugas($user->name, $kini),
            'pekan' => JadwalJaga::milik($user->name, $kini, self::HARI),
            'penjagaan' => $pos ? $this->penjagaan(collect([$pos->id => $pos->nama]), $kini) : [],
            'jumlahPaket' => (clone $paket)->count(), 'paket' => $paket->oldest('tiba_pada')->limit(self::BARIS)->get(),
            'laporan' => Laporan::with('pos:id,nama')->when($pos, fn (Builder $query): Builder => $query->where('pos_jaga_id', $pos->id))->latest('waktu_kejadian')->limit(self::BARIS)->get(),
            'cctv' => $this->cctv($kampus),
        ]);
    }

    private function semuaPos(CarbonImmutable $kini): View
    {
        $semuaPos = PosJaga::where('aktif', true)->orderBy('id')->pluck('nama', 'id');
        $baru = Laporan::where('status', StatusLaporan::Baru->value);
        $petugas = PetugasJaga::where('aktif', true)->get(['id', 'no_wa', 'terakhir_masuk']);

        return view('layanan.dasbor-security', [
            'kini' => $kini, 'kepala' => true,
            'penjagaan' => $this->penjagaan($semuaPos, $kini),
            'belumTerisi' => JadwalJaga::belumTerisi($semuaPos, $kini, self::HARI),
            'jumlahLaporan' => (clone $baru)->count(), 'jumlahBerat' => (clone $baru)->where('tingkat', 'berat')->count(),
            'laporan' => $baru->with(['pos:id,nama', 'berita:id,laporan_kejadian_id'])->orderByRaw("case when tingkat = 'berat' then 0 else 1 end")->latest('waktu_kejadian')->limit(self::BARIS)->get(),
            'jumlahPetugas' => $petugas->count(), 'tanpaNomor' => $petugas->whereNull('no_wa')->count(), 'belumMasuk' => $petugas->whereNull('terakhir_masuk')->count(),
            'cctv' => $this->cctv(null),
        ]);
    }

    /**
     * Shift yang sedang dijalani petugas ini dan shift berikutnya. Jadwal kemarin ikut dibaca karena shift malam berakhir pagi.
     *
     * @return array{sedang: array{nama: string, selesai: CarbonImmutable}|null, berikut: array{nama: string, mulai: CarbonImmutable}|null}
     */
    private function tugas(string $nama, CarbonImmutable $kini): array
    {
        $shift = ShiftJaga::aktif();
        $hasil = ['sedang' => null, 'berikut' => null];
        foreach (JadwalJaga::milik($nama, $kini->subDay(), self::HARI + 1) as $tanggal => $kode) {
            if (! isset($shift[$kode])) {
                continue;
            }
            [$mulai, $selesai] = ShiftJaga::rentang($shift[$kode], CarbonImmutable::parse($tanggal, 'Asia/Makassar'));
            if ($mulai->lte($kini) && $selesai->gt($kini)) {
                $hasil['sedang'] = ['nama' => $shift[$kode]['nama'], 'selesai' => $selesai];
            } elseif ($mulai->gt($kini)) {
                $hasil['berikut'] = ['nama' => $shift[$kode]['nama'], 'mulai' => $mulai];
                break;
            }
        }

        return $hasil;
    }

    /**
     * @param  Collection<int, string>  $semuaPos  nama pos menurut id
     * @return list<array{pos: string, sekarang: string, berikut: string, mulai: ?CarbonImmutable, shift: ?string}>
     */
    private function penjagaan(Collection $semuaPos, CarbonImmutable $kini): array
    {
        $sekarang = JadwalJaga::bertugas($kini);
        $berikut = ShiftJaga::berikutnya($kini);
        $penerus = $berikut ? JadwalJaga::petugas($berikut['kode'], $berikut['mulai']) : collect();

        return $semuaPos->map(fn (string $nama, int $id): array => [
            'pos' => $nama, 'sekarang' => $sekarang->get($id, collect())->implode(', '), 'berikut' => $penerus->get($id, collect())->implode(', '),
            'mulai' => $berikut['mulai'] ?? null, 'shift' => $berikut['nama'] ?? null,
        ])->values()->all();
    }

    /** @return Collection<int, AksesCctv> pengajuan yang sudah disetujui dan menunggu diserahkan petugas */
    private function cctv(?string $kampus): Collection
    {
        return AksesCctv::where('status', StatusCctv::Disetujui->value)->when($kampus, fn (Builder $query): Builder => $query->where('lokasi', $kampus))
            ->oldest('diputuskan_pada')->limit(self::BARIS)->get();
    }
}
