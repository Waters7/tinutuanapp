<?php

use App\Domain\Keamanan\Laporan;
use App\Domain\Kunjungan\Layanan;
use App\Domain\Laporan\RingkasanPanel;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->seed();
});

it('membuka hanya halaman yang menjadi tugas tiap peran', function (string $peran, array $boleh, array $tolak): void {
    $this->actingAs(User::role($peran)->firstOrFail());

    foreach ($boleh as $url) {
        $this->get($url)->assertOk();
    }
    foreach ($tolak as $url) {
        $this->get($url)->assertForbidden();
    }
})->with([
    'admin layanan terpadu' => ['admin_layanan', ['/panel/loket', '/panel/booking', '/panel/tiket', '/panel/surat', '/panel/legalisir', '/panel/aset', '/panel/peminjaman'], ['/panel/eksekutif', '/panel/cctv', '/panel/laporan-kejadian', '/panel/pengaturan']],
    'resepsionis' => ['resepsionis', ['/panel/kunjungan', '/panel/terima-paket', '/panel/surat'], ['/panel/eksekutif', '/panel/cctv', '/panel/loket', '/panel/laporan-kejadian']],
    'security' => ['security', ['/panel/terima-paket', '/panel/paket', '/panel/laporan-kejadian', '/panel/cctv', '/panel/jadwal-jaga'], ['/panel/rekap-security', '/panel/surat', '/panel/kunjungan', '/panel/eksekutif', '/panel/laporan']],
    'ketua tim' => ['ketua_tim', ['/panel/eksekutif', '/panel/cctv', '/panel/laporan?modul=keamanan', '/panel/laporan-kejadian', '/panel/kunjungan', '/panel/peminjaman'], ['/panel/rekap-security', '/panel/aset', '/panel/loket', '/panel/surat', '/panel/pengaturan', '/panel/paket']],
    'kepala keamanan' => ['kepala_keamanan', ['/panel/rekap-security', '/panel/rekap-security?periode=bulan', '/panel/laporan-kejadian'], ['/panel/loket', '/panel/paket']],
    'super admin' => ['super_admin', ['/panel/rekap-security', '/panel/eksekutif', '/panel/cctv', '/panel/loket', '/panel/surat', '/panel/pengaturan'], []],
]);

it('memperlihatkan laporan kejadian kepada security tanpa hak menindaklanjuti', function (): void {
    $laporan = Laporan::create([
        'pos_jaga_id' => 1, 'nama_petugas' => 'Penjaga', 'kategori' => 'fasilitas', 'tingkat' => 'ringan', 'lokasi' => 'Gedung A',
        'waktu_kejadian' => now(), 'kronologi' => 'Lampu koridor padam', 'ip_hash' => 'x', 'status' => 'baru',
    ]);
    $this->actingAs(User::role('security')->firstOrFail());

    $this->get('/panel/laporan-kejadian')->assertOk()->assertSee('Lampu koridor padam')->assertDontSee('Tindak lanjuti')->assertDontSee('Buat berita acara');
    $this->post(route('lapor.tindak', $laporan->id), ['status' => 'baru', 'catatan' => 'Dicek'])->assertForbidden();
    expect($laporan->fresh()->status)->toBe('baru');
});

it('menambahkan peran baru pada pemasangan lama dengan izin yang sama seperti seeder', function (): void {
    $izin = fn (string $peran): array => Role::findByName($peran)->permissions->pluck('name')->sort()->values()->all();
    $peran = array_keys(array_diff_key(RoleSeeder::PERAN, ['super_admin' => true]));
    $awal = array_combine($peran, array_map($izin, $peran));
    $migrasi = require database_path('migrations/2026_12_25_153312_tambah_peran_security_dan_ketua_tim.php');

    $migrasi->down();
    expect(Role::whereIn('name', ['security', 'ketua_tim'])->exists())->toBeFalse()->and(Permission::where('name', 'lihat eksekutif')->exists())->toBeFalse();
    $migrasi->up();
    (require database_path('migrations/2027_01_01_090000_gabungkan_peran.php'))->up();

    expect(array_combine($peran, array_map($izin, $peran)))->toBe($awal);
});

it('memindahkan akun lama ke peran gabungan', function (): void {
    $migrasi = require database_path('migrations/2027_01_01_090000_gabungkan_peran.php');
    $migrasi->down();
    $akun = User::role('pegawai')->firstOrFail();
    foreach (['admin_umum' => 'admin_layanan', 'petugas_loket' => 'admin_layanan', 'pejabat_penyetuju' => 'ketua_tim', 'unit_bisnis' => 'ketua_tim'] as $lama => $baru) {
        $migrasi->down();
        $akun->syncRoles($lama);
        $migrasi->up();
        expect($akun->fresh()->getRoleNames()->all())->toBe([$baru])->and(Role::where('name', $lama)->exists())->toBeFalse()
            ->and($akun->fresh()->can('kelola peminjaman'))->toBeTrue();
    }
});

it('meminta pemilik akun melengkapi akunnya sebelum membuka menu lain', function (): void {
    Storage::fake('local');
    $user = User::role('resepsionis')->firstOrFail();
    DB::table('users')->where('id', $user->id)->update(['sandi_diganti_pada' => null, 'pertanyaan_keamanan' => null, 'foto_path' => null]);
    $this->actingAs($user->fresh());

    $this->get('/panel/surat')->assertRedirect('/panel/akun');
    $this->get('/panel/akun')->assertOk()->assertSee('Lengkapi akun Anda dulu')->assertSee('Unggah foto diri');
    $this->post('/panel/akun/sandi', ['melengkapi' => 1, 'sandi_lama' => 'password', 'sandi_baru' => 'sandi-saya-26', 'sandi_baru_confirmation' => 'sandi-saya-26'])->assertRedirect('/panel/akun');
    $this->post('/panel/akun/pertanyaan', ['melengkapi' => 1, 'pertanyaan' => 'hewan', 'jawaban' => '  Si  MILO ', 'sandi_jawaban' => 'sandi-saya-26'])->assertRedirect('/panel/akun');
    $this->get('/panel/surat')->assertRedirect('/panel/akun');
    $this->post('/panel/akun/foto', ['melengkapi' => 1, 'foto' => UploadedFile::fake()->image('saya.jpg', 400, 400)])->assertRedirect('/panel/surat');

    $this->get('/panel/surat')->assertOk();
    expect($user->fresh()->belumLengkap())->toBe([]);
    Storage::disk('local')->assertExists($user->fresh()->foto_path);
});

it('hanya mewajibkan ganti kata sandi dan foto pada peran yang ditentukan', function (string $peran, array $kurang): void {
    $user = User::role($peran)->firstOrFail();
    DB::table('users')->where('id', $user->id)->update(['sandi_diganti_pada' => null, 'pertanyaan_keamanan' => null, 'foto_path' => null]);

    expect($user->fresh()->belumLengkap())->toBe($kurang);
})->with([
    ['super_admin', ['pertanyaan']],
    ['admin_layanan', ['sandi', 'pertanyaan', 'foto']],
    ['security', ['sandi', 'pertanyaan', 'foto']],
    ['ketua_tim', ['sandi', 'pertanyaan']],
    ['pegawai', ['sandi', 'pertanyaan']],
]);

it('meminta ganti lagi setelah kata sandi diatur orang lain', function (): void {
    $user = User::role('pegawai')->firstOrFail();

    $user->update(['password' => 'dari-super-admin']);

    expect($user->fresh()->belumLengkap())->toBe(['sandi']);
});

it('menjelaskan akun yang belum terhubung ke data pegawai pada halaman paket saya', function (string $peran, string $petunjuk): void {
    DB::table('paket')->insert([
        'kode' => 'PK-TANPA-PEMILIK', 'nama_penerima' => 'Orang Lain', 'foto_path' => 'paket/contoh.jpg', 'status' => 'belum_diambil', 'tiba_pada' => now(),
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $pengguna = User::role($peran)->firstOrFail();
    $pengguna->update(['pegawai_id' => null]);

    $this->actingAs($pengguna)->get('/paket')->assertOk()
        ->assertSee('Akun ini belum terhubung ke data pegawai')->assertSee($petunjuk)->assertDontSee('PK-TANPA-PEMILIK');
})->with([
    'super admin' => ['super_admin', 'Semua paket yang diterima ada di'],
    'pegawai' => ['pegawai', 'Minta super admin mengisi Data pegawai'],
]);

it('tidak memperlihatkan booking layanan kepada pegawai tanpa data pegawai', function (): void {
    $pengunjung = Layanan::catat(['nama' => 'Tamu Layanan', 'kategori' => 'tamu', 'no_wa' => '081234567890']);
    DB::table('booking')->insert([
        'kode' => 'BK-LAYANAN', 'pengunjung_id' => $pengunjung, 'jenis_layanan_id' => 1, 'keperluan' => 'Urusan pribadi tamu',
        'jadwal_usulan' => now()->addDay(), 'status' => 'menunggu', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $pegawai = User::role('pegawai')->firstOrFail();
    $pegawai->update(['pegawai_id' => null]);
    $this->actingAs($pegawai);

    $this->get('/panel/booking')->assertOk()->assertDontSee('BK-LAYANAN')->assertDontSee('Tamu Layanan');
    $this->get('/panel')->assertOk()->assertDontSee('Tamu Layanan')->assertDontSee('Urusan pribadi tamu');
    expect(app(RingkasanPanel::class)->lencana($pegawai)['/panel/booking'] ?? 0)->toBe(0);
});
