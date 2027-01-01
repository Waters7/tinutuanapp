<?php

use App\Domain\Kunjungan\Layanan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed();
    $this->travelTo(now('Asia/Makassar')->next('Monday')->setTime(8, 0));
    daftarkanKiosk();
});

it('membuat kunjungan, memanggil ulang, lalu mengganti nomor terlewat satu kali', function () {
    $this->get('/kiosk')->assertOk()->assertSee('Mahasiswa');
    $this->get('/kiosk/daftar/alumni')->assertOk();
    $this->get('/kiosk/nim?nim=2020001')->assertOk()->assertJsonPath('nama', 'Sinta Mamahit');
    $data = ['nama' => 'Sinta Mamahit', 'kategori' => 'alumni', 'nim' => '2020001', 'keperluan' => 'Legalisir', 'jenis_layanan_id' => 1];
    $kode = 'KJ-'.now('Asia/Makassar')->format('ymd').'-001';
    $this->post('/kiosk/kunjungan', $data)->assertRedirect('/kiosk/kunjungan/'.$kode);
    $this->get('/kiosk/kunjungan/'.$kode)->assertOk()->assertSee('L-001')->assertSee('<svg', false);
    $this->get('/antrian/cek?kode='.$kode)->assertOk()->assertDontSee('Mamahit');
    $this->actingAs(User::where('email', 'admin_layanan1@tinutuan.test')->firstOrFail());
    $this->get('/panel/loket')->assertOk()->assertSee('L-001');
    $this->get('/panel/loket?id=99')->assertForbidden();
    $suara = ['id' => 1, 'kecepatan' => '0.95', 'bel' => 'on'];
    $this->post('/panel/loket', $suara + ['aksi' => 'berikut'])->assertSessionHasNoErrors();
    $this->post('/panel/loket', $suara + ['aksi' => 'ulang', 'nomor' => 1])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('antrian', ['id' => 1, 'jumlah_panggil' => 2]);
    $this->get('/display')->assertOk();
    $this->get('/display/status')->assertOk()->assertJsonPath('aktif.kode_tampil', 'L-001')->assertJsonCount(2, 'panggilan')->assertDontSee('Mamahit');
    $this->post('/panel/loket', $suara + ['aksi' => 'lewati', 'nomor' => 1])->assertSessionHasNoErrors();
    $this->get('/antrian/cek?kode='.$kode)->assertSee('Ambil antrian lagi');
    $this->post('/antrian/ulang', ['kode' => $kode, 'nomor' => 1])->assertSessionHasNoErrors();
    $this->post('/antrian/ulang', ['kode' => $kode, 'nomor' => 1])->assertSessionHasErrors('kode');
    $this->assertDatabaseCount('kunjungan', 1);
    $this->assertDatabaseCount('antrian', 2);
    $this->assertDatabaseHas('antrian', ['kode_tampil' => 'L-002', 'pengganti_dari_id' => 1, 'kunjungan_id' => 1]);
    $this->get(route('panel'))->assertOk()->assertSee('1 menunggu · 0 terlewat');
    $this->post('/panel/loket', $suara + ['aksi' => 'berikut', 'nomor' => 1])->assertSessionHasErrors('aksi');
    $this->post('/panel/loket', $suara + ['aksi' => 'berikut'])->assertSessionHasNoErrors();
    $this->post('/panel/loket', $suara + ['aksi' => 'mulai', 'nomor' => 2])->assertSessionHasNoErrors();
    $this->travel(4)->minutes();
    $this->post('/panel/loket', $suara + ['aksi' => 'selesai', 'nomor' => 2])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('antrian', ['kode_tampil' => 'L-002', 'status' => 'selesai']);
    $this->post('/survei', ['kode' => $kode, 'nilai' => 5, 'keramahan' => 5, 'kebersihan' => 4, 'informasi' => 5])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('survei_kepuasan', ['kunjungan_id' => 1, 'nilai' => 5]);
});

it('mengatur ulang nomor per layanan saat hari WITA berganti', function () {
    $d = ['nama' => 'Tamu uji', 'kategori' => 'tamu', 'keperluan' => 'Informasi'];
    foreach ([1, 2, 1] as $id) {
        Layanan::kunjungi($d + ['jenis_layanan_id' => $id]);
    }
    $this->travel(1)->day();
    Layanan::kunjungi($d + ['jenis_layanan_id' => 1]);
    expect(DB::table('antrian')->orderBy('id')->pluck('kode_tampil')->all())->toBe(['L-001', 'I-001', 'L-002', 'L-001']);
});

it('mencegah bentrok booking, memerlukan persetujuan, dan hanya menerima satu kedatangan', function () {
    $this->get('/booking')->assertOk();
    $this->get('/booking/jadwal/1')->assertOk();
    $data = ['nama' => 'Tamu uji', 'kategori' => 'tamu', 'keperluan' => 'Pertemuan', 'no_wa' => '081234567890',
        'pegawai_tujuan_id' => 1, 'jadwal_usulan' => Layanan::hari().'T10:00'];
    $this->post('/booking', $data)->assertSessionHasNoErrors();
    $kode = DB::table('booking')->value('kode');
    $this->get('/booking/status?kode='.$kode)->assertOk()->assertSee($kode);
    $this->post('/booking', $data)->assertSessionHasErrors('jadwal_usulan');
    $this->post('/kiosk/booking', compact('kode'))->assertSessionHasErrors('kode');
    $this->actingAs(User::where('email', 'admin@tinutuan.test')->firstOrFail());
    $this->get('/panel/booking')->assertOk()->assertSee($kode);
    $this->post('/panel/booking/1', ['status' => 'ditolak'])->assertSessionHasErrors('alasan');
    $this->post('/panel/booking/1', ['status' => 'disetujui'])->assertSessionHasNoErrors();
    $this->post('/kiosk/booking', compact('kode'))->assertSessionHasNoErrors();
    $this->post('/kiosk/booking', compact('kode'))->assertSessionHasErrors('kode');
    $this->assertDatabaseHas('booking', ['kode' => $kode, 'status' => 'hadir']);
    $this->assertDatabaseCount('kunjungan', 1);
    $this->get('/panel/kunjungan')->assertOk();
    $this->get('/panel/laporan')->assertOk()->assertSee('Tunggu (mnt)');
    $this->get('/panel/laporan?periode=bulanan&format=xlsx')->assertOk()->assertDownload();
    $this->get('/panel/laporan?periode=tahunan&format=pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
});
it('membatasi rekaman VIP, foto privat dan rekap kelompok kecil', function () {
    Storage::fake('local');
    $this->actingAs(User::where('email', 'resepsionis@tinutuan.test')->firstOrFail());
    $this->get('/panel/kunjungan/vip')->assertOk();
    $data = ['nama' => 'Tamu VIP Uji', 'kategori' => 'tamu', 'keperluan' => 'Rapat sensitif'];
    $this->post('/panel/kunjungan/vip', $data)->assertSessionHasErrors('foto');
    $this->post('/panel/kunjungan/vip', $data + ['foto' => UploadedFile::fake()->image('foto.jpg')])->assertSessionHasNoErrors();
    $kunjungan = DB::table('kunjungan')->first();
    expect($kunjungan->is_vip)->toBeTruthy();
    Storage::disk('local')->assertExists($kunjungan->foto_path);
    $tautan = berkas($kunjungan->foto_path);
    $this->get($tautan)->assertOk();
    $this->actingAs(User::where('email', 'pimpinan@tinutuan.test')->firstOrFail());
    $this->get($tautan)->assertForbidden();
    $this->get('/panel/kunjungan')->assertForbidden();
    $this->get('/panel/laporan?kelompok=keperluan')->assertOk()->assertDontSee('Rapat sensitif');
});

it('mengembalikan isian kiosk saat foto melebihi 24 megapiksel', function () {
    $data = ['nama' => 'Tamu Uji', 'kategori' => 'tamu', 'keperluan' => 'Pertemuan'];
    $foto = UploadedFile::fake()->image('foto.jpg', 6001, 4000);

    $respons = $this->from('/kiosk/daftar/tamu')->post('/kiosk/kunjungan', $data + compact('foto'));

    $respons->assertRedirect('/kiosk/daftar/tamu')
        ->assertSessionHasErrors(['foto' => 'Pilih foto yang dapat dibaca dengan resolusi maksimal 24 megapiksel.'])
        ->assertSessionHasInput($data);
    $this->assertDatabaseCount('kunjungan', 0);
});

it('membuka kiosk di perangkat terdaftar dan display untuk tamu serta menjaga akses loket dan hasil pribadi', function () {
    $this->get('/kiosk')->assertOk()->assertSee('Ada keperluan apa hari ini?');
    $this->get('/kiosk/daftar/tamu')->assertOk()->assertSee('resetIdle');
    $this->post('/kiosk/kunjungan', [
        'nama' => 'Tamu Merdeka', 'kategori' => 'tamu', 'keperluan' => 'Pertemuan',
    ])->assertSessionHasNoErrors();
    $kode = DB::table('kunjungan')->value('kode');
    $this->get('/kiosk/kunjungan/'.$kode)->assertOk()->assertSee('Tamu Merdeka')->assertSee('<a class="btn" href="/kiosk">Kembali ke buku tamu</a>', false);
    $this->get('/kiosk')->assertOk();
    $this->get('/kiosk/kunjungan/'.$kode)->assertRedirect('/kiosk');
    $this->get('/antrian/cek')->assertOk()->assertSee('href="/kiosk"', false);
    $this->flushSession();
    $this->get('/kiosk/kunjungan/'.$kode)->assertRedirect('/kiosk');
    $this->get('/display')->assertOk()->assertSee('Aktifkan suara');
    $this->getJson('/display/status')->assertOk()->assertDontSee('Tamu Merdeka');
    $this->get('/panel/loket')->assertRedirect('/login');
});

it('membatasi pencarian NIM per IP dan hanya mengembalikan nama dan prodi', function () {
    DB::table('mahasiswa_alumni')->where('nim', '2020001')->update(['no_wa' => '081234567890']);
    for ($i = 0; $i < 10; $i++) {
        $this->getJson('/kiosk/nim?nim=2020001')->assertOk()
            ->assertExactJson(['nama' => 'Sinta Mamahit', 'prodi' => 'D-III Gizi']);
    }
    $this->flushSession();
    $this->getJson('/kiosk/nim?nim=2020001')->assertTooManyRequests();
    $this->get('/kiosk')->assertOk();
});

it('memindahkan slot saat jadwal berubah dan menolak keputusan dari tampilan lama', function () {
    $hari = Layanan::hari();
    $data = ['nama' => 'Tamu Privat', 'kategori' => 'tamu', 'keperluan' => 'Diskusi internal',
        'no_wa' => '081234567890', 'pegawai_tujuan_id' => 1];
    $this->get('/booking')->assertOk()->assertDontSee('Bagian Umum');
    $this->post('/booking', $data + ['jadwal_usulan' => $hari.'T10:00'])->assertSessionHasNoErrors();
    $this->post('/booking', $data + ['jadwal_usulan' => $hari.'T10:30'])->assertSessionHasNoErrors();
    $kode = DB::table('booking')->where('id', 1)->value('kode');
    $this->actingAs(User::role('pegawai')->firstOrFail())->get('/panel/booking?pilih=1')->assertOk()->assertDontSee($kode);
    $this->actingAs(User::role('admin_layanan')->firstOrFail());
    $this->get('/panel/booking?pilih=1')->assertOk()->assertSee($kode)->assertSee('Tanggal baru');
    $url = '/panel/booking/1';
    $ubah = ['status_awal' => 'menunggu', 'status' => 'dijadwalkan_ulang', 'alasan' => 'Rapat pimpinan'];
    $this->post($url, $ubah + ['jadwal_final' => $hari.'T10:00'])
        ->assertSessionHasErrors(['jadwal_final' => 'Pilih jadwal baru yang berbeda dari jadwal saat ini.']);
    $this->post($url, $ubah + ['jadwal_final' => $hari.'T10:30'])
        ->assertSessionHasErrors(['jadwal_final' => 'Jadwal tidak tersedia. Pilih hari dan jam lain saat loket buka.']);
    $this->assertDatabaseHas('booking', ['kode' => $kode, 'status' => 'menunggu', 'jadwal_final' => null]);

    $this->post($url, $ubah + ['jadwal_final' => $hari.'T11:00'])->assertSessionHasNoErrors()
        ->assertSessionHas('booking_url', route('booking.panel', ['pilih' => 1]).'#janji-1');

    $this->getJson('/booking/jadwal/1?tanggal='.$hari)->assertOk()->assertJsonCount(1)
        ->assertJsonPath('0.jam.10:00', true)->assertJsonPath('0.jam.10:30', false)->assertJsonPath('0.jam.11:00', false);
    $this->post($url, ['status_awal' => 'menunggu', 'status' => 'disetujui'])->assertSessionHasErrors('status');
    $this->post($url, ['jadwal_awal' => $hari.'T10:00', 'status' => 'ditolak', 'alasan' => 'Tampilan lama'])
        ->assertSessionHasErrors('status');
    $this->assertDatabaseHas('booking', ['kode' => $kode, 'status' => 'dijadwalkan_ulang', 'jadwal_final' => $hari.' 03:00:00']);
    auth()->logout();
    $this->get('/booking/status?kode='.$kode)->assertOk()->assertSee('Wakil Direktur I')->assertSee('Jadwal baru')
        ->assertSee('11.00')->assertSee('10.00')->assertSee('Rapat pimpinan')->assertSee('Kode QR')
        ->assertDontSee('Tamu Privat')->assertDontSee('Diskusi internal')->assertDontSee('081234567890');
});

it('menutup jadwal akhir pekan dan menolak pencarian pegawai nonaktif', function () {
    $sabtu = now('Asia/Makassar')->next('Saturday')->toDateString();
    $this->getJson('/booking/jadwal/1')->assertOk()->assertJsonCount(10);
    $this->getJson('/booking/jadwal/1?tanggal='.$sabtu)->assertOk()->assertJsonPath('0.jam.10:00', false);
    DB::table('pegawai')->where('id', 1)->update(['aktif' => false]);
    $this->getJson('/booking/jadwal/1')->assertNotFound();
});

it('menutup tanggal booking sesuai kalender', function () {
    $tgl = Layanan::hari();
    DB::table('kalender_akademik')->insert(['judul' => 'Hari libur uji', 'jenis' => 'libur', 'mulai' => $tgl, 'selesai' => $tgl, 'memblokir_layanan' => true, 'sumber' => 'manual', 'warna' => '#112233']);
    $this->get('/booking/jadwal/1')->assertJsonPath('0.jam.10:00', false);
    $this->post('/booking', ['nama' => 'Tamu uji', 'kategori' => 'tamu', 'keperluan' => 'Diskusi', 'no_wa' => '081234567890', 'pegawai_tujuan_id' => 1, 'jadwal_usulan' => $tgl.'T10:00'])->assertSessionHasErrors('jadwal_usulan');
    $this->assertDatabaseCount('booking', 0);
});

it('mencatat keluar tamu tanpa antrian dan menahan nomor yang masih aktif', function (): void {
    $tamu = Layanan::kunjungi(['nama' => 'Tamu Rapat', 'kategori' => 'tamu', 'keperluan' => 'Rapat']);
    $antri = Layanan::kunjungi(['nama' => 'Alumni Antri', 'kategori' => 'alumni', 'keperluan' => 'Legalisir', 'jenis_layanan_id' => 1]);
    $this->actingAs(User::role('admin_layanan')->firstOrFail());
    $this->get('/panel/kunjungan')->assertOk()->assertDontSee('Catat keluar');
    $this->post(route('kunjungan.keluar', $tamu->id))->assertForbidden();

    $this->actingAs(User::role('resepsionis')->firstOrFail());
    $this->get('/panel/kunjungan')->assertSee('Catat keluar Tamu Rapat')->assertSee('Antrian L-001 aktif')->assertDontSee('Catat keluar Alumni Antri');
    $this->post(route('kunjungan.keluar', $antri->id))->assertSessionHasErrors('kunjungan');
    $this->travel(30)->minutes();
    $this->post(route('kunjungan.keluar', $tamu->id))->assertSessionHasNoErrors();
    $keluar = $tamu->fresh()->waktu_keluar;
    expect(Layanan::waktu($keluar))->toBe('08.30')->and($antri->fresh()->waktu_keluar)->toBeNull();

    $this->travel(5)->minutes();
    $this->post(route('kunjungan.keluar', $tamu->id))->assertSessionHasErrors('kunjungan');
    expect($tamu->fresh()->waktu_keluar)->toBe($keluar);
    $this->get('/panel/kunjungan?status=berkunjung')->assertSee('Alumni Antri')->assertDontSee('Tamu Rapat');
});

it('tidak mengarang waktu keluar untuk kunjungan hari sebelumnya', function (): void {
    $tamu = Layanan::kunjungi(['nama' => 'Tamu Kemarin', 'kategori' => 'tamu', 'keperluan' => 'Rapat']);
    $kemarin = Layanan::hari();
    $this->travel(1)->days();
    $this->actingAs(User::role('super_admin')->firstOrFail());

    $this->post(route('kunjungan.keluar', $tamu->id))->assertSessionHasErrors('kunjungan');

    expect($tamu->fresh()->waktu_keluar)->toBeNull();
    $this->get('/panel/kunjungan')->assertSee('Tidak tercatat')->assertDontSee('Catat keluar Tamu Kemarin');
    $this->get('/panel/laporan?modul=ringkasan&tanggal='.$kemarin)->assertOk()->assertSee('Keluar tidak tercatat')->assertDontSee('Masih berkunjung');
});

it('membuka kembali kunjungan saat nomor terlewat diganti setelah tamu keluar', function (): void {
    $kunjungan = Layanan::kunjungi(['nama' => 'Tamu', 'kategori' => 'tamu', 'keperluan' => 'Legalisir', 'jenis_layanan_id' => 1]);
    DB::table('antrian')->update(['status' => 'terlewat', 'dipanggil_pada' => now('UTC')]);
    Layanan::keluar($kunjungan->id);

    $this->post('/antrian/ulang', ['kode' => $kunjungan->kode, 'nomor' => 1])->assertSessionHasNoErrors();

    expect($kunjungan->fresh()->waktu_keluar)->toBeNull();
});

it('membatalkan booking hanya dengan nomor WhatsApp pemohon dan membuka jadwalnya', function (): void {
    $data = ['nama' => 'Tamu uji', 'kategori' => 'tamu', 'keperluan' => 'Pertemuan', 'no_wa' => '081234567890',
        'pegawai_tujuan_id' => 1, 'jadwal_usulan' => Layanan::hari().'T10:00'];
    $this->post('/booking', $data)->assertSessionHasNoErrors();
    $kode = DB::table('booking')->value('kode');
    $this->get('/booking/status?kode='.$kode)->assertSee('Batalkan kedatangan');

    $this->post('/booking/batal', ['kode' => $kode, 'no_wa' => '081234567891'])->assertSessionHasErrors('no_wa');
    $this->post('/booking/batal', ['kode' => 'BK-000000-999', 'no_wa' => '081234567890'])
        ->assertSessionHasErrors(['no_wa' => 'Kode booking dan nomor WhatsApp tidak cocok.']);
    $this->assertDatabaseHas('booking', ['kode' => $kode, 'status' => 'menunggu']);

    $this->post('/booking/batal', ['kode' => $kode, 'no_wa' => '+62 812-3456-7890'])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('booking', ['kode' => $kode, 'status' => 'dibatalkan']);
    $this->getJson('/booking/jadwal/1?tanggal='.Layanan::hari())->assertJsonPath('0.jam.10:00', true);
    $this->get('/booking/status?kode='.$kode)->assertSee('sudah dibatalkan')->assertDontSee('Kode QR');
    $this->post('/kiosk/booking', compact('kode'))->assertSessionHasErrors('kode');
    $this->actingAs(User::role('admin_layanan')->firstOrFail());
    $this->post('/panel/booking/1', ['status' => 'disetujui'])->assertSessionHasErrors('status');
    $this->get('/panel/booking?status=dibatalkan')->assertOk()->assertSee($kode)->assertDontSee('Tinjau booking');
});

it('menolak pembatalan booking yang jadwalnya sudah lewat', function (): void {
    $this->post('/booking', ['nama' => 'Tamu uji', 'kategori' => 'tamu', 'keperluan' => 'Pertemuan', 'no_wa' => '081234567890',
        'pegawai_tujuan_id' => 1, 'jadwal_usulan' => Layanan::hari().'T10:00'])->assertSessionHasNoErrors();
    $this->travel(3)->hours();

    $this->post('/booking/batal', ['kode' => DB::table('booking')->value('kode'), 'no_wa' => '081234567890'])->assertSessionHasErrors('kode');

    $this->assertDatabaseHas('booking', ['status' => 'menunggu']);
});

it('menampilkan komentar survei kepada pengelola tetapi tidak kepada pimpinan', function (): void {
    $kunjungan = Layanan::kunjungi(['nama' => 'Tamu', 'kategori' => 'tamu', 'keperluan' => 'Konsultasi']);
    $this->post('/survei', ['kode' => $kunjungan->kode, 'nilai' => 4, 'keramahan' => 5, 'kebersihan' => 3, 'informasi' => 4, 'komentar' => 'Petugas ramah'])->assertSessionHasNoErrors();

    $this->actingAs(User::role('admin_layanan')->firstOrFail())->get('/panel/laporan')->assertOk()->assertSee('Petugas ramah')->assertSee('1 penilaian');
    $this->get('/panel/laporan?tanggal='.now('Asia/Makassar')->subDay()->toDateString())->assertOk()->assertDontSee('Petugas ramah');
    $this->actingAs(User::role('pimpinan')->firstOrFail())->get('/panel/laporan')->assertOk()->assertDontSee('Petugas ramah')->assertDontSee('Survei layanan');
});

it('menyaring kunjungan menurut tanggal WITA', function (): void {
    $this->travelTo(now('Asia/Makassar')->setTime(7, 30));
    Layanan::kunjungi(['nama' => 'Tamu Pagi', 'kategori' => 'tamu', 'keperluan' => 'Rapat']);
    $hari = Layanan::hari();
    $this->travel(1)->days();
    Layanan::kunjungi(['nama' => 'Tamu Esok', 'kategori' => 'tamu', 'keperluan' => 'Rapat']);

    $this->actingAs(User::role('resepsionis')->firstOrFail())->get('/panel/kunjungan?tanggal='.$hari)
        ->assertOk()->assertSee('Tamu Pagi')->assertDontSee('Tamu Esok');
});

it('meneruskan pengunjung ke loket lain dengan kunjungan yang sama', function (): void {
    $kunjungan = Layanan::kunjungi(['nama' => 'Tamu', 'kategori' => 'tamu', 'keperluan' => 'Legalisir', 'jenis_layanan_id' => 1]);
    $this->actingAs(User::where('email', 'admin_layanan1@tinutuan.test')->firstOrFail());
    $isi = ['id' => 1, 'kecepatan' => '0.95'];
    $this->post('/panel/loket', $isi + ['aksi' => 'berikut'])->assertSessionHasNoErrors();
    $this->get('/panel/loket')->assertOk()->assertSee('Teruskan ke loket lain');
    $this->post('/panel/loket', $isi + ['aksi' => 'alihkan', 'nomor' => 1])->assertSessionHasErrors('tujuan');
    $this->post('/panel/loket', $isi + ['aksi' => 'alihkan', 'nomor' => 1, 'tujuan' => 1])->assertSessionHasErrors('tujuan');
    $this->assertDatabaseHas('antrian', ['id' => 1, 'status' => 'dipanggil']);

    $this->post('/panel/loket', $isi + ['aksi' => 'alihkan', 'nomor' => 1, 'tujuan' => 2])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('antrian', ['id' => 1, 'status' => 'selesai']);
    $this->assertDatabaseHas('antrian', ['id' => 2, 'status' => 'menunggu', 'loket_id' => 2, 'kunjungan_id' => $kunjungan->id]);
    expect($kunjungan->fresh()->waktu_keluar)->toBeNull();
    $this->post('/panel/loket', $isi + ['aksi' => 'alihkan', 'nomor' => 1, 'tujuan' => 2])->assertSessionHasErrors('aksi');
});

it('menyaring booking menurut jadwal akhir', function (): void {
    $dasar = ['pengunjung_id' => Layanan::catat(['nama' => 'Tamu', 'kategori' => 'tamu']), 'keperluan' => 'Rapat', 'pegawai_tujuan_id' => DB::table('pegawai')->value('id')];
    DB::table('booking')->insert($dasar + ['kode' => 'BK-GESER', 'jadwal_usulan' => '2026-12-28 01:00:00', 'jadwal_final' => '2026-12-29 01:00:00']);
    $this->actingAs(User::role('admin_layanan')->firstOrFail());
    $this->get('/panel/booking?tanggal=2026-12-29')->assertOk()->assertSee('BK-GESER');
    $this->get('/panel/booking?tanggal=2026-12-28')->assertOk()->assertDontSee('BK-GESER');
});

it('menjadwalkan kedatangan layanan terpadu dan memberi nomor antrian saat tiba', function (): void {
    $data = ['nama' => 'Sinta Mamahit', 'kategori' => 'alumni', 'nim' => '2020001', 'keperluan' => 'Legalisir 5 lembar',
        'no_wa' => '081234567890', 'jenis_layanan_id' => 1, 'jadwal_usulan' => Layanan::hari().'T10:00'];
    $this->get('/booking')->assertOk()->assertSeeInOrder(['Layanan di loket', 'Legalisir', 'Menemui orang atau unit', 'Bertemu siapa?']);
    foreach (range(1, 3) as $urutan) {
        $this->post('/booking', $data)->assertSessionHasNoErrors();
    }
    $this->post('/booking', $data)->assertSessionHasErrors('jadwal_usulan');
    $this->getJson('/booking/jadwal/layanan/1?tanggal='.Layanan::hari())
        ->assertJsonPath('0.jam.10:00', false)->assertJsonPath('0.jam.10:30', true);

    $kode = DB::table('booking')->value('kode');
    $this->assertDatabaseHas('booking', ['kode' => $kode, 'status' => 'disetujui', 'pegawai_tujuan_id' => null]);
    $this->get('/booking/status?kode='.$kode)->assertOk()->assertSee('Layanan Legalisir')->assertDontSee('Tunggu konfirmasi');
    $this->actingAs(User::role('admin_layanan')->firstOrFail())->get('/panel/booking?cari=Legalisir')->assertOk()->assertSee($kode);

    $this->post('/kiosk/booking', compact('kode'))->assertSessionHasNoErrors();
    $this->assertDatabaseHas('antrian', ['jenis_layanan_id' => 1, 'kode_tampil' => 'BL-001', 'dari_booking' => true]);
});

it('mendahulukan booking yang sudah check-in atas pilihan admin layanan', function (): void {
    $tamu = ['nama' => 'Tamu', 'kategori' => 'tamu', 'keperluan' => 'Legalisir', 'jenis_layanan_id' => 1];
    Layanan::kunjungi($tamu);
    $this->post('/booking', $tamu + ['no_wa' => '081234567890', 'jadwal_usulan' => Layanan::hari().'T10:00'])->assertSessionHasNoErrors();
    $this->post('/kiosk/booking', ['kode' => DB::table('booking')->value('kode')])->assertSessionHasNoErrors();
    expect(DB::table('antrian')->orderBy('id')->pluck('kode_tampil')->all())->toBe(['L-001', 'BL-001']);

    $this->actingAs(User::role('admin_layanan')->firstOrFail());
    $isi = ['id' => 1, 'kecepatan' => '0.95'];
    $this->get('/panel/loket?id=1')->assertOk()->assertSeeInOrder(['Booking sudah check-in', 'BL-001', 'Jadwal 10.00', 'Dahulukan']);
    $this->get(route('panel'))->assertOk()->assertSee('1 booking sudah check-in');
    $this->post('/panel/loket', $isi + ['aksi' => 'dahulukan', 'lagi' => 1])->assertSessionHasErrors('aksi');
    $this->post('/panel/loket', $isi + ['aksi' => 'dahulukan', 'lagi' => 2])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('antrian', ['id' => 2, 'status' => 'dipanggil']);
    $this->assertDatabaseHas('antrian', ['id' => 1, 'status' => 'menunggu']);
    $this->assertDatabaseHas('activity_log', ['description' => 'antrian.dahulukan']);

    $this->post('/panel/loket', $isi + ['aksi' => 'lewati', 'nomor' => 2])->assertSessionHasNoErrors();
    $this->post('/antrian/ulang', ['kode' => DB::table('kunjungan')->where('id', 2)->value('kode'), 'nomor' => 2])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('antrian', ['kode_tampil' => 'BL-002', 'pengganti_dari_id' => 2, 'dari_booking' => true]);
});

it('menampilkan nomor dan posisi antrian di halaman booking setelah check-in', function (): void {
    Layanan::kunjungi(['nama' => 'Tamu lebih dulu', 'kategori' => 'tamu', 'keperluan' => 'Legalisir', 'jenis_layanan_id' => 1]);
    $this->post('/booking', ['nama' => 'Sinta Mamahit', 'kategori' => 'alumni', 'nim' => '2020001', 'keperluan' => 'Legalisir',
        'no_wa' => '081234567890', 'jenis_layanan_id' => 1, 'jadwal_usulan' => Layanan::hari().'T10:00'])->assertSessionHasNoErrors();
    $kode = DB::table('booking')->value('kode');
    $this->getJson('/booking/status?ringkas=1&kode='.$kode)->assertExactJson(['status' => 'disetujui']);
    $this->get('/booking/status?kode='.$kode)->assertOk()->assertDontSee('BL-001');

    $this->post('/kiosk/booking', compact('kode'))->assertSessionHasNoErrors();

    $this->getJson('/booking/status?ringkas=1&kode='.$kode)->assertExactJson(['status' => 'hadir']);
    $this->get('/booking/status?kode='.$kode)->assertOk()->assertSeeInOrder(['BL-001', 'Di depan Anda', '1 orang'])->assertDontSee('Sinta Mamahit');

    $this->travel(1)->day();
    $this->get('/booking/status?kode='.$kode)->assertOk()->assertDontSee('BL-001')->assertSee('sudah tercatat di resepsionis');
});

it('tidak menampilkan antrian untuk kedatangan menemui pegawai', function (): void {
    $this->post('/booking', ['nama' => 'Tamu uji', 'kategori' => 'tamu', 'keperluan' => 'Pertemuan', 'no_wa' => '081234567890',
        'pegawai_tujuan_id' => 1, 'jadwal_usulan' => Layanan::hari().'T10:00'])->assertSessionHasNoErrors();
    $this->actingAs(User::role('admin_layanan')->firstOrFail())->post('/panel/booking/1', ['status' => 'disetujui'])->assertSessionHasNoErrors();
    $kode = DB::table('booking')->value('kode');
    $this->post('/kiosk/booking', compact('kode'))->assertSessionHasNoErrors();

    $this->get('/booking/status?kode='.$kode)->assertOk()->assertSee('sudah tercatat di resepsionis')->assertDontSee('Posisi antrian');
});

it('membatasi booking per peramban tanpa menghalangi pengunjung lain di jaringan yang sama', function (): void {
    $peramban = fn (string $huruf) => $this->withCookie(config('session.cookie'), str_repeat($huruf, 40));
    foreach (range(1, 5) as $urutan) {
        $peramban('a')->post('/booking', [])->assertRedirect();
    }

    $peramban('a')->post('/booking', [])->assertTooManyRequests();
    $peramban('b')->post('/booking', [])->assertRedirect();
});

it('menolak booking tanpa urusan, dengan dua urusan, atau untuk loket yang ditutup', function (): void {
    $data = ['nama' => 'Tamu', 'kategori' => 'tamu', 'keperluan' => 'Tanya', 'no_wa' => '081234567890', 'jadwal_usulan' => Layanan::hari().'T10:00'];
    $this->post('/booking', $data)->assertSessionHasErrors('pegawai_tujuan_id');
    $this->post('/booking', $data + ['pegawai_tujuan_id' => 1, 'jenis_layanan_id' => 1])->assertSessionHasErrors('pegawai_tujuan_id');
    DB::table('loket')->update(['aktif' => false]);
    $this->post('/booking', $data + ['jenis_layanan_id' => 1])->assertSessionHasErrors('jadwal_usulan');
    $this->getJson('/booking/jadwal/layanan/1')->assertNotFound();
    $this->assertDatabaseCount('booking', 0);
});

it('menerima tujuan yang diketik bebas sampai tamu check-in', function (): void {
    $pegawai = DB::table('pegawai')->value('nama');
    $this->get('/booking')->assertOk()->assertSee('Tulis nama, jabatan, atau unit')->assertDontSee($pegawai);
    $this->getJson('/booking/jadwal?tanggal='.Layanan::hari())->assertOk()->assertJsonPath('0.jam.10:00', true);
    $data = ['nama' => 'Tamu uji', 'kategori' => 'tamu', 'keperluan' => 'Kerja sama', 'no_wa' => '081234567890',
        'tujuan_lain' => ' Subbag Akademik ', 'jadwal_usulan' => Layanan::hari().'T10:00'];
    $this->post('/booking', $data)->assertSessionHasNoErrors();
    $this->post('/booking', $data)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('booking', ['id' => 2, 'tujuan_lain' => 'Subbag Akademik', 'pegawai_tujuan_id' => null, 'jenis_layanan_id' => null, 'status' => 'menunggu']);
    $kode = DB::table('booking')->value('kode');
    $this->get('/booking/status?kode='.$kode)->assertOk()->assertSee('Subbag Akademik');

    $this->actingAs(User::role('super_admin')->firstOrFail());
    $this->get('/panel')->assertOk()->assertSee('Subbag Akademik');
    $this->get('/panel/booking?cari=akademik')->assertOk()->assertSee($kode)->assertSee(route('booking.jadwal.umum'));
    $this->post('/panel/booking/1', ['status' => 'dijadwalkan_ulang', 'alasan' => 'Ada rapat', 'jadwal_final' => Layanan::hari().'T11:00'])->assertSessionHasNoErrors();
    $this->post('/kiosk/booking', compact('kode'))->assertSessionHasNoErrors();
    $this->get('/panel/kunjungan')->assertOk()->assertSee('Subbag Akademik');
    $this->get('/panel/laporan?kelompok=tujuan')->assertOk()->assertSee('Subbag Akademik');
});

it('tidak menghubungkan nama yang diketik ke data pegawai dan menolak dua urusan', function (): void {
    $data = ['nama' => 'Tamu uji', 'kategori' => 'tamu', 'keperluan' => 'Diskusi', 'no_wa' => '081234567890', 'jadwal_usulan' => Layanan::hari().'T10:00',
        'tujuan_lain' => DB::table('pegawai')->value('nama')];

    $this->post('/booking', $data)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('booking', ['tujuan_lain' => $data['tujuan_lain'], 'pegawai_tujuan_id' => null]);
    $this->post('/booking', $data + ['jenis_layanan_id' => 1])->assertSessionHasErrors('tujuan_lain');
});

it('mencatat tujuan yang diketik di buku tamu', function (): void {
    $this->get('/kiosk/daftar/tamu')->assertOk()->assertSee('Bertemu siapa');
    $this->post('/kiosk/kunjungan', ['nama' => 'Tamu uji', 'kategori' => 'tamu', 'keperluan' => 'Rapat', 'tujuan_lain' => 'Wadir III'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('kunjungan', ['tujuan_lain' => 'Wadir III', 'pegawai_tujuan_id' => null]);
});
