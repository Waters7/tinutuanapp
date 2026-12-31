<?php

namespace App\Domain\Kunjungan;

use App\Domain\Aset\KelolaPinjaman;
use App\Domain\Aset\Peminjaman;
use App\Domain\Aset\Status;
use App\Domain\Kalender\Agenda;
use App\Domain\Master\JamOperasional;
use App\Domain\Master\Pegawai;
use App\Domain\Master\Perangkat;
use App\Domain\Paket\Paket;
use App\Domain\Paket\StatusPaket;
use App\Domain\Surat\SuratMasuk;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder as Kueri;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Halaman kerja resepsionis. Isinya yang biasa ditanyakan di meja depan, dengan satu pencarian untuk semuanya. */
class PusatInformasi
{
    /** Banyaknya hasil pencarian untuk tiap jenis data. */
    private const HASIL = 6;

    public function __invoke(Request $request): View
    {
        $cari = trim((string) ($request->validate(['cari' => 'nullable|string|max:100'])['cari'] ?? ''));
        $kini = CarbonImmutable::now('Asia/Makassar');
        $awal = $kini->startOfDay()->utc();
        $paket = Paket::where('status', StatusPaket::BelumDiambil->value);

        return view('kunjungan.informasi', Layanan::status() + [
            'kini' => $kini, 'cari' => $cari, 'hasil' => mb_strlen($cari) > 1 ? $this->cari($cari, $kini) : null, 'berupaNim' => self::nim($cari) !== null,
            'kiosk' => Perangkat::kiosk($request) !== null,
            'tamu' => $this->booking($kini, $kini)->get()->sortBy(fn (object $b): bool => $b->status === 'hadir')->values(),
            'berkunjung' => DB::table('kunjungan')->whereNull('deleted_at')->whereNull('waktu_keluar')->where('waktu_masuk', '>=', $awal)->count(),
            'jumlahPaket' => (clone $paket)->count(), 'paketLama' => (clone $paket)->where('tiba_pada', '<', now()->subDays(3))->count(),
            'suratBelumArsip' => SuratMasuk::whereNull('diarsipkan_pada')->count(),
            'ruangan' => self::ruangan($kini),
            'agenda' => Agenda::where('jenis', '!=', 'spmb')->where('selesai', '>=', $kini->toDateString())->orderBy('mulai')->limit(4)->get(['judul', 'mulai', 'selesai', 'memblokir_layanan']),
            'spmb' => self::spmb($kini), 'situsSpmb' => Str::before((string) config('tinutuan.agenda.info_spmb.url'), '/api/'),
            'jam' => JamOperasional::ringkas(),
        ]);
    }

    /** Tanpa pilihan, yang tampil hanya pimpinan di setiap unit karena merekalah yang paling sering ditanyakan tamu. */
    public function pegawai(Request $request): View
    {
        $data = $request->validate(['cari' => 'nullable|string|max:100', 'unit' => 'nullable|string|max:255']);
        $cari = trim((string) ($data['cari'] ?? ''));
        $unit = $cari === '' ? ($data['unit'] ?? null) : null;
        $kelompok = fn (Collection $daftar): Collection => Pegawai::urutkan($daftar)->toBase()
            ->groupBy(fn (Pegawai $p): string => $p->unitKerja?->nama ?? 'Belum ada unit')
            ->sortBy(fn (Collection $isi, string $nama): array => [$isi->first()->tingkat(), $nama]);
        $semua = Pegawai::with('unitKerja:id,nama')->where('aktif', true)->get();
        $perUnit = $kelompok($semua);
        $pimpinan = $semua->filter->pimpinan();

        return view('kunjungan.daftar-pegawai', [
            'cari' => $cari, 'unit' => $unit, 'jumlah' => $semua->count(), 'jumlahPimpinan' => $pimpinan->count(), 'perUnit' => $perUnit->map->count(),
            'kelompok' => match (true) {
                $cari !== '' => $kelompok(Pegawai::with('unitKerja:id,nama')->where('aktif', true)->cari($cari)->get()),
                $unit !== null => $perUnit->only([$unit]),
                default => $kelompok($pimpinan),
            },
        ]);
    }

    /** Dipakai saat tamu yang sudah booking datang tanpa membuka QR-nya. */
    public function datang(int $id): RedirectResponse
    {
        $booking = DB::table('booking as b')->join('pengunjung as t', 't.id', '=', 'b.pengunjung_id')->whereNull('b.deleted_at')->where('b.id', $id)->first(['b.kode', 't.nama']);
        abort_unless($booking, 404);
        $kunjungan = Janji::hadir($booking->kode);
        $nomor = DB::table('antrian')->where('kunjungan_id', $kunjungan->id)->value('kode_tampil');

        return back()->with('success', 'Kedatangan '.$booking->nama.' tercatat.'.($nomor ? ' Nomor antriannya '.$nomor.'.' : ''));
    }

    /**
     * Ruangan yang masih dipakai atau akan dipakai hari ini.
     *
     * @return Collection<int, array{jam: string, ruangan: string, judul: string}>
     */
    public static function ruangan(CarbonImmutable $kini): Collection
    {
        $hari = $kini->setTimezone(KelolaPinjaman::ZONA);

        return Peminjaman::query()->join('aset', 'aset.id', '=', 'peminjaman.aset_id')
            ->where('aset.aktif', true)->where('aset.jenis', 'ruangan')
            ->whereIn('peminjaman.status', [Status::Disetujui, Status::Dipakai])
            ->whereBetween('peminjaman.mulai', [$hari->startOfDay()->utc(), $hari->endOfDay()->utc()])
            ->where('peminjaman.selesai', '>', $hari->utc())
            ->orderBy('peminjaman.mulai')->orderBy('aset.nama')
            ->get(['peminjaman.mulai', 'peminjaman.selesai', 'peminjaman.keperluan', 'aset.nama as ruangan'])
            ->map(fn (Peminjaman $jadwal): array => [
                'jam' => $jadwal->mulai->setTimezone(KelolaPinjaman::ZONA)->format('H.i').'–'.$jadwal->selesai->setTimezone(KelolaPinjaman::ZONA)->format('H.i'),
                'ruangan' => $jadwal->ruangan,
                'judul' => $jadwal->keperluan,
            ])->toBase();
    }

    /**
     * Tahap penerimaan mahasiswa baru yang sedang berjalan atau akan datang, menurut jalurnya. Info SPMB menulis judulnya
     * sebagai tahap, koma, lalu jalur dan tahunnya.
     *
     * @return Collection<string, Collection<int, Agenda>>
     */
    private static function spmb(CarbonImmutable $kini): Collection
    {
        return Agenda::where('jenis', 'spmb')->where('selesai', '>=', $kini->toDateString())->orderBy('mulai')->orderBy('selesai')->get(['judul', 'mulai', 'selesai'])
            ->toBase()->each(fn (Agenda $a) => $a->tahap = Str::beforeLast($a->judul, ', '))
            ->groupBy(fn (Agenda $a): string => Str::afterLast($a->judul, ', '));
    }

    /** Nomor HP juga berupa angka, jadi yang berawalan 0 atau 628 tidak ditanyakan ke PANADA dan BRUDEL. */
    private static function nim(string $kata): ?string
    {
        $angka = (string) preg_replace('/\s+/', '', $kata);

        return preg_match('/^(?!628)[1-9][0-9]{4,19}$/D', $angka) ? $angka : null;
    }

    /** Booking yang belum dikonfirmasi ikut tampil supaya tamunya dapat diberi tahu di meja depan. */
    private function booking(CarbonImmutable $dari, CarbonImmutable $sampai): Builder
    {
        return DB::table('booking as b')->join('pengunjung as t', 't.id', '=', 'b.pengunjung_id')
            ->leftJoin('pegawai as p', 'p.id', '=', 'b.pegawai_tujuan_id')->leftJoin('jenis_layanan as j', 'j.id', '=', 'b.jenis_layanan_id')
            ->whereNull('b.deleted_at')->whereIn('b.status', ['menunggu', 'disetujui', 'dijadwalkan_ulang', 'hadir'])
            ->whereRaw('coalesce(b.jadwal_final, b.jadwal_usulan) between ? and ?', [$dari->startOfDay()->utc()->toDateTimeString(), $sampai->endOfDay()->utc()->toDateTimeString()])
            ->orderByRaw('coalesce(b.jadwal_final, b.jadwal_usulan)')->orderBy('b.id')
            ->select(['b.id', 'b.kode', 'b.status', 't.nama', 't.instansi', DB::raw('coalesce(b.jadwal_final, b.jadwal_usulan) as jadwal'),
                DB::raw("coalesce(p.nama, b.tujuan_lain, j.nama, 'Layanan Terpadu') as tujuan")]);
    }

    /** @return array<string, Collection<int, mixed>> hasil menurut jenisnya, tanpa jenis yang kosong */
    private function cari(string $kata, CarbonImmutable $kini): array
    {
        $mirip = '%'.$kata.'%';
        $nomor = (string) preg_replace('/^(62|0)/', '', (string) preg_replace('/\D+/', '', $kata));
        $nim = self::nim($kata);

        return array_filter([
            'mahasiswa' => collect([$nim ? lulusan($nim) : null])->filter(),
            'booking' => $this->booking($kini, $kini->addDays(14))->where(fn (Builder $q) => $q->whereLike('t.nama', $mirip)->orWhereLike('t.instansi', $mirip)
                ->orWhereLike('b.kode', $mirip)->orWhereLike('p.nama', $mirip)->orWhereLike('b.tujuan_lain', $mirip))->limit(self::HASIL)->get(),
            'kunjungan' => DB::table('kunjungan as k')->join('pengunjung as t', 't.id', '=', 'k.pengunjung_id')->leftJoin('pegawai as p', 'p.id', '=', 'k.pegawai_tujuan_id')
                ->leftJoin('antrian as a', fn ($q) => $q->on('a.kunjungan_id', '=', 'k.id')->whereNull('a.deleted_at'))->leftJoin('loket as l', 'l.id', '=', 'a.loket_id')
                ->whereNull('k.deleted_at')->where('k.waktu_masuk', '>=', $kini->startOfDay()->utc())
                ->where(fn (Builder $q) => $q->whereLike('t.nama', $mirip)->orWhereLike('k.kode', $mirip)->orWhereLike('a.kode_tampil', $mirip)->orWhereLike('t.nim', $mirip))
                ->latest('a.id')->latest('k.id')->limit(self::HASIL)
                ->get(['k.kode', 'k.waktu_masuk', 'k.waktu_keluar', 't.nama', DB::raw('coalesce(p.nama, k.tujuan_lain, k.keperluan) as tujuan'), 'a.kode_tampil', 'a.status', 'l.nama as loket']),
            'paket' => Paket::where('status', StatusPaket::BelumDiambil->value)->where(fn (Kueri $q) => $q->whereLike('nama_penerima', $mirip)->orWhereLike('kode', $mirip)
                ->when(strlen($nomor) > 3, fn (Kueri $hp): Kueri => $hp->orWhereLike('no_hp', '%'.$nomor.'%')))->oldest('tiba_pada')->limit(self::HASIL)->get(),
            'surat' => SuratMasuk::where(fn (Kueri $q) => $q->whereLike('nomor_surat', $mirip)->orWhereLike('nomor_agenda', $mirip)->orWhereLike('asal', $mirip)
                ->orWhereLike('perihal', $mirip)->orWhereLike('kepada', $mirip))->latest('id')->limit(self::HASIL)->get(),
            'pegawai' => Pegawai::urutkan(Pegawai::with('unitKerja:id,nama')->where('aktif', true)->cari($kata)->get()),
        ], fn (Collection $isi): bool => $isi->isNotEmpty());
    }
}
