<?php

use App\Console\CadangkanDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

it('menghapus foto berusia satu tahun kecuali yang terikat berita acara', function () {
    $this->freezeTime();
    $disk = Storage::fake('local');
    $tamu = DB::table('pengunjung')->insertGetId(['kategori' => 'tamu', 'nama' => 'Tamu uji']);
    $pos = DB::table('pos_jaga')->insertGetId(['nama' => 'Uji', 'pin_hash' => 'contoh']);
    $lama = now()->subYears(2);
    foreach (['lama' => $lama, 'baru' => now()] as $kode => $tanggal) {
        $disk->put("kunjungan/$kode.jpg", 'foto');
        DB::table('kunjungan')->insert(['kode' => $kode, 'pengunjung_id' => $tamu, 'keperluan' => 'Uji',
            'waktu_masuk' => $tanggal, 'foto_path' => "kunjungan/$kode.jpg"]);
    }
    foreach (['lama' => $lama, 'baru' => now(), 'bukti' => $lama] as $kode => $tanggal) {
        $disk->put("keamanan/$kode.jpg", 'foto');
        $id = DB::table('laporan_kejadian')->insertGetId([
            'pos_jaga_id' => $pos, 'nama_petugas' => 'Petugas uji', 'kategori' => 'keamanan', 'tingkat' => 'berat',
            'lokasi' => 'Lobi', 'waktu_kejadian' => $tanggal, 'kronologi' => 'Uji', 'ip_hash' => 'uji',
        ]);
        DB::table('foto_kejadian')->insert(['laporan_kejadian_id' => $id, 'path' => "keamanan/$kode.jpg", 'created_at' => $tanggal]);
        if ($kode === 'bukti') {
            DB::table('berita_acara')->insert(['laporan_kejadian_id' => $id, 'nomor' => 'BA-UJI', 'isi' => 'Bukti']);
        }
    }
    $this->artisan('tinutuan:retensi-foto')->assertSuccessful();
    $disk->assertMissing(['kunjungan/lama.jpg', 'keamanan/lama.jpg']);
    $disk->assertExists(['kunjungan/baru.jpg', 'keamanan/baru.jpg', 'keamanan/bukti.jpg']);
    $this->assertDatabaseHas('kunjungan', ['kode' => 'lama', 'foto_path' => null]);
    $this->assertDatabaseCount('foto_kejadian', 2);
    $this->artisan('tinutuan:retensi-foto')->assertSuccessful();
    $this->assertDatabaseCount('foto_kejadian', 2);
});

it('merotasi hanya cadangan milik aplikasi setelah proses simulasi berhasil', function () {
    $disk = Storage::fake('local');
    $nama = fn ($n) => 'cadangan/tinutuan-'.today('Asia/Makassar')->subDays($n)->toDateString().'.sql';
    foreach ([$nama(13), $nama(14), 'cadangan/manual.sql'] as $file) {
        $disk->put($file, 'uji');
    }
    Process::preventStrayProcesses();
    Process::fake(['*' => function ($proses) use ($disk) {
        expect(implode(' ', $proses->command))->not->toContain('sandi-uji');
        $part = collect($disk->files('cadangan'))->first(fn ($file) => str_ends_with($file, '.part'));
        $disk->put($part, '-- SQL contoh');

        return Process::result();
    }]);
    $konfigurasi = ['driver' => 'mysql', 'host' => 'contoh.invalid', 'port' => 3306, 'username' => 'uji', 'password' => 'sandi-uji', 'database' => 'uji'];
    app(CadangkanDatabase::class)->jalankan($konfigurasi);
    $disk->assertMissing($nama(14));
    $disk->assertExists([$nama(0), $nama(13), 'cadangan/manual.sql']);
    expect($disk->files('cadangan'))->toHaveCount(3);
});
