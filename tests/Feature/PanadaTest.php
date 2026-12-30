<?php

use App\Domain\Kalender\Agenda;
use App\Domain\Kalender\SinkronAgenda;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    $this->seed();
    Http::preventStrayRequests();
    $this->travelTo(now('Asia/Makassar')->setDate(2026, 12, 22)->setTime(9, 0));
    config(['tinutuan.panada' => 'https://panada.test/', 'tinutuan.token' => 'uji',
        'tinutuan.agenda.panada' => ['url' => 'https://panada.test/api/v1/agenda', 'token' => 'uji']]);
});

/** Contoh jawaban GET /lulusan/{nim} menurut docs/API-INTEGRASI.md PANADA (data fiktif). */
function lulusanPanada(array $ubah = []): array
{
    return ['data' => array_replace_recursive([
        'nim' => '711430126901', 'nama' => 'Calon Fiktif Satu', 'jk' => 'P',
        'prodi' => ['kode_prodi' => '13311', 'kelas' => 'RPL', 'jenjang' => 'STr', 'nama' => 'Gizi dan Dietetika', 'jurusan' => 'Gizi'],
        'gelombang' => ['id' => 1, 'nama' => 'Tahap II', 'tahun_akademik' => '2025/2026', 'nomor_sk' => null, 'tanggal_sk' => null,
            'tanggal_lulus' => '2026-12-07', 'tanggal_ijazah' => '2026-12-17', 'tanggal_wisuda' => '2026-12-17'],
        'ipk' => 3.75, 'predikat' => 'Pujian', 'judul_tugas_akhir' => null,
        'tahap' => ['kode' => 8, 'nama' => 'Siap diambil'], 'ijazah_diterima' => false, 'ada_nik' => true, 'ada_pin' => true,
    ], $ubah)];
}

it('menyimpan lulusan PANADA dengan prodi, kelulusan dan tahap ijazah', function (array $ubah, string $status, string $tahap): void {
    DB::table('prodi')->insert(['kode' => '13311-RPL', 'nama' => 'Gizi RPL', 'jurusan_kode' => 'GZ']);
    Http::fake(['panada.test/api/v1/lulusan/711430126901' => Http::response(lulusanPanada($ubah))]);

    $alumni = lulusan('711430126901');

    expect($alumni)->nama->toBe('Calon Fiktif Satu')->prodi_kode->toBe('13311-RPL')->gelombang->toBe('Tahap II 2025/2026')
        ->status->toBe($status)->tahap_ijazah->toBe($tahap)->nomor_ijazah->toBeNull();
    Http::assertSent(fn ($r): bool => $r->hasHeader('Authorization', 'Bearer uji'));
})->with([
    'siap diambil' => [[], 'lulus', 'siap_diambil'],
    'sudah diterima' => [['tahap' => ['kode' => 9], 'ijazah_diterima' => true], 'lulus', 'diambil'],
    'belum ditandatangani' => [['tahap' => ['kode' => 5]], 'lulus', 'proses'],
    'tanggal lulus belum tiba' => [['gelombang' => ['tanggal_lulus' => '2026-12-23']], 'aktif', 'siap_diambil'],
    'tanggal lulus belum ditetapkan' => [['gelombang' => ['tanggal_lulus' => null]], 'aktif', 'siap_diambil'],
]);

it('memakai data lokal saat PANADA bermasalah dan mencoba lagi setelah satu menit', function (): void {
    Http::fake(['panada.test/*' => Http::sequence()->push([], 500)->push(lulusanPanada(['nim' => '2020001', 'nama' => 'Nama PANADA']))]);
    $lokal = DB::table('mahasiswa_alumni')->where('nim', '2020001')->value('nama');

    expect(lulusan('2020001')->nama)->toBe($lokal)->and(lulusan('2020001')->nama)->toBe($lokal);
    Http::assertSentCount(1);
    $this->travel(61)->seconds();
    expect(lulusan('2020001')->nama)->toBe('Nama PANADA');
});

it('tidak memanggil PANADA untuk NIM yang bukan angka', function (): void {
    Http::fake();

    expect(lulusan('../prodi'))->toBeNull();

    Http::assertNothingSent();
});

it('menghapus agenda PANADA yang dibatalkan dan menerima agenda wisuda', function (): void {
    $yudisium = ['id' => 'yudisium-1', 'jenis' => 'yudisium', 'judul' => 'Yudisium Tahap II', 'mulai' => '2026-12-07', 'selesai' => '2026-12-07'];
    $wisuda = ['id' => 'wisuda-2026-12-17', 'jenis' => 'wisuda', 'judul' => 'Wisuda', 'mulai' => '2026-12-17', 'selesai' => '2026-12-17'];
    Http::fake(['panada.test/api/v1/agenda' => Http::sequence()->push(['data' => [$yudisium, $wisuda]])->push(['data' => [$yudisium]])]);
    Agenda::create(['judul' => 'Rapat', 'jenis' => 'lainnya', 'mulai' => '2026-12-17', 'selesai' => '2026-12-17']);

    app(SinkronAgenda::class)->jalankan('panada');
    expect(Agenda::where('jenis', 'wisuda')->count())->toBe(1);
    app(SinkronAgenda::class)->jalankan('panada');

    expect(Agenda::where('sumber', 'panada')->pluck('judul')->all())->toBe(['Yudisium Tahap II']);
    $this->assertDatabaseHas('kalender_akademik', ['judul' => 'Rapat', 'deleted_at' => null]);
});

it('menambahkan prodi PANADA tanpa mengubah yang sudah ada', function (): void {
    DB::table('prodi')->insert(['kode' => '48401', 'nama' => 'Nama pilihan admin', 'jurusan_kode' => 'FA']);
    Http::fake(['panada.test/api/v1/prodi' => Http::response(['data' => [
        ['kode_prodi' => '13311', 'kelas' => 'Reguler', 'nama' => 'Gizi dan Dietetika', 'jurusan' => 'Gizi'],
        ['kode_prodi' => '13311', 'kelas' => 'RPL', 'nama' => 'Gizi dan Dietetika', 'jurusan' => 'Gizi'],
        ['kode_prodi' => '48401', 'kelas' => 'Reguler', 'nama' => 'Farmasi', 'jurusan' => 'Farmasi'],
    ]])]);

    expect(Artisan::call('tinutuan:sinkron-prodi'))->toBe(0);
    expect(Artisan::call('tinutuan:sinkron-prodi'))->toBe(0);

    $this->assertDatabaseHas('prodi', ['kode' => '13311-RPL', 'nama' => 'Gizi dan Dietetika (RPL)', 'jurusan_kode' => 'GZ']);
    $this->assertDatabaseHas('prodi', ['kode' => '48401', 'nama' => 'Nama pilihan admin']);
    $this->assertDatabaseHas('unit_kerja', ['kode' => 'FA', 'nama' => 'Jurusan Farmasi', 'jenis' => 'jurusan']);
    expect(DB::table('prodi')->where('kode', 'like', '13311%')->count())->toBe(2);
});
