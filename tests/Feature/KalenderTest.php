<?php

use App\Domain\Aset\Aset;
use App\Domain\Kalender\Agenda;
use App\Domain\Kalender\SinkronAgenda;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Penulis;

beforeEach(function (): void {
    $this->travelTo(now('Asia/Makassar')->setDate(2026, 12, 22)->setTime(9, 0));
    Http::preventStrayRequests();
});

it('memperbarui jadwal PANADA menggunakan referensi tanpa menimpa agenda manual', function (): void {
    $this->seed();
    config(['tinutuan.agenda.panada' => ['url' => 'https://panada.test/agenda', 'token' => 'uji']]);
    $agenda = ['id' => 'YD-1', 'jenis' => 'yudisium', 'judul' => 'Yudisium', 'mulai' => '2026-12-28'];
    Http::fake(['panada.test/agenda' => Http::sequence()
        ->push(['data' => [$agenda]])
        ->push(['data' => [['mulai' => '2026-12-29', 'memblokir_layanan' => true] + $agenda]])]);
    $user = User::role('admin_layanan')->firstOrFail();
    $url = route('kalender.sinkron', 'panada');
    Agenda::create(['judul' => 'Yudisium', 'jenis' => 'yudisium', 'mulai' => '2026-12-15', 'selesai' => '2026-12-15']);

    $this->actingAs($user)->post($url)->assertSessionHasNoErrors();
    $this->post($url)->assertRedirect(route('kalender.kelola'))->assertSessionHasNoErrors();

    expect(Agenda::where('sumber', 'panada')->count())->toBe(1);
    expect(Agenda::libur('2026-12-29'))->toBeTrue();
    $this->assertDatabaseHas('kalender_akademik', ['ref_eksternal' => 'YD-1', 'mulai' => '2026-12-29', 'selesai' => '2026-12-29']);
    $this->assertDatabaseHas('kalender_akademik', ['sumber' => 'manual', 'judul' => 'Yudisium', 'mulai' => '2026-12-15']);
});

it('mempertahankan jadwal saat salah satu agenda Info SPMB tidak valid', function (): void {
    config(['tinutuan.agenda.info_spmb' => ['url' => 'https://spmb.test/agenda', 'token' => 'uji']]);
    Http::fake(['spmb.test/agenda' => Http::response(['data' => [
        ['id' => 'A', 'judul' => 'Pendaftaran', 'mulai' => '2026-12-28'],
        ['id' => 'B', 'judul' => 'Ujian', 'mulai' => '2026-12-30', 'selesai' => '2026-12-10'],
    ]])]);

    expect(fn () => app(SinkronAgenda::class)->jalankan('info_spmb'))->toThrow(ValidationException::class);

    $this->assertDatabaseCount('kalender_akademik', 0);
});

it('menjalankan sinkronisasi terjadwal hanya untuk sumber terkonfigurasi', function (): void {
    config(['tinutuan.agenda' => ['panada' => ['url' => 'https://panada.test/agenda', 'token' => null], 'info_spmb' => ['url' => 'https://spmb.test/agenda', 'token' => 'uji']]]);
    Http::fake(['spmb.test/agenda' => Http::response([['id' => 10, 'judul' => 'Pendaftaran', 'mulai' => '2026-12-25']])]);

    $this->artisan('tinutuan:sinkron-agenda')->assertSuccessful();

    Http::assertSentCount(1);
    $this->assertDatabaseHas('kalender_akademik', ['jenis' => 'spmb', 'sumber' => 'info_spmb', 'judul' => 'Pendaftaran']);
});

it('menolak sinkronisasi dari pegawai biasa sebelum memanggil API', function (): void {
    $this->seed();
    Http::fake();
    $pegawai = User::role('pegawai')->firstOrFail();

    $this->actingAs($pegawai)->post(route('kalender.sinkron', 'panada'))->assertForbidden();

    Http::assertNothingSent();
});

it('menyertakan agenda umum dan prodi terpilih dalam kalender dan iCal', function (): void {
    DB::table('prodi')->insert(['kode' => 'GZ', 'nama' => 'Gizi', 'jurusan_kode' => 'GZ']);
    foreach (['Acara umum' => null, 'Ujian Gizi' => 'GZ', 'Ujian Farmasi' => 'FA'] as $judul => $kode) {
        Agenda::create(['judul' => $judul, 'jenis' => 'ujian', 'mulai' => '2026-12-23', 'selesai' => '2026-12-24', 'prodi_kode' => $kode]);
    }

    $this->get(route('kalender', ['tab' => 'akademik', 'prodi' => 'GZ', 'tanggal' => '2026-12-22']))
        ->assertOk()->assertSee('Acara umum')->assertSee('Ujian Gizi')->assertDontSee('Ujian Farmasi')
        ->assertSee(route('kalender.akademik', ['prodi' => 'GZ']));
    $this->get(route('kalender.akademik', ['prodi' => 'GZ']))->assertOk()
        ->assertSee('SUMMARY:Acara umum')->assertSee('SUMMARY:Ujian Gizi')->assertDontSee('Ujian Farmasi')
        ->assertSee('DTEND;VALUE=DATE:20261225');
});

it('menerima lembar dari templat agenda dan menggunakan warna sesuai jenis', function (): void {
    $this->seed();
    $this->actingAs(User::role('admin_layanan')->firstOrFail());
    $contoh = $this->get(route('kalender.contoh'))->assertDownload('templat-agenda.xlsx');
    $path = $contoh->baseResponse->getFile()->getPathname();
    try {
        $buku = (new Xlsx)->load($path);
        $buku->getActiveSheet()->fromArray(['Libur akhir tahun', 'libur', '2026-12-30', '2026-12-31', 1], null, 'A2', true);
        (new Penulis($buku))->save($path);
        $buku->disconnectWorksheets();
        $berkas = UploadedFile::fake()->createWithContent('agenda.xlsx', $isi = file_get_contents($path));
    } finally {
        unlink($path);
    }

    $jumlah = DB::table('kalender_akademik')->count();
    $response = $this->post(route('kalender.simpan'), ['aksi' => 'impor', 'excel' => $berkas]);

    $response->assertRedirect(route('kalender.kelola'))->assertSessionHasNoErrors();
    $this->assertDatabaseHas('kalender_akademik', [
        'sumber' => 'impor', 'judul' => 'Libur akhir tahun', 'memblokir_layanan' => 1, 'warna' => '#9A3928',
    ]);
    $ulang = UploadedFile::fake()->createWithContent('agenda.xlsx', $isi);
    $this->post(route('kalender.simpan'), ['aksi' => 'impor', 'excel' => $ulang])->assertSessionHas('pesan', '0 agenda berhasil diimpor. 1 agenda yang sudah ada dilewati.');
    $this->assertDatabaseCount('kalender_akademik', $jumlah + 1);
});

it('membatalkan seluruh impor ketika ada kode prodi yang tidak terdaftar', function (): void {
    $this->seed();
    $this->actingAs(User::role('admin_layanan')->firstOrFail());
    $file = UploadedFile::fake()->create('jadwal.xlsx');
    $buku = new Spreadsheet;
    $buku->getActiveSheet()->fromArray([
        ['judul', 'jenis', 'mulai', 'selesai', 'tutup_layanan', 'prodi_kode'],
        ['Jadwal A', 'ujian', '2026-12-26', '2026-12-27', 0, null],
        ['Jadwal B', 'ujian', '2026-12-26', '2026-12-27', 0, 'KODE-SALAH'],
    ], null, 'A1', true);
    (new Penulis($buku))->save($file->path());
    $buku->disconnectWorksheets();

    $response = $this->post(route('kalender.simpan'), ['aksi' => 'impor', 'excel' => $file]);

    $response->assertSessionHasErrors('excel');
    $this->assertDatabaseMissing('kalender_akademik', ['sumber' => 'impor']);
});

it('mempertahankan kalender kiosk tanpa akses unduhan atau form peminjaman', function (): void {
    $response = $this->withSession(['mode_kiosk' => true])
        ->get(route('kalender', ['tab' => 'akademik', 'kiosk' => 1]));

    $response->assertOk()->assertSee('Kembali ke buku tamu')->assertDontSee('PDF semester')
        ->assertDontSee('Ikuti kalender')->assertSee('name="kiosk"', false);
});

it('menayangkan kegiatan ruangan yang terkonfirmasi hari ini tanpa data pemohon', function (): void {
    $this->seed();
    $aset = Aset::where('kode', 'AULA')->firstOrFail();
    foreach (['Rapat prodi' => ['disetujui', '2026-12-22'], 'Rapat tentatif' => ['diajukan', '2026-12-22'], 'Rapat besok' => ['disetujui', '2026-12-23']] as $judul => [$status, $hari]) {
        DB::table('peminjaman')->insert([
            'kode' => $judul, 'aset_id' => $aset->id, 'jenis' => 'pinjam', 'pemohon' => 'Nama privat',
            'instansi' => 'Unit uji', 'akses_hash' => hash('sha256', $judul), 'status' => $status,
            'mulai' => $hari.' 00:00:00', 'selesai' => $hari.' 04:00:00', 'jumlah_peserta' => 10, 'keperluan' => $judul,
        ]);
    }

    $response = $this->getJson('/display/status');

    $response->assertOk()->assertJsonCount(1, 'kegiatan')
        ->assertJsonPath('kegiatan.0.judul', 'Rapat prodi')->assertJsonPath('kegiatan.0.jam', '08.00–12.00')
        ->assertJsonPath('kegiatan.0.ruangan', $aset->nama)->assertDontSee('Nama privat');
});

it('menawarkan peminjaman hanya kepada pengguna yang dapat mengajukannya', function (): void {
    $this->seed();
    $this->get('/kalender')->assertOk()->assertSee('href="/pinjam"', false)->assertSee('href="/sewa"', false);
    $this->actingAs(User::role('pegawai')->firstOrFail())->get('/kalender')->assertOk()->assertSee('href="/pinjam"', false);
    $this->actingAs(User::role('keuangan')->firstOrFail());
    foreach (['/kalender', '/sewa'] as $url) {
        $this->get($url)->assertOk()->assertDontSee('href="/pinjam"', false);
    }
});
