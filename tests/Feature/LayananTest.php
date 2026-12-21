<?php

use App\Domain\Keamanan\Laporan;
use App\Domain\Legalisir\Legalisir;
use App\Domain\Paket\Paket;
use App\Domain\Surat\SuratMasuk;
use App\Domain\Tiket\Tiket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    $this->seed();
    Storage::fake('local');
    $this->staf = User::role('admin_layanan')->firstOrFail();
    $this->pegawai = User::role('pegawai')->firstOrFail();
});

it('mengunci tahapan legalisir dan mempertahankan nomor ijazah saat diterima', function () {
    $this->actingAs($this->staf)->get('/panel/legalisir?nim=2020001')->assertOk();
    $this->post('/panel/legalisir', ['nim' => '2020001', 'terbit' => 'on', 'jenis_dokumen' => 'ijazah', 'jumlah_lembar' => 3, 'nomor_ijazah' => 'MANUAL-01'])->assertSessionHasNoErrors();
    $r = Legalisir::firstOrFail();
    expect($r->nomor)->toContain('/LGL/')->and($r->nomor_ijazah)->toBe('MANUAL-01');
    $this->post('/panel/legalisir/'.$r->id, ['status' => 'diproses'])->assertStatus(409);
    foreach (['diterima', 'diproses', 'ditandatangani', 'siap_diambil'] as $status) {
        $this->post('/panel/legalisir/'.$r->id, ['status' => $status, 'diambil_oleh' => 'Alumni'])->assertRedirect();
    }
    expect($r->fresh()->status)->toBe('diambil');
    $this->get('/panel/legalisir')->assertOk()->assertSee('MANUAL-01');
});

it('merekam foto, membatasi tampilan paket dan menyimpan bukti penyerahan', function () {
    $this->actingAs($this->staf)->post('/panel/paket', [
        'foto' => UploadedFile::fake()->image('paket.jpg'), 'kurir' => 'Pos', 'resi' => 'AB-CDE', 'pemilik_pegawai_id' => $this->pegawai->pegawai_id,
    ])->assertSessionHasNoErrors();
    $item = Paket::firstOrFail();
    Storage::disk('local')->assertExists($item->foto_path);
    $this->get('/panel/paket')->assertOk()->assertSee('AB-CDE');
    $this->actingAs($this->pegawai)->get('/paket')->assertOk()->assertSee('AB-CDE');
    $this->get('/panel/paket')->assertForbidden();
    $this->actingAs($this->staf)->post('/panel/paket/'.$item->id, [
        'foto_serah' => UploadedFile::fake()->image('serah.jpg'), 'diambil_oleh' => 'Penerima',
    ])->assertSessionHasNoErrors();
    expect($item->fresh()->status)->toBe('diambil');
});

it('mengagendakan surat dan mencatat disposisi', function () {
    $isi = ['perihal' => 'Kunjungan', 'tanggal_surat' => '2026-12-10'];
    $this->actingAs($this->staf)->post('/panel/surat/masuk', $isi + ['nomor_surat' => 'XYZ', 'asal' => 'Kampus', 'tanggal_terima' => '2026-12-11'])->assertSessionHasNoErrors();
    $r = SuratMasuk::firstOrFail();
    $this->post('/panel/surat/'.$r->id.'/disposisi', ['ke_unit_id' => DB::table('unit_kerja')->value('id'), 'catatan' => 'Tindak lanjuti'])->assertSessionHasNoErrors();
    $this->get('/panel/surat?q=XYZ')->assertOk()->assertSee('Tindak lanjuti');
    $this->post('/panel/surat/keluar', $isi + ['penandatangan' => 'Direktur', 'tujuan' => 'Kampus', 'kode_klasifikasi' => 'ABC'])->assertSessionHasNoErrors();
    $this->get('/panel/surat?jenis=keluar')->assertOk()->assertSee('ABC');
});

it('memeriksa PIN dan membuat draf PDF untuk kejadian berat', function () {
    $this->get('/lapor')->assertOk();
    $pos = DB::table('pos_jaga')->value('id');
    $this->post('/lapor/pin', ['pos_jaga_id' => $pos, 'pin' => '0000'])->assertSessionHasErrors('pin');
    $this->post('/lapor/pin', ['pos_jaga_id' => $pos, 'pin' => '1234'])->assertRedirect('/lapor');
    $this->get('/lapor')->assertOk()->assertSee('Kronologi');
    $this->post('/lapor', [
        'petugas_id' => DB::table('pegawai')->where('is_security', true)->value('id'),
        'kategori' => 'keamanan', 'tingkat' => 'berat', 'waktu_kejadian' => now('Asia/Makassar')->subHour()->format('Y-m-d\TH:i'),
        'foto' => [UploadedFile::fake()->image('laporan.jpg')], 'lokasi' => 'Gedung A', 'kronologi' => 'Simulasi laporan',
    ])->assertSessionHasNoErrors();
    $item = Laporan::firstOrFail();
    Storage::disk('local')->assertExists($item->berita->file_pdf_path);
    $this->assertDatabaseHas('notifikasi', ['terkait_id' => $item->id, 'terkait_type' => Laporan::class]);
    $this->actingAs(User::role('kepala_keamanan')->firstOrFail())->get('/panel/laporan-kejadian')->assertOk();
    $this->post('/panel/laporan-kejadian/'.$item->id.'/tindak', ['status' => 'baru', 'catatan' => 'Ditinjau'])->assertRedirect();
    expect($item->fresh()->status)->toBe('ditindaklanjuti');
});

it('mengimpor daftar kontak, menghitung progres dan menampilkan hasil kepada pemohon', function () {
    $buku = new Spreadsheet;
    $buku->getActiveSheet()->fromArray([['nama', 'nim_atau_kode', 'no_wa'], ['Uji', '123', '081234567890']]);
    $path = tempnam(sys_get_temp_dir(), 'kontak');
    try {
        (new Xlsx($buku))->save($path);
        $this->actingAs($this->pegawai)->get('/tiket?baru=1')->assertOk();
        $this->post('/tiket', ['jenis' => 'hubungi_alumni', 'rincian' => 'Survei', 'tenggat' => 'besok', 'lampiran' => new UploadedFile($path, 'kontak.xlsx', null, null, true)])->assertSessionHasNoErrors();
    } finally {
        if (is_file($path)) {
            unlink($path);
        }
    }
    $item = Tiket::firstOrFail();
    $kontak = $item->kontak()->firstOrFail();
    $this->actingAs($this->staf)->post('/panel/tiket/'.$item->id.'/ambil')->assertRedirect();
    $this->get('/panel/tiket')->assertOk()->assertSee('Survei');
    $this->post('/panel/tiket/'.$item->id.'/progres', ['kontak' => [$kontak->id => ['status' => 'terhubung']], 'selesai' => '1'])->assertSessionHasNoErrors();
    expect($item->fresh()->progres_selesai)->toBe(1);
    $this->actingAs($this->pegawai)->get('/tiket')->assertOk()->assertSee('Lihat hasil panggilan');
});

it('menolak permohonan sebelum ijazah terbit dan menolak peran yang tidak sesuai', function () {
    $this->actingAs($this->pegawai)->get('/panel/legalisir')->assertForbidden();
    $this->get('/panel/surat')->assertForbidden();
    $this->get('/panel/laporan-kejadian')->assertForbidden();
    $this->get('/panel/tiket')->assertForbidden();
    DB::table('mahasiswa_alumni')->where('nim', '2020001')->update(['tahap_ijazah' => 'proses']);
    $this->actingAs($this->staf)->post('/panel/legalisir', [
        'nim' => '2020001', 'terbit' => 'on', 'jenis_dokumen' => 'ijazah', 'jumlah_lembar' => 2,
    ])->assertSessionHasErrors('nim');
    expect(Legalisir::count())->toBe(0);
});

it('mencegah pengambilan tiket ganda dan perubahan oleh petugas lain', function () {
    $this->actingAs($this->pegawai)->post('/tiket', [
        'jenis' => 'scan', 'rincian' => 'Pindai surat masuk', 'progres_total' => 12, 'tenggat' => 'hari_ini',
    ])->assertSessionHasNoErrors();
    $item = Tiket::firstOrFail();
    $url = '/panel/tiket/'.$item->id;
    $this->actingAs($this->staf)->post($url.'/ambil')->assertRedirect();
    $this->actingAs(User::role('super_admin')->firstOrFail())->post($url.'/ambil')->assertStatus(409);
    $this->post($url.'/progres', ['progres_selesai' => 1])->assertForbidden();
    $this->actingAs($this->staf)->post($url.'/progres', ['progres_selesai' => 13])->assertSessionHasErrors('progres_selesai');
    $this->post($url.'/progres', ['selesai' => '1'])->assertSessionHasErrors('hasil');
    $this->post($url.'/progres', ['progres_selesai' => 8])->assertRedirect();
    expect($item->fresh()->progres_selesai)->toBe(8);
    $this->post($url.'/progres', ['selesai' => '1', 'catatan_hasil' => 'Semua berkas telah dipindai.'])->assertRedirect();
    expect($item->fresh()->status)->toBe('selesai');
});

it('tidak menyimpan laporan sebelum PIN diverifikasi atau setelah PIN diubah', function () {
    $pos = DB::table('pos_jaga')->value('id');
    $payload = fn () => [
        'petugas_id' => DB::table('pegawai')->where('is_security', true)->value('id'),
        'kategori' => 'fasilitas', 'tingkat' => 'ringan', 'waktu_kejadian' => now('Asia/Makassar')->subHour()->format('Y-m-d\TH:i'),
        'foto' => [UploadedFile::fake()->image('laporan.jpg')], 'lokasi' => 'Gardu', 'kronologi' => 'Simulasi fasilitas',
    ];
    $this->post('/lapor', $payload())->assertForbidden();
    $this->post('/lapor/pin', ['pos_jaga_id' => $pos, 'pin' => '1234'])->assertRedirect('/lapor');
    DB::table('pos_jaga')->where('id', $pos)->update(['pin_hash' => bcrypt('8123')]);
    $this->post('/lapor', $payload())->assertForbidden();
    expect(Laporan::count())->toBe(0);
});

it('membatasi pengingat paket ke paket terlambat dan mencatat klik WhatsApp tanpa mengirim pesan', function () {
    DB::table('pegawai')->where('id', $this->pegawai->pegawai_id)->update(['no_wa' => '081234567890']);
    $this->actingAs($this->staf)->post('/panel/paket', [
        'foto' => UploadedFile::fake()->image('label.jpg'), 'kurir' => 'Kurir', 'resi' => 'X11', 'pemilik_pegawai_id' => $this->pegawai->pegawai_id,
    ])->assertSessionHasNoErrors();
    $this->get('/panel/paket')->assertDontSee('Ingatkan lagi');
    $item = Paket::firstOrFail();
    $item->update(['tiba_pada' => now()->subDays(4)]);
    $this->get('/panel/paket')->assertSee('Ingatkan lagi');
    $link = whatsapp('pengingat', $item->id, '081234567890', ['nama' => 'Pemilik', 'kurir' => 'Kurir', 'resi' => 'X11', 'kode' => $item->kode]);
    $response = $this->get($link);
    expect($response->headers->get('Location'))->toStartWith('https://web.whatsapp.com/send?phone=6281234567890');
    expect($item->fresh()->wa_pengingat_terakhir)->not->toBeNull();
    $this->actingAs($this->pegawai)->get($link)->assertForbidden();
});
