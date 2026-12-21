<?php

namespace App\Domain\Integrasi;

use App\Domain\Master\MahasiswaAlumni;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class PanadaClient implements SumberDataLulusan
{
    public function __construct(private ImporExcelLulusan $lokal) {}

    public function cari(string $nim): ?object
    {
        $url = config('tinutuan.panada');
        if ($url && config('tinutuan.token')) {
            $data = Cache::remember('panada:'.hash('sha256', $nim), 600, function () use ($url, $nim) {
                try {
                    $response = Http::acceptJson()->withToken(config('tinutuan.token'))->connectTimeout(1)->timeout(3)
                        ->get(rtrim($url, '/').'/api/v1/lulusan/'.rawurlencode($nim));
                    if (! $response->successful()) {
                        return [];
                    }
                    $data = $response->json('data') ?? $response->json();
                    if (! is_array($data) || (string) ($data['nim'] ?? '') !== $nim || empty($data['nama'])) {
                        return [];
                    }

                    return collect($data)->only(['nama', 'prodi_kode', 'gelombang', 'tahap_ijazah', 'nomor_ijazah'])
                        ->filter(fn ($v) => is_scalar($v) && mb_strlen($v) <= 255)->all();
                } catch (ConnectionException) {
                    return [];
                }
            });
            if ($data) {
                $alumni = MahasiswaAlumni::firstOrNew(['nim' => $nim]);
                if ($alumni->sumber_nomor_ijazah === 'manual' || empty($data['nomor_ijazah'])) {
                    unset($data['nomor_ijazah']);
                } else {
                    $data['sumber_nomor_ijazah'] = 'panada';
                }
                $alumni->fill($data + ['status' => 'lulus'])->save();
            }
        }

        return $this->lokal->cari($nim);
    }
}
