<?php

namespace App\Domain\Integrasi;

use App\Domain\Kalender\SinkronAgenda;
use App\Domain\Kunjungan\Layanan;
use App\Domain\Master\SinkronPegawai;
use App\Domain\Master\SinkronProdi;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/** Keadaan sambungan ke aplikasi lain. Tokennya diisi di halaman Integrasi atau di berkas .env dan tidak pernah ditampilkan. */
final class Sambungan
{
    /** Nama, data yang diambil, lalu petunjuk membuat token memakai tulisan yang tampil di aplikasi asalnya. */
    public const APLIKASI = [
        'panada' => ['PANADA', 'Data lulusan, program studi, serta agenda yudisium dan wisuda', [
            'menu' => 'Pengaturan, lalu Integrasi Aplikasi', 'batas_ip' => true,
            'izin' => ['Prodi dan jurusan', 'Agenda yudisium, sumpah profesi, dan wisuda', 'Lulusan dan tahap ijazah'],
        ]],
        'brudel' => ['BRUDEL', 'Data pegawai dan mahasiswa aktif', [
            'menu' => 'Pengelolaan Sistem, lalu Integrasi Aplikasi', 'batas_ip' => false,
            'izin' => ['Daftar dosen dan tendik', 'Mahasiswa menurut NIM'],
        ]],
        'info_spmb' => ['Info SPMB', 'Jadwal penerimaan mahasiswa baru', [
            'menu' => 'Integrasi aplikasi', 'batas_ip' => true,
            'izin' => ['Agenda SPMB'],
        ]],
    ];

    public function __construct(
        private PanadaClient $panada, private BrudelClient $brudel, private SinkronAgenda $agenda,
        private SinkronProdi $prodi, private SinkronPegawai $pegawai, private TokenSambungan $token,
    ) {}

    public function terhubung(string $kode): bool
    {
        return match ($kode) {
            'panada' => $this->panada->tersedia(),
            'brudel' => $this->brudel->tersedia(),
            default => $this->agenda->tersedia($kode),
        };
    }

    /**
     * @return list<array{kode: string, nama: string, isi: string, petunjuk: array{menu: string, batas_ip: bool, izin: list<string>}, alamat: string, keadaan: 'belum'|'gagal'|'terhubung', waktu: ?string, catatan: ?string, tersimpan: ?string}>
     */
    public function daftar(): array
    {
        $hasil = DB::table('sambungan')->get()->keyBy('kode');
        $token = $this->token->tercatat();

        return array_map(function (string $kode, array $aplikasi) use ($hasil, $token): array {
            [$nama, $isi, $petunjuk] = $aplikasi;
            [$terakhir, $isian] = [$hasil->get($kode), $token->get($kode)];

            return compact('kode', 'nama', 'isi', 'petunjuk') + [
                'alamat' => $this->alamat($kode),
                'keadaan' => match (true) {
                    ! $this->terhubung($kode) => 'belum',
                    $terakhir && ! $terakhir->berhasil => 'gagal',
                    default => 'terhubung',
                },
                'waktu' => $terakhir ? Layanan::waktu($terakhir->diperiksa_pada, 'j F, H.i').' WITA' : null, 'catatan' => $terakhir?->catatan,
                'tersimpan' => $isian ? ($isian->oleh ? 'oleh '.$isian->oleh.' ' : '').'pada '.Layanan::waktu($isian->disimpan_pada, 'j F Y, H.i').' WITA' : null,
            ];
        }, array_keys(self::APLIKASI), self::APLIKASI);
    }

    /** Mengambil data terbaru dan mencatat hasilnya, termasuk saat gagal. */
    public function segarkan(string $kode): string
    {
        try {
            $catatan = match ($kode) {
                'panada' => $this->prodi->jalankan().' prodi baru, '.$this->agenda->jalankan('panada').' agenda',
                'brudel' => $this->pegawai->jalankan().' pegawai diperbarui',
                default => $this->agenda->jalankan($kode).' agenda',
            };
        } catch (ValidationException $e) {
            $this->catat($kode, false, $e->getMessage());

            throw $e;
        }
        $this->catat($kode, true, $catatan);

        return $catatan;
    }

    /**
     * Menyimpan token lalu langsung mengambil datanya. Token yang ditolak tidak disimpan supaya token lama tetap dipakai.
     * Pada kegagalan lain token tetap disimpan, karena aplikasi asal hanya menampilkannya sekali.
     */
    public function hubungkan(string $kode, #[SensitiveParameter] string $token): string
    {
        [$nama] = self::APLIKASI[$kode];
        if ($this->ditolak($kode, $token)) {
            throw ValidationException::withMessages(['token' => "$nama menolak token ini. Salin ulang tokennya, atau buat token baru di $nama."]);
        }
        $this->token->simpan($kode, $token);
        try {
            return $this->segarkan($kode);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['integrasi' => "Token $nama sudah disimpan, tetapi datanya belum dapat diambil. ".$e->getMessage()]);
        }
    }

    /** Data yang sudah diambil tidak ikut dihapus. */
    public function putuskan(string $kode): void
    {
        $this->token->hapus($kode);
        DB::table('sambungan')->where('kode', $kode)->delete();
    }

    /** Arti penolakan aplikasi asal. Pada 403 kalimatnya diteruskan karena menyebut izin atau alamat IP yang kurang. */
    public static function alasan(string $nama, Response $respons): string
    {
        $rincian = $respons->json('pesan') ?? $respons->json('message');

        return match (true) {
            $respons->unauthorized() => "$nama menolak token TINUTUAN. Buat token baru di $nama, lalu tempel di Pengaturan bagian Integrasi.",
            $respons->forbidden() => is_string($rincian) && filled($rincian) ? "$nama menolak permintaan ini. ".Str::limit($rincian, 150) : "$nama menolak permintaan ini. Periksa izin tokennya.",
            $respons->notFound() => "$nama belum menyediakan data untuk aplikasi lain. Pasang versi terbaru $nama dulu.",
            $respons->tooManyRequests() => "$nama membatasi banyaknya permintaan. Coba lagi beberapa menit lagi.",
            $respons->serverError() => "$nama sedang bermasalah (kode {$respons->status()}). Coba lagi nanti.",
            default => "Jawaban $nama tidak dapat dibaca (kode {$respons->status()}).",
        };
    }

    private function alamat(string $kode): string
    {
        return rtrim(match ($kode) {
            'panada' => (string) config('tinutuan.panada'),
            'brudel' => (string) config('tinutuan.brudel.url'),
            default => Str::before((string) config("tinutuan.agenda.$kode.url"), '/api/v1/'),
        }, '/');
    }

    private function ditolak(string $kode, #[SensitiveParameter] string $token): bool
    {
        $url = match ($kode) {
            'panada' => $this->alamat($kode).'/api/v1/prodi',
            'brudel' => $this->alamat($kode).'/api/v1/pegawai?per_halaman=1',
            default => (string) config("tinutuan.agenda.$kode.url"),
        };
        try {
            return Http::acceptJson()->withToken($token)->withoutRedirecting()->connectTimeout(3)->timeout(10)->get($url)->unauthorized();
        } catch (ConnectionException) {
            return false;
        }
    }

    private function catat(string $kode, bool $berhasil, string $catatan): void
    {
        DB::table('sambungan')->upsert([['kode' => $kode, 'berhasil' => $berhasil, 'catatan' => mb_substr($catatan, 0, 255), 'diperiksa_pada' => now('UTC')]], ['kode']);
    }
}
