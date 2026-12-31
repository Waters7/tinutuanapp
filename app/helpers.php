<?php

use App\Domain\Integrasi\PengirimWhatsapp;
use App\Domain\Integrasi\SumberDataLulusan;
use App\Domain\Master\Penomoran;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;

function nomor(string $jenis, ?string $awalan = null): string
{
    return app(Penomoran::class)->buat($jenis, $awalan);
}
function audit(string $aksi, array $data = []): void
{
    activity()->withProperties($data)->log($aksi);
}
function lulusan(string $nim): ?object
{
    return app(SumberDataLulusan::class)->cari($nim);
}
function unggah(UploadedFile $file, string $folder): string
{
    Validator::make(['berkas' => $file], ['berkas' => 'required|file|max:10240|mimes:jpg,jpeg,png,webp,pdf,xlsx|extensions:jpg,jpeg,png,webp,pdf,xlsx'])->validate();
    if (str_starts_with($file->getMimeType(), 'image/')) {
        $size = @getimagesize($file->getRealPath());
        abort_unless($size && $size[0] * $size[1] <= 24000000, 422, 'Resolusi foto terlalu besar.');
        $foto = ImageManager::gd()->read($file->getRealPath())->scaleDown(width: 1600)->toJpeg(82, strip: true);
        $path = $folder.'/'.Str::uuid().'.jpg';
        throw_unless(Storage::disk('local')->put($path, (string) $foto), RuntimeException::class, 'Foto gagal disimpan.');

        return $path;
    }
    $path = $file->store($folder, 'local');
    throw_unless($path, RuntimeException::class, 'Berkas gagal disimpan.');

    return $path;
}
function berkas(string $path): string
{
    return URL::temporarySignedRoute('berkas', now()->addMinutes(15), ['path' => $path, 'uid' => auth()->id() ?? 0]);
}
function whatsapp(string $modul, int $id, ?string $hp, array $data): ?string
{
    return app(PengirimWhatsapp::class)->tautan($modul, $id, $hp, $data);
}

function kode_qr(string $tautan, int $ukuran = 220): string
{
    $opsi = new QROptions([
        'outputBase64' => false,
        'svgAddXmlHeader' => false,
        'quietzoneSize' => 4,
    ]);
    $svg = (new QRCode($opsi))->render($tautan);

    return str_replace('<svg ', '<svg role="img" aria-label="Kode QR" width="'.$ukuran.'" height="'.$ukuran.'" ', $svg);
}

/** Kode QR sebagai gambar PNG untuk berkas PDF, karena DomPDF mengecilkan gambar SVG. */
function kode_qr_png(string $tautan, int $skala = 6): string
{
    return (new QRCode(new QROptions([
        'outputInterface' => QRGdImagePNG::class,
        'scale' => $skala,
        'quietzoneSize' => 1,
        'imageTransparent' => false,
    ])))->render($tautan);
}
