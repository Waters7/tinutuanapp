<?php

namespace App\Domain\Kalender;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class SinkronAgenda
{
    public const SUMBER = ['panada' => 'PANADA', 'info_spmb' => 'Info SPMB'];

    public function tersedia(string $sumber): bool
    {
        return isset(self::SUMBER[$sumber]) && filled(config("tinutuan.agenda.$sumber.url"))
            && ($sumber !== 'panada' || filled(config('tinutuan.agenda.panada.token')));
    }

    public function jalankan(string $sumber): int
    {
        if (! $this->tersedia($sumber)) {
            throw ValidationException::withMessages(['agenda' => 'Sumber kalender belum dikonfigurasi.']);
        }

        $nama = self::SUMBER[$sumber];
        $url = config("tinutuan.agenda.$sumber.url");
        $token = config("tinutuan.agenda.$sumber.token");
        $permintaan = Http::acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(10);
        if (filled($token)) {
            $permintaan->withToken($token);
        }

        try {
            $hasil = $permintaan->get($url);
        } catch (ConnectionException) {
            throw ValidationException::withMessages(['agenda' => "$nama tidak dapat dihubungi. Jadwal sebelumnya tetap tersedia."]);
        }

        $baris = $hasil->json('data') ?? $hasil->json();
        if (! $hasil->successful() || ! is_array($baris) || ! array_is_list($baris)) {
            throw ValidationException::withMessages(['agenda' => "Respons $nama tidak valid. Kalender belum diperbarui."]);
        }

        $daftar = [];
        foreach ($baris as $i => $isi) {
            if (! is_array($isi)) {
                $this->tidakValid($nama, $i);
            }
            $ref = $isi['id'] ?? $isi['ref_eksternal'] ?? null;
            $jenis = $isi['jenis'] ?? ($sumber === 'info_spmb' ? 'spmb' : null);
            $diizinkan = $sumber === 'info_spmb' ? ['spmb'] : ['yudisium', 'sumpah_profesi', 'wisuda'];
            if ((! is_string($ref) && ! is_int($ref)) || blank($ref) || mb_strlen((string) $ref) > 255
                || isset($daftar[$ref]) || ! in_array($jenis, $diizinkan, true)) {
                $this->tidakValid($nama, $i);
            }
            $validasi = Validator::make([
                'judul' => $isi['judul'] ?? null,
                'jenis' => $jenis,
                'mulai' => $isi['mulai'] ?? null,
                'selesai' => $isi['selesai'] ?? $isi['mulai'] ?? null,
                'prodi_kode' => $isi['prodi_kode'] ?? null,
                'warna' => Agenda::WARNA[$jenis],
                'memblokir_layanan' => $isi['memblokir_layanan'] ?? false,
            ], Agenda::aturan());
            if ($validasi->fails()) {
                $this->tidakValid($nama, $i);
            }
            $daftar[$ref] = $validasi->validated() + ['sumber' => $sumber, 'ref_eksternal' => (string) $ref];
        }

        DB::transaction(function () use ($daftar, $sumber): void {
            foreach (array_chunk($daftar, 100) as $bagian) {
                Agenda::upsert($bagian, ['sumber', 'ref_eksternal'], ['judul', 'jenis', 'mulai', 'selesai', 'prodi_kode', 'warna', 'memblokir_layanan']);
            }
            if ($sumber === 'panada') {
                // PANADA selalu mengirim daftar lengkap: agenda yang hilang berarti batal atau tanggalnya belum pasti.
                Agenda::withTrashed()->where('sumber', $sumber)->whereNotIn('ref_eksternal', array_map(strval(...), array_keys($daftar)))->forceDelete();
            }
            audit('kalender.sinkron', ['sumber' => $sumber, 'jumlah' => count($daftar)]);
        });

        return count($daftar);
    }

    private function tidakValid(string $nama, int $index): never
    {
        $nomor = $index + 1;
        throw ValidationException::withMessages(['agenda' => "Agenda $nama pada baris $nomor tidak valid atau ganda. Tidak ada jadwal yang diubah."]);
    }
}
