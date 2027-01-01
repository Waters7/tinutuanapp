<?php

use App\Models\User;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\UploadedFile;

function gambarKodeTinutuan(string $tautan): UploadedFile
{
    $opsi = new QROptions(['outputBase64' => false, 'outputType' => QROutputInterface::GDIMAGE_PNG, 'scale' => 6]);

    return UploadedFile::fake()->createWithContent('kode.png', (new QRCode($opsi))->render($tautan));
}

it('membaca foto QR publik dan hanya mengembalikan kode', function (string $tujuan, string $jalur, string $kode): void {
    $gambar = gambarKodeTinutuan(url($jalur).'?kode='.$kode);

    $this->postJson(route('qr.baca'), compact('tujuan', 'gambar'))
        ->assertOk()->assertExactJson(['kode' => $kode]);
})->with([
    'cek antrian' => ['kunjungan', '/antrian/cek', 'KJ-261221-001'],
    'booking' => ['booking', '/booking/status', 'BK-261221-021'],
]);

it('menolak gambar yang tidak memuat QR atau memuat QR layanan lain', function (bool $layananLain): void {
    $gambar = $layananLain
        ? gambarKodeTinutuan(url('/booking/status').'?kode=BK-261221-001')
        : UploadedFile::fake()->image('kosong.png', 150, 150);

    $this->postJson(route('qr.baca'), ['tujuan' => 'kunjungan', 'gambar' => $gambar])
        ->assertUnprocessable()->assertJsonValidationErrors('gambar');
})->with(['layanan lain' => true, 'tanpa QR' => false]);

it('tidak membuka pemindai aset kepada pengunjung', function (): void {
    $this->postJson(route('qr.baca'), ['tujuan' => 'aset'])->assertForbidden();
});

it('membaca QR peminjaman untuk petugas tanpa mengubah status aset', function (): void {
    $this->seed();
    $petugas = User::role('admin_layanan')->firstOrFail();
    $gambar = gambarKodeTinutuan(url('/panel/peminjaman').'?kode=PJ-261221-001#detail');

    $this->actingAs($petugas)->postJson(route('qr.baca'), ['tujuan' => 'aset', 'gambar' => $gambar])
        ->assertOk()->assertExactJson(['kode' => 'PJ-261221-001']);

    $this->assertDatabaseCount('peminjaman', 0);
});

it('menyediakan pemindai kamera pada cek antrian dan panel aset', function (): void {
    $this->seed();

    $this->get('/antrian/cek')->assertOk()->assertSee('src="/qr-baca.js?', false)
        ->assertSee('Pindai QR dengan kamera')->assertSee('Baca foto QR');
    $this->actingAs(User::role('admin_layanan')->firstOrFail())->get('/panel/peminjaman')
        ->assertOk()->assertSeeInOrder(['src="/qr-baca.js?', 'src="/aset-pindai.js?'], false);
});
