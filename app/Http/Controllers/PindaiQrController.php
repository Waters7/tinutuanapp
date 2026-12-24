<?php

namespace App\Http\Controllers;

use App\Http\Requests\PindaiQrRequest;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QRCodeException;
use ErrorException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class PindaiQrController
{
    public function __invoke(PindaiQrRequest $request): JsonResponse
    {
        $tujuan = $request->validated('tujuan');
        $jalur = match ($tujuan) {
            'aset' => '/panel/peminjaman',
            'booking' => '/booking/status',
            'kunjungan' => '/antrian/cek',
        };
        try {
            $isi = (new QRCode)->readFromFile($request->file('gambar')->path())->data;
        } catch (QRCodeException|ErrorException) {
            throw ValidationException::withMessages(['gambar' => 'QR tidak terbaca. Pilih foto yang lebih jelas atau masukkan kode.']);
        }

        $url = parse_url(trim($isi));
        if (($url['path'] ?? '') !== $jalur || ! in_array($url['scheme'] ?? '', ['http', 'https'], true)) {
            throw ValidationException::withMessages(['gambar' => 'QR tidak sesuai dengan layanan ini.']);
        }
        parse_str($url['query'] ?? '', $parameter);
        $kode = $parameter['kode'] ?? ($tujuan === 'aset' ? ($parameter['q'] ?? '') : '');
        $pola = $tujuan === 'aset' ? '~^[a-z0-9._/-]{3,100}$~iD' : '/^[a-z0-9-]{3,60}$/iD';
        if (! is_string($kode) || ! preg_match($pola, $kode)) {
            throw ValidationException::withMessages(['gambar' => 'Kode pada QR tidak valid.']);
        }

        return response()->json(['kode' => $kode])->header('Cache-Control', 'no-store');
    }
}
