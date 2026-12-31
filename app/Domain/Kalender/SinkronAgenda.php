<?php

namespace App\Domain\Kalender;

use App\Domain\Integrasi\Sambungan;
use App\Domain\Integrasi\TokenSambungan;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class SinkronAgenda
{
    public const SUMBER = ['panada' => 'PANADA', 'info_spmb' => 'Info SPMB'];

    public function __construct(private TokenSambungan $token) {}

    public function tersedia(string $sumber): bool
    {
        return isset(self::SUMBER[$sumber]) && filled(config("tinutuan.agenda.$sumber.url")) && filled($this->token($sumber));
    }

    public function jalankan(string $sumber): int
    {
        if (! $this->tersedia($sumber)) {
            throw ValidationException::withMessages(['agenda' => 'Sumber kalender ini belum terhubung. Tempel tokennya di Pengaturan bagian Integrasi.']);
        }

        $nama = self::SUMBER[$sumber];
        try {
            $hasil = Http::acceptJson()->withToken((string) $this->token($sumber))->withoutRedirecting()->connectTimeout(3)->timeout(10)
                ->get(config("tinutuan.agenda.$sumber.url"));
        } catch (ConnectionException) {
            throw ValidationException::withMessages(['agenda' => "$nama tidak dapat dihubungi. Jadwal sebelumnya tetap tersedia."]);
        }

        if (! $hasil->successful()) {
            throw ValidationException::withMessages(['agenda' => Sambungan::alasan($nama, $hasil)]);
        }
        $baris = $hasil->json('data') ?? $hasil->json();
        if (! is_array($baris) || ! array_is_list($baris)) {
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
                'memblokir_layanan' => $isi['memblokir_layanan'] ?? 0,
            ], Agenda::aturan());
            if ($validasi->fails()) {
                $this->tidakValid($nama, $i);
            }
            $daftar[$ref] = ['memblokir_layanan' => (int) $validasi->validated()['memblokir_layanan'], 'sumber' => $sumber, 'ref_eksternal' => (string) $ref] + $validasi->validated();
        }

        DB::transaction(function () use ($daftar, $sumber): void {
            $kolom = ['judul', 'jenis', 'mulai', 'selesai', 'prodi_kode', 'warna', 'memblokir_layanan'];
            $tercatat = Agenda::withTrashed()->where('sumber', $sumber)->get()->keyBy('ref_eksternal');
            $berubah = array_filter($daftar, function (array $isi) use ($kolom, $tercatat): bool {
                $lama = $tercatat->get($isi['ref_eksternal']);

                return ! $lama || array_map(fn (string $nama): string => (string) $lama->$nama, $kolom) !== array_map(fn (string $nama): string => (string) $isi[$nama], $kolom);
            });
            foreach (array_chunk($berubah, 100) as $bagian) {
                Agenda::upsert($bagian, ['sumber', 'ref_eksternal'], $kolom);
            }
            // Kedua sumber selalu mengirim daftar lengkap: agenda yang hilang berarti batal atau tanggalnya belum pasti.
            $dihapus = Agenda::withTrashed()->where('sumber', $sumber)->whereNotIn('ref_eksternal', array_map(strval(...), array_keys($daftar)))->forceDelete();
            if ($berubah || $dihapus) {
                audit('kalender.sinkron', ['sumber' => $sumber, 'jumlah' => count($berubah) + $dihapus]);
            }
        });

        return count($daftar);
    }

    private function token(string $sumber): ?string
    {
        return $this->token->ambil($sumber) ?? config("tinutuan.agenda.$sumber.token");
    }

    private function tidakValid(string $nama, int $index): never
    {
        $nomor = $index + 1;
        throw ValidationException::withMessages(['agenda' => "Agenda $nama pada baris $nomor tidak valid atau ganda. Tidak ada jadwal yang diubah."]);
    }
}
