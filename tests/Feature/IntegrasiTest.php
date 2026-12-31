<?php

use App\Domain\Integrasi\TokenSambungan;
use App\Domain\Master\Pegawai;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    $this->seed();
    Http::preventStrayRequests();
    config(['tinutuan.brudel' => ['url' => 'https://brudel.test/', 'token' => 'uji']]);
    $this->token = 'brd_'.str_repeat('Aa1', 16);
    $this->pegawai = fn (string $nip, array $ubah = []): array => $ubah + ['nip' => $nip, 'nama' => 'Pegawai '.$nip, 'jenis' => 'dosen', 'unit' => null, 'jabatan' => 'Lektor', 'aktif' => true, 'diperbarui_at' => null];
});

it('mencari mahasiswa aktif di BRUDEL hanya bila belum tercatat', function (): void {
    $prodi = DB::table('prodi')->first(['kode', 'nama']);
    Http::fake([
        'brudel.test/api/v1/mahasiswa/711430126001' => Http::response(['data' => ['nim' => '711430126001', 'nama' => 'Mahasiswa Baru', 'prodi' => ['nama' => mb_strtoupper($prodi->nama), 'jurusan' => 'Gizi'], 'aktif' => true]]),
        'brudel.test/api/v1/mahasiswa/711430126002' => Http::response(['data' => ['nim' => '711430126002', 'nama' => 'Sudah Keluar', 'prodi' => null, 'aktif' => false]]),
        'brudel.test/*' => Http::response(['message' => 'Tidak ditemukan'], 404),
    ]);

    expect(lulusan('711430126001'))->nama->toBe('Mahasiswa Baru')->prodi_kode->toBe($prodi->kode)->status->toBe('aktif')
        ->and(lulusan('711430126002'))->toBeNull()->and(lulusan('711430126003'))->toBeNull()->and(lulusan('2020001'))->nama->toBe('Sinta Mamahit');

    lulusan('711430126001');
    Http::assertSentCount(3);
    Http::assertSent(fn (Request $r): bool => $r->hasHeader('Authorization', 'Bearer uji'));
});

it('mencocokkan nama prodi SIAKAD dengan prodi resmi PANADA', function (string $nama, ?string $kode): void {
    DB::table('prodi')->delete();
    foreach ([
        '13411' => 'Program Studi Gizi Program Diploma Tiga', '13311' => 'Program Studi Gizi dan Dietetika Program Sarjana Terapan',
        '13311-RPL' => 'Program Studi Gizi dan Dietetika Program Sarjana Terapan (RPL)', '15301-RPL' => 'Program Studi Kebidanan Program Sarjana Terapan (RPL)',
        '14301' => 'Program Studi Keperawatan Program Sarjana Terapan', '14401' => 'Program Studi Keperawatan Program Diploma Tiga',
        '14901' => 'Program Studi Pendidikan Profesi Ners Program Profesi',
    ] as $resmi => $judul) {
        DB::table('prodi')->insert(['kode' => $resmi, 'nama' => $judul, 'jurusan_kode' => 'GZ']);
    }
    Http::fake(['brudel.test/*' => Http::response(['data' => ['nim' => '711430126001', 'nama' => 'Mahasiswa Baru', 'prodi' => ['nama' => $nama, 'jurusan' => null], 'aktif' => true]])]);

    expect(lulusan('711430126001'))->nama->toBe('Mahasiswa Baru')->prodi_kode->toBe($kode);
})->with([
    ['D-III Gizi', '13411'], ['D-IV Gizi dan Dietetika', '13311'], ['D-IV Gizi dan Dietetika (RPL)', '13311-RPL'], ['D-IV Sarjana Terapan Kebidanan', '15301-RPL'],
    ['D-III Keperawatan', '14401'], ['D-IV Keperawatan + Profesi Ners', '14301'], ['Pendidikan Profesi Ners', '14901'], ['D-III Prodi Lama', null], ['', null],
]);

it('melengkapi prodi yang kosong dan menyebut mahasiswa yang sudah tidak aktif', function (): void {
    DB::table('mahasiswa_alumni')->insert(['nim' => '711430126001', 'nama' => 'Mahasiswa Lama', 'status' => 'aktif', 'prodi_kode' => null]);
    $prodi = DB::table('prodi')->first(['kode', 'nama']);
    Http::fake(['brudel.test/*' => Http::response(['data' => ['nim' => '711430126001', 'nama' => 'Mahasiswa Lama', 'prodi' => ['nama' => $prodi->nama], 'aktif' => false]])]);

    expect(lulusan('711430126001'))->status->toBe('tidak aktif')->prodi->toBe($prodi->nama);
    $this->assertDatabaseHas('mahasiswa_alumni', ['nim' => '711430126001', 'status' => 'aktif', 'prodi_kode' => $prodi->kode]);
});

it('tetap melayani pencarian NIM saat BRUDEL terputus', function (): void {
    Http::fake(['brudel.test/*' => Http::failedConnection()]);

    expect(lulusan('711430126001'))->toBeNull()->and(lulusan('2020001'))->nama->toBe('Sinta Mamahit');
});

it('menyamakan pegawai dari semua halaman BRUDEL tanpa menghapus data milik TINUTUAN', function (): void {
    $lama = Pegawai::orderBy('id')->firstOrFail();
    $lama->update(['no_wa' => '081234567890', 'is_security' => true]);
    $unit = DB::table('unit_kerja')->first(['id', 'nama']);
    Http::fake([
        'brudel.test/api/v1/pegawai?per_halaman=200' => Http::response(['data' => [($this->pegawai)($lama->nip, ['nama' => 'Nama Baru', 'unit' => mb_strtolower($unit->nama), 'aktif' => false])], 'berikutnya' => 'abc']),
        'brudel.test/api/v1/pegawai?per_halaman=200&cursor=abc' => Http::response(['data' => [($this->pegawai)('199001012020011001')], 'berikutnya' => null]),
    ]);
    $semula = Pegawai::count();

    $this->artisan('tinutuan:sinkron')->expectsOutputToContain('BRUDEL: 2 pegawai diperbarui.')->assertSuccessful();
    $this->artisan('tinutuan:sinkron')->expectsOutputToContain('BRUDEL: 0 pegawai diperbarui.')->assertSuccessful();

    expect($lama->refresh())->nama->toBe('Nama Baru')->no_wa->toBe('081234567890')->unit_kerja_id->toBe($unit->id)
        ->and((bool) $lama->is_security)->toBeTrue()->and((bool) $lama->aktif)->toBeFalse()->and(Pegawai::count())->toBe($semula + 1);
});

it('mencocokkan nama unit yang ditulis berbeda di BRUDEL', function (?string $unit, ?string $kode, string $jabatan = 'Lektor'): void {
    Http::fake(['brudel.test/*' => Http::response(['data' => [($this->pegawai)('199001012020011001', compact('unit', 'jabatan'))], 'berikutnya' => null])]);

    $this->artisan('tinutuan:sinkron')->assertSuccessful();

    expect(Pegawai::where('nip', '199001012020011001')->firstOrFail()->unit_kerja_id)
        ->toBe($kode ? DB::table('unit_kerja')->where('kode', $kode)->value('id') : null);
})->with([
    'tanpa kata jurusan' => ['Keperawatan', 'KP'],
    'nama lengkap jurusan' => ['Gizi dan Dietetika', 'GZ'],
    'bukan jurusan' => ['Bagian Umum', 'UM'],
    'pegawai di luar jurusan' => ['Direktorat / Unit', 'DIR'],
    'pimpinan yang unitnya kosong' => [null, 'DIR', 'Wakil Direktur II'],
    'unit kosong' => [null, null],
    'tidak dikenal' => ['Unit Lain', null],
]);

it('menolak daftar pegawai yang rusak dan mencatat kegagalannya', function (array $data): void {
    Http::fake(['brudel.test/*' => Http::response(['data' => array_map(fn (array $ubah): array => ($this->pegawai)('199001012020011001', $ubah), $data), 'berikutnya' => null])]);

    $this->artisan('tinutuan:sinkron')->assertFailed();

    $this->assertDatabaseMissing('pegawai', ['nip' => '199001012020011001']);
    $this->actingAs(User::role('super_admin')->firstOrFail())->get('/panel/pengaturan?bagian=integrasi')->assertOk()
        ->assertSeeInOrder(['PANADA', 'Belum terhubung', 'BRUDEL', 'Gagal diambil', 'Info SPMB', 'Belum terhubung']);
})->with(['ganda' => [[[], []]], 'tanpa nama' => [[['nama' => '']]]]);

it('menghapus jadwal Info SPMB yang dicabut dan mencatat riwayat hanya bila ada perubahan', function (): void {
    config(['tinutuan.brudel.token' => null, 'tinutuan.agenda.info_spmb' => ['url' => 'https://spmb.test/api/v1/agenda', 'token' => 'uji']]);
    $daftar = ['id' => 7, 'jenis' => 'spmb', 'judul' => 'Pendaftaran Simama', 'mulai' => '2027-01-04', 'selesai' => '2027-02-12'];
    $ujian = ['id' => 8, 'judul' => 'Ujian tulis', 'mulai' => '2027-02-20', 'selesai' => '2027-02-20'] + $daftar;
    Http::fake(['spmb.test/*' => Http::sequence()->push(['data' => [$daftar, $ujian]])->push(['data' => [$daftar, $ujian]])->push(['data' => [$daftar]])]);
    $riwayat = fn (): int => DB::table('activity_log')->where('description', 'kalender.sinkron')->count();

    $this->artisan('tinutuan:sinkron')->expectsOutputToContain('Info SPMB: 2 agenda.')->assertSuccessful();
    $this->artisan('tinutuan:sinkron')->assertSuccessful();
    expect($riwayat())->toBe(1);
    $this->artisan('tinutuan:sinkron')->assertSuccessful();

    expect($riwayat())->toBe(2)->and(DB::table('kalender_akademik')->where('sumber', 'info_spmb')->pluck('judul')->all())->toBe(['Pendaftaran Simama']);
});

it('mengambil data dari halaman integrasi tanpa memperlihatkan token', function (): void {
    config(['tinutuan.brudel.token' => 'token-rahasia']);
    Http::fake(['brudel.test/*' => Http::response(['data' => [($this->pegawai)('199001012020011001')], 'berikutnya' => null])]);
    $this->actingAs(User::role('admin_layanan')->firstOrFail())->post('/panel/pengaturan/integrasi', ['aplikasi' => 'brudel'])->assertForbidden();

    $this->actingAs(User::role('super_admin')->firstOrFail())->post('/panel/pengaturan/integrasi', ['aplikasi' => 'brudel'])->assertSessionHasNoErrors();
    $this->get('/panel/pengaturan?bagian=integrasi')->assertOk()->assertSee('1 pegawai diperbarui')->assertDontSee('token-rahasia');
    $this->post('/panel/pengaturan/integrasi', ['aplikasi' => 'panada'])->assertSessionHasErrors();
    $this->post('/panel/pengaturan/integrasi', ['aplikasi' => 'lain'])->assertSessionHasErrors('aplikasi');
});

it('menyimpan token yang ditempel lalu langsung mengambil datanya', function (string $tempelan): void {
    config(['tinutuan.brudel.token' => null]);
    Http::fake(['brudel.test/*' => Http::response(['data' => [($this->pegawai)('199001012020011001')], 'berikutnya' => null])]);
    $admin = User::role('super_admin')->firstOrFail();

    $this->actingAs($admin)->post('/panel/pengaturan/token', ['aplikasi' => 'brudel', 'token' => sprintf($tempelan, $this->token)])
        ->assertSessionHasNoErrors()->assertSessionHas('sukses', 'BRUDEL terhubung: 1 pegawai diperbarui.');

    Http::assertNotSent(fn (Request $r): bool => ! $r->hasHeader('Authorization', 'Bearer '.$this->token));
    $this->get('/panel/pengaturan?bagian=integrasi')->assertOk()
        ->assertSeeInOrder(['BRUDEL', 'Terhubung', 'Ganti token', 'disimpan oleh '.$admin->name])->assertDontSee($this->token);
    expect(DB::table('token_sambungan')->value('token').DB::table('activity_log')->pluck('properties')->implode(' '))->not->toContain($this->token);
})->with([
    'token saja' => ' %s ',
    'dua baris .env' => "BRUDEL_URL=https://brudel.test\nBRUDEL_TOKEN=%s\n",
    'dua baris yang disatukan peramban' => 'BRUDEL_URL=https://brudel.testBRUDEL_TOKEN=%s',
]);

it('tetap memakai token lama bila token baru ditolak', function (): void {
    app(TokenSambungan::class)->simpan('brudel', 'token-lama');
    Http::fake(['brudel.test/*' => Http::response(['message' => 'Token salah.'], 401)]);

    $this->actingAs(User::role('super_admin')->firstOrFail())->post('/panel/pengaturan/token', ['aplikasi' => 'brudel', 'token' => $this->token])
        ->assertSessionHasErrors(['token' => 'BRUDEL menolak token ini. Salin ulang tokennya, atau buat token baru di BRUDEL.']);

    expect(app(TokenSambungan::class)->ambil('brudel'))->toBe('token-lama')->and(session()->getOldInput())->not->toHaveKey('token');
    $this->from('/panel/pengaturan?bagian=integrasi')->followingRedirects()->post('/panel/pengaturan/token', ['aplikasi' => 'brudel', 'token' => $this->token])
        ->assertOk()->assertSee('aria-invalid="true"', false)->assertDontSee($this->token);
});

it('menyimpan token dan menyebut sebabnya bila data belum dapat diambil', function (mixed $jawaban, string $sebab): void {
    config(['tinutuan.brudel.token' => null]);
    Http::fake(['brudel.test/*' => $jawaban]);

    $this->actingAs(User::role('super_admin')->firstOrFail())->post('/panel/pengaturan/token', ['aplikasi' => 'brudel', 'token' => $this->token])
        ->assertSessionHasErrors('integrasi');

    expect(app(TokenSambungan::class)->ambil('brudel'))->toBe($this->token);
    $this->get('/panel/pengaturan?bagian=integrasi')->assertOk()->assertSeeInOrder(['BRUDEL', 'Gagal diambil', $sebab, 'Ganti token']);
})->with([
    'API belum terpasang' => [fn () => Http::response('', 404), 'BRUDEL belum menyediakan data untuk aplikasi lain.'],
    'izin kurang' => [fn () => Http::response(['message' => 'Token ini tidak diizinkan membaca data tersebut.'], 403), 'Token ini tidak diizinkan membaca data tersebut.'],
    'aplikasi terganggu' => [fn () => Http::response('', 500), 'BRUDEL sedang bermasalah (kode 500).'],
    'terputus' => [fn () => Http::failedConnection(), 'BRUDEL tidak dapat dihubungi.'],
]);

it('memakai token dari halaman integrasi untuk semua permintaan ke PANADA dan Info SPMB', function (): void {
    config(['tinutuan.brudel.token' => null, 'tinutuan.panada' => 'https://panada.test', 'tinutuan.token' => 'dari-env', 'tinutuan.agenda' => [
        'panada' => ['url' => 'https://panada.test/api/v1/agenda', 'token' => 'dari-env'], 'info_spmb' => ['url' => 'https://spmb.test/api/v1/agenda', 'token' => null],
    ]]);
    foreach (['panada', 'info_spmb'] as $kode) {
        app(TokenSambungan::class)->simpan($kode, "token-$kode");
    }
    Http::fake(['panada.test/api/v1/lulusan/*' => Http::response([], 404), '*' => Http::response(['data' => []])]);

    lulusan('711430126009');
    $this->artisan('tinutuan:sinkron')->assertSuccessful();

    Http::assertSentCount(4);
    Http::assertNotSent(fn (Request $r): bool => ! $r->hasHeader('Authorization', str_contains($r->url(), 'spmb.test') ? 'Bearer token-info_spmb' : 'Bearer token-panada'));
});

it('memutus sambungan tanpa menghapus data yang sudah diambil', function (): void {
    config(['tinutuan.brudel.token' => null]);
    app(TokenSambungan::class)->simpan('brudel', $this->token);
    $pegawai = Pegawai::count();

    $this->actingAs(User::role('super_admin')->firstOrFail())->post('/panel/pengaturan/putus', ['aplikasi' => 'brudel'])
        ->assertSessionHas('sukses', 'Token BRUDEL dihapus. Data yang sudah diambil tetap tersimpan.');

    $this->artisan('tinutuan:sinkron')->expectsOutputToContain('BRUDEL belum terhubung.')->assertSuccessful();
    expect(Pegawai::count())->toBe($pegawai);
});

it('meminta token lagi bila token tersimpan tidak dapat dibuka', function (): void {
    config(['tinutuan.brudel.token' => null]);
    DB::table('token_sambungan')->insert(['kode' => 'brudel', 'token' => 'dari APP_KEY lama', 'disimpan_pada' => now()]);

    $this->actingAs(User::role('super_admin')->firstOrFail())->get('/panel/pengaturan?bagian=integrasi')->assertOk()
        ->assertSeeInOrder(['BRUDEL', 'Belum terhubung', 'Isi token']);
});

it('menolak token yang terpotong dan pengguna selain super admin', function (): void {
    Http::fake();
    $this->actingAs(User::role('super_admin')->firstOrFail())->post('/panel/pengaturan/token', ['aplikasi' => 'brudel', 'token' => 'brd_Aa1Aa1…'])->assertSessionHasErrors('token');
    $this->actingAs(User::role('admin_layanan')->firstOrFail());
    $this->post('/panel/pengaturan/token', ['aplikasi' => 'brudel', 'token' => $this->token])->assertForbidden();
    $this->post('/panel/pengaturan/putus', ['aplikasi' => 'brudel'])->assertForbidden();

    Http::assertNothingSent();
    expect(DB::table('token_sambungan')->count())->toBe(0);
});
