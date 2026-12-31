<?php

namespace App\Domain\Integrasi;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/** Membaca pegawai dan mahasiswa aktif dari BRUDEL. TINUTUAN tidak pernah mengirim perubahan ke sana. */
final class BrudelClient
{
    private const HALAMAN = 100;

    public function __construct(private TokenSambungan $token) {}

    public function tersedia(): bool
    {
        return filled(config('tinutuan.brudel.url')) && filled($this->token());
    }

    /**
     * Hasil pencarian disimpan 10 menit. Gangguan sambungan hanya diingat 1 menit agar BRUDEL segera dicoba lagi.
     *
     * @return array{nama: string, prodi: ?string, aktif: bool}|array{}
     */
    public function mahasiswa(string $nim): array
    {
        if (! $this->tersedia() || ! preg_match('/^[0-9]{5,20}$/D', $nim)) {
            return [];
        }
        $kunci = 'brudel-mahasiswa:'.hash('sha256', $nim);
        $tersimpan = Cache::get($kunci);
        if (is_array($tersimpan)) {
            return $tersimpan;
        }
        [$data, $detik] = [[], 60];
        try {
            $respons = $this->permintaan(1, 3)->get('/api/v1/mahasiswa/'.$nim);
            $isi = $respons->json('data');
            if ($respons->notFound()) {
                $detik = 600;
            } elseif ($respons->successful() && is_array($isi) && (string) ($isi['nim'] ?? '') === $nim && filled($isi['nama'] ?? null)) {
                $detik = 600;
                $data = ['nama' => mb_substr((string) $isi['nama'], 0, 255), 'prodi' => data_get($isi, 'prodi.nama'), 'aktif' => ($isi['aktif'] ?? false) === true];
            }
        } catch (ConnectionException) {
        }
        Cache::put($kunci, $data, $detik);

        return $data;
    }

    /**
     * Semua pegawai, halaman demi halaman. Bila satu halaman gagal, tidak ada yang dikembalikan supaya data tidak terpotong.
     *
     * @return list<mixed>
     */
    public function pegawai(): array
    {
        $semua = [];
        $cursor = null;
        for ($halaman = 0; $halaman < self::HALAMAN; $halaman++) {
            try {
                $respons = $this->permintaan(3, 15)->get('/api/v1/pegawai', array_filter(['per_halaman' => 200, 'cursor' => $cursor]));
            } catch (ConnectionException) {
                throw ValidationException::withMessages(['brudel' => 'BRUDEL tidak dapat dihubungi. Data pegawai sebelumnya tetap dipakai.']);
            }
            if (! $respons->successful()) {
                throw ValidationException::withMessages(['brudel' => Sambungan::alasan('BRUDEL', $respons)]);
            }
            $data = $respons->json('data');
            $berikutnya = $respons->json('berikutnya');
            if (! is_array($data) || ! array_is_list($data) || ($berikutnya !== null && ! is_string($berikutnya))) {
                throw ValidationException::withMessages(['brudel' => 'Respons BRUDEL tidak valid. Data pegawai sebelumnya tetap dipakai.']);
            }
            array_push($semua, ...$data);
            if (blank($berikutnya)) {
                return $semua;
            }
            $cursor = $berikutnya;
        }

        throw ValidationException::withMessages(['brudel' => 'Daftar pegawai BRUDEL tidak berakhir. Data sebelumnya tetap dipakai.']);
    }

    private function token(): ?string
    {
        return $this->token->ambil('brudel') ?? config('tinutuan.brudel.token');
    }

    private function permintaan(int $sambung, int $tunggu): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('tinutuan.brudel.url'), '/'))->acceptJson()->withToken((string) $this->token())
            ->withoutRedirecting()->connectTimeout($sambung)->timeout($tunggu);
    }
}
