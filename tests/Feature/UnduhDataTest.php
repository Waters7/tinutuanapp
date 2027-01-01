<?php

use App\Domain\Kunjungan\Layanan;
use App\Domain\Laporan\UnduhData;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

beforeEach(fn () => $this->seed());

it('mengunduh data modul sebagai Excel dan mencatatnya di riwayat', function (string $peran, string $url, string $modul): void {
    $this->actingAs(User::role($peran)->firstOrFail())->get($url)->assertOk()->assertSee('Unduh Excel');

    $unduhan = $this->get($url.(str_contains($url, '?') ? '&' : '?').'format=xlsx')->assertOk();

    expect($unduhan->headers->get('content-disposition'))->toContain($modul.'-')->toContain('.xlsx');
    $this->assertDatabaseHas('activity_log', ['description' => 'data.unduh', 'causer_id' => auth()->id()]);
})->with([
    ['resepsionis', '/panel/kunjungan', 'kunjungan'],
    ['admin_layanan', '/panel/booking', 'booking'],
    ['admin_layanan', '/panel/legalisir', 'legalisir'],
    ['resepsionis', '/panel/paket', 'paket'],
    ['admin_layanan', '/panel/surat', 'surat-masuk'],
    ['admin_layanan', '/panel/surat?jenis=keluar', 'surat-keluar'],
    ['kepala_keamanan', '/panel/laporan-kejadian', 'laporan-kejadian'],
    ['admin_layanan', '/panel/tiket', 'tiket'],
    ['admin_layanan', '/panel/peminjaman', 'peminjaman'],
    ['admin_layanan', '/panel/aset', 'aset'],
    ['admin_layanan', '/panel/kalender', 'agenda'],
]);

it('menolak unduhan bagi peran tanpa akses modul', function (string $url): void {
    $this->actingAs(User::role('pegawai')->firstOrFail())->get($url.'?format=xlsx')->assertForbidden();
    $this->assertDatabaseMissing('activity_log', ['description' => 'data.unduh']);
})->with(['/panel/kunjungan', '/panel/legalisir', '/panel/paket', '/panel/surat', '/panel/laporan-kejadian', '/panel/tiket', '/panel/peminjaman', '/panel/aset']);

it('mengikuti pencarian dan menulis waktu WITA di berkas unduhan', function (): void {
    $this->travelTo(now('Asia/Makassar')->setDate(2026, 12, 28)->setTime(7, 30));
    Layanan::kunjungi(['nama' => 'Tamu Satu', 'kategori' => 'tamu', 'keperluan' => 'Rapat']);
    Layanan::kunjungi(['nama' => 'Tamu Dua', 'kategori' => 'tamu', 'keperluan' => 'Rapat']);

    $berkas = $this->actingAs(User::role('resepsionis')->firstOrFail())->get('/panel/kunjungan?cari=Satu&format=xlsx')->assertOk()->baseResponse->getFile()->getPathname();
    $baris = (new Xlsx)->load($berkas)->getActiveSheet()->toArray();

    expect($baris)->toHaveCount(2)->and($baris[1])->toContain('Tamu Satu')->toContain('2026-12-28 07:30');
});

it('menolak data berlebih daripada memotong isinya', function (): void {
    UnduhData::xlsx('uji', ['A'], collect(range(0, UnduhData::BATAS)), fn (int $i): array => [$i]);
})->throws(ValidationException::class);

it('membatasi unduhan janji temu pegawai pada miliknya tanpa nomor WhatsApp', function (): void {
    $pegawai = User::role('pegawai')->firstOrFail();
    $tamu = Layanan::catat(['nama' => 'Tamu', 'kategori' => 'tamu', 'no_wa' => '081234567890']);
    $isi = ['pengunjung_id' => $tamu, 'keperluan' => 'Rapat', 'jadwal_usulan' => now()];
    DB::table('booking')->insert($isi + ['kode' => 'BK-SAYA', 'pegawai_tujuan_id' => $pegawai->pegawai_id]);
    DB::table('booking')->insert($isi + ['kode' => 'BK-LAIN', 'pegawai_tujuan_id' => DB::table('pegawai')->where('id', '!=', $pegawai->pegawai_id)->value('id')]);

    $berkas = $this->actingAs($pegawai)->get('/panel/booking?format=xlsx')->assertOk()->baseResponse->getFile()->getPathname();
    $teks = json_encode((new Xlsx)->load($berkas)->getActiveSheet()->toArray());

    expect($teks)->toContain('BK-SAYA')->not->toContain('BK-LAIN')->not->toContain('081234567890');
});
