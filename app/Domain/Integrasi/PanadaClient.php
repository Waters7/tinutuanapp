<?php

namespace App\Domain\Integrasi;

use App\Domain\Master\MahasiswaAlumni;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

final class PanadaClient implements SumberDataLulusan
{
    public function __construct(private ImporExcelLulusan $lokal, private TokenSambungan $token) {}

    public function cari(string $nim): ?object
    {
        if ($this->tersedia() && preg_match('/^[0-9]{5,20}$/D', $nim)) {
            $data = $this->ambil($nim);
            if ($data) {
                $this->simpan($nim, $data);
            }
        }

        return $this->lokal->cari($nim);
    }

    public function tersedia(): bool
    {
        return filled(config('tinutuan.panada')) && filled($this->token());
    }

    public function permintaan(int $sambung, int $tunggu): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('tinutuan.panada'), '/'))->acceptJson()->withToken((string) $this->token())
            ->withoutRedirecting()->connectTimeout($sambung)->timeout($tunggu);
    }

    /**
     * Prodi yang sama bisa memiliki kelas Reguler dan RPL dengan kode_prodi yang sama.
     *
     * @param  array<string, mixed>  $prodi
     */
    public static function kodeProdi(array $prodi): ?string
    {
        $kode = $prodi['kode_prodi'] ?? null;
        if (! is_scalar($kode) || blank($kode)) {
            return null;
        }

        return $kode.(($prodi['kelas'] ?? null) === 'RPL' ? '-RPL' : '');
    }

    private function token(): ?string
    {
        return $this->token->ambil('panada') ?? config('tinutuan.token');
    }

    /**
     * Data lulusan disimpan 10 menit. Gangguan sambungan hanya diingat 1 menit agar PANADA segera dicoba lagi.
     *
     * @return array<string, mixed>
     */
    private function ambil(string $nim): array
    {
        $kunci = 'panada:'.hash('sha256', $nim);
        $tersimpan = Cache::get($kunci);
        if (is_array($tersimpan)) {
            return $tersimpan;
        }

        $data = [];
        $detik = 60;
        try {
            $respons = $this->permintaan(1, 3)->get('/api/v1/lulusan/'.$nim);
            $isi = $respons->json('data');
            if ($respons->notFound()) {
                $detik = 600;
            } elseif ($respons->successful() && is_array($isi) && (string) ($isi['nim'] ?? '') === $nim && filled($isi['nama'] ?? null)) {
                $data = $this->petakan($isi);
                $detik = 600;
            }
        } catch (ConnectionException) {
        }
        Cache::put($kunci, $data, $detik);

        return $data;
    }

    /**
     * Ambil kolom yang diperlukan saja. IPK, predikat dan judul tugas akhir tidak disimpan.
     *
     * @param  array<string, mixed>  $isi
     * @return array{nama: string, prodi_kode: ?string, gelombang: ?string, tanggal_lulus: ?string, tahap_ijazah: string}
     */
    private function petakan(array $isi): array
    {
        $gelombang = is_array($isi['gelombang'] ?? null) ? $isi['gelombang'] : [];
        $tahap = (int) data_get($isi, 'tahap.kode', 0);

        return [
            'nama' => mb_substr((string) $isi['nama'], 0, 255),
            'prodi_kode' => self::kodeProdi(is_array($isi['prodi'] ?? null) ? $isi['prodi'] : []),
            'gelombang' => trim(($gelombang['nama'] ?? '').' '.($gelombang['tahun_akademik'] ?? '')) ?: null,
            'tanggal_lulus' => $gelombang['tanggal_lulus'] ?? null,
            'tahap_ijazah' => match (true) {
                ($isi['ijazah_diterima'] ?? false) === true => 'diambil',
                $tahap === 8 => 'siap_diambil',
                default => 'proses',
            },
        ];
    }

    /** @param array<string, mixed> $data */
    private function simpan(string $nim, array $data): void
    {
        $alumni = MahasiswaAlumni::firstOrNew(['nim' => $nim]);
        $lulus = $data['tanggal_lulus'] && $data['tanggal_lulus'] <= Carbon::now('Asia/Makassar')->toDateString();
        $baru = ['nama' => $data['nama'], 'gelombang' => $data['gelombang'] ?? $alumni->gelombang];

        if ($data['prodi_kode'] && $data['prodi_kode'] !== $alumni->prodi_kode && DB::table('prodi')->where('kode', $data['prodi_kode'])->exists()) {
            $baru['prodi_kode'] = $data['prodi_kode'];
        }
        if ($lulus) {
            $baru += ['status' => 'lulus', 'tahun_lulus' => (int) substr($data['tanggal_lulus'], 0, 4)];
        } elseif (! $alumni->exists) {
            $baru['status'] = 'aktif';
        }
        // Nomor manual berarti petugas sudah melihat ijazah asli, jadi tahap tidak diturunkan menjadi proses.
        if ($data['tahap_ijazah'] !== 'proses' || $alumni->sumber_nomor_ijazah !== 'manual') {
            $baru['tahap_ijazah'] = $data['tahap_ijazah'];
        }

        $alumni->fill($baru);
        if ($alumni->isDirty()) {
            $alumni->save();
        }
    }
}
