<?php

use App\Domain\Keamanan\Laporan;
use App\Domain\Kunjungan\Layanan;
use App\Domain\Legalisir\Legalisir;
use App\Domain\Paket\Paket;
use App\Domain\Surat\SuratMasuk;
use App\Domain\Tiket\Tiket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as PembacaXlsx;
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

it('menerima legalisir manual saat PANADA tidak tersedia hanya setelah verifikasi ijazah', function () {
    config(['tinutuan.panada' => null]);
    $data = ['nim' => '2020998', 'manual' => 1, 'nama' => 'Alumni Uji', 'prodi_kode' => 'D3GZ', 'no_wa' => '081234567890',
        'jenis_dokumen' => 'transkrip', 'jumlah_lembar' => 2, 'nomor_ijazah' => 'UJI-061'];
    $this->actingAs($this->staf)->get('/panel/legalisir?nim=2020998')->assertOk()->assertSee('Verifikasi manual');
    $this->post('/panel/legalisir', $data)->assertSessionHasErrors('terbit');
    $data['terbit'] = 'on';
    $this->post('/panel/legalisir', ['nomor_ijazah' => ''] + $data)->assertSessionHasErrors('nomor_ijazah');
    $this->post('/panel/legalisir', ['nim' => '2024001'] + $data)->assertSessionHasErrors('nim');
    $this->post('/panel/legalisir', ['kunjungan' => 'KJ-KELIRU'] + $data)->assertSessionHasErrors('kunjungan');
    $this->assertDatabaseMissing('mahasiswa_alumni', ['nim' => '2020998']);
    $this->assertDatabaseCount('legalisir', 0);
    $this->post('/panel/legalisir', $data)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('mahasiswa_alumni', ['nim' => '2020998', 'status' => 'lulus', 'tahap_ijazah' => 'terbit',
        'sumber_nomor_ijazah' => 'manual', 'no_wa' => '081234567890']);
    $this->get('/panel/legalisir?status=diterima&q=2020998')->assertOk()->assertSee('UJI-061');
    $this->get('/panel/legalisir?status=diambil')->assertOk()->assertDontSee('UJI-061');
    $this->post('/panel/legalisir', ['manual' => 0, 'nomor_awal' => 'UJI-LAMA'] + $data)->assertSessionHasErrors('nim');
    $this->assertDatabaseCount('legalisir', 1);
});

it('mengaitkan legalisir hanya dengan kunjungan milik alumni yang sesuai', function () {
    $pengunjung = DB::table('pengunjung')->insertGetId(['kategori' => 'alumni', 'nim' => '2020001', 'nama' => 'Alumni Uji']);
    DB::table('kunjungan')->insert(['kode' => 'KJ-ALUMNI', 'pengunjung_id' => $pengunjung, 'keperluan' => 'Legalisir', 'waktu_masuk' => now()]);
    $data = ['nim' => '2020001', 'terbit' => 1, 'jenis_dokumen' => 'ijazah', 'jumlah_lembar' => 1, 'kunjungan' => 'KJ-ALUMNI'];
    $this->actingAs($this->staf)->get('/panel/legalisir?nim=2020001')->assertOk()->assertSee('KJ-ALUMNI');
    $this->post('/panel/legalisir', $data)->assertSessionHasNoErrors();
    $this->get('/panel/legalisir?q=KJ-ALUMNI')->assertOk()->assertSee('Kunjungan KJ-ALUMNI');
    DB::table('pengunjung')->where('id', $pengunjung)->update(['nim' => '2020998']);
    $this->post('/panel/legalisir', $data)->assertSessionHasErrors('kunjungan');
    $this->assertDatabaseCount('legalisir', 1);
});

it('merekam foto, membatasi tampilan paket dan menyimpan bukti penyerahan', function () {
    DB::table('pegawai')->where('id', $this->pegawai->pegawai_id)->update(['no_wa' => '081234567890']);
    $this->actingAs($this->staf)->post('/panel/paket', ['lokasi' => 'Kampus Malalayang', 'diterima_sebagai' => 'resepsionis', 'diterima_oleh' => 'Resepsionis Uji'] + [
        'foto' => UploadedFile::fake()->image('paket.jpg'), 'nama' => DB::table('pegawai')->where('id', $this->pegawai->pegawai_id)->value('nama'),
    ])->assertSessionHasNoErrors();
    $item = Paket::firstOrFail();
    Storage::disk('local')->assertExists($item->foto_path);
    $this->get('/panel/paket?status=hari_ini')->assertOk()->assertSee('PK-')->assertSee('0812-••••-7890')->assertDontSee('081234567890');
    $this->get('/panel/paket?status=minggu_ini')->assertOk()->assertDontSee('PK-');
    $this->actingAs($this->pegawai)->get('/paket')->assertOk()->assertSee('PK-');
    $this->get('/panel/paket')->assertForbidden();
    $this->actingAs($this->staf)->post('/panel/paket/'.$item->id, [
        'foto_serah' => UploadedFile::fake()->image('serah.jpg'), 'diambil_oleh' => 'Penerima',
    ])->assertSessionHasNoErrors();
    expect($item->fresh()->status)->toBe('diambil');
    $this->actingAs($this->pegawai)->get('/paket?status=minggu_ini')->assertOk()->assertSee('PK-')->assertSee('Bukti serah terima');
    $this->actingAs(User::role('super_admin')->firstOrFail())->get('/paket?status=minggu_ini')->assertOk()->assertDontSee('PK-');
});

it('mengagendakan surat dan mencatat disposisi', function () {
    $isi = ['perihal' => 'Kunjungan', 'tanggal_surat' => '2026-12-10'];
    $this->actingAs($this->staf)->post('/panel/surat/masuk', $isi + ['nomor_surat' => 'XYZ', 'asal' => 'Kampus', 'kepada' => 'Direktur', 'tanggal_terima' => '2026-12-11'])->assertSessionHasNoErrors();
    $r = SuratMasuk::firstOrFail();
    $this->post('/panel/surat/'.$r->id.'/disposisi', ['ke_unit_id' => DB::table('unit_kerja')->value('id'), 'catatan' => 'Tindak lanjuti'])->assertSessionHasNoErrors();
    $this->get('/panel/surat?q=XYZ')->assertOk()->assertSee('Tindak lanjuti');
    $this->post('/panel/surat/keluar', $isi + ['penandatangan' => 'Direktur', 'tujuan' => 'Kampus', 'kode_klasifikasi' => 'ABC'])->assertSessionHasNoErrors();
    $this->get('/panel/surat?jenis=keluar')->assertOk()->assertSee('ABC');
});

it('menindaklanjuti disposisi per unit tanpa duplikasi atau perubahan lintas surat', function () {
    $data = ['perihal' => 'Agenda uji', 'tanggal_surat' => '2026-12-10', 'tanggal_terima' => '2026-12-11', 'asal' => 'Kampus', 'kepada' => 'Direktur'];
    $this->actingAs($this->staf);
    foreach (['UJI-A', 'UJI-B'] as $nomor) {
        $this->post('/panel/surat/masuk', $data + ['nomor_surat' => $nomor])->assertSessionHasNoErrors();
    }
    [$surat, $lain] = SuratMasuk::orderBy('id')->get();
    [$unit, $kedua] = DB::table('unit_kerja')->orderBy('id')->pluck('id');
    $baru = route('surat.disposisi', $surat);
    $input = ['ke_unit_id' => $unit, 'catatan' => 'Periksa surat'];
    $this->post($baru, $input)->assertSessionHasNoErrors();
    $this->post($baru, $input)->assertSessionHasErrors('ke_unit_id');
    $this->post($baru, ['ke_unit_id' => $kedua] + $input)->assertSessionHasNoErrors();
    $disposisi = $surat->disposisi()->where('ke_unit_id', $unit)->firstOrFail();
    $url = route('surat.tahap', [$surat, $disposisi->id]);
    $this->get('/panel/surat?disposisi=belum')->assertOk()->assertDontSee('UJI-A')->assertSee('UJI-B');
    $this->post(route('surat.tahap', [$lain, $disposisi->id]), ['status' => 'baru'])->assertNotFound();
    $this->post($url, ['status' => 'diproses'])->assertSessionHasErrors('status');
    $this->post($url, ['status' => 'baru'])->assertSessionHasNoErrors();
    $this->post($url, ['status' => 'baru'])->assertSessionHasErrors('status');
    $this->get('/panel/surat?disposisi=diproses&unit='.$unit)->assertOk()->assertSee('UJI-A')->assertSee('Selesaikan disposisi');
    $this->get('/panel/surat?disposisi=diproses&unit='.$kedua)->assertOk()->assertDontSee('UJI-A');
    $this->actingAs($this->pegawai)->post($url, ['status' => 'diproses'])->assertForbidden();
    $this->actingAs($this->staf)->post($url, ['status' => 'diproses'])->assertSessionHasNoErrors();
    expect($disposisi->fresh()->status)->toBe('selesai')
        ->and($surat->disposisi()->where('ke_unit_id', $kedua)->value('status'))->toBe('baru');
    $this->post($url, ['status' => 'selesai'])->assertSessionHasErrors('status');
});

it('memeriksa PIN dan membuat draf PDF untuk kejadian berat', function () {
    $this->get('/lapor')->assertOk();
    $pos = DB::table('pos_jaga')->value('id');
    $this->post('/lapor/pin', ['pos_jaga_id' => $pos, 'pin' => '0000'])->assertSessionHasErrors('pin');
    $this->post('/lapor/pin', ['pos_jaga_id' => $pos, 'pin' => '1234'])->assertRedirect('/lapor');
    $this->get('/lapor')->assertOk()->assertSee('Kronologi');
    $this->post('/lapor', [
        'nama_petugas' => 'Penjaga uji',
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
    $this->actingAs($this->staf)->get('/tiket/contoh-kontak')->assertForbidden();
    $this->actingAs($this->pegawai)->get('/tiket?baru=1')->assertOk()->assertSee('Unduh templat kontak XLSX');
    $contoh = $this->get('/tiket/contoh-kontak')->assertDownload('daftar-kontak.xlsx');
    $path = tempnam(sys_get_temp_dir(), 'kontak');
    try {
        file_put_contents($path, $contoh->streamedContent());
        $buku = (new PembacaXlsx)->load($path);
        $buku->getActiveSheet()->fromArray(['Uji', '00123', '081234567890'], null, 'A2');
        (new Xlsx($buku))->save($path);
        $this->post('/tiket', ['jenis' => 'hubungi_alumni', 'rincian' => 'Survei', 'tenggat' => 'besok', 'lampiran' => new UploadedFile($path, 'kontak.xlsx', null, null, true)])->assertSessionHasNoErrors();
        $buku->getActiveSheet()->fromArray(['Tanpa nomor', '00456'], null, 'A3');
        (new Xlsx($buku))->save($path);
        $this->post('/tiket', ['jenis' => 'hubungi_alumni', 'rincian' => 'Survei', 'tenggat' => 'besok', 'lampiran' => new UploadedFile($path, 'kontak.xlsx', null, null, true)])
            ->assertSessionHasErrors(['lampiran' => 'Periksa baris 3. Nama dan no_wa wajib terisi. Maksimal 255 karakter per kolom.']);
    } finally {
        if (is_file($path)) {
            unlink($path);
        }
    }
    $item = Tiket::firstOrFail();
    $kontak = $item->kontak()->firstOrFail();
    expect($kontak->nim_atau_kode)->toBe('00123');
    $this->actingAs($this->staf)->post('/panel/tiket/'.$item->id.'/ambil')->assertRedirect();
    $this->get('/panel/tiket')->assertOk()->assertSee('Survei');
    $this->get('/panel/tiket/'.$item->id.'/kontak?filter=belum&q=123')->assertOk()->assertSee('081234567890');
    $this->get('/panel/tiket/'.$item->id.'/kontak?unduh=1')->assertForbidden();
    $this->post('/panel/tiket/'.$item->id.'/progres', ['kontak' => [$kontak->id => ['status' => 'terhubung']], 'selesai' => '1'])->assertSessionHasNoErrors();
    expect($item->fresh()->progres_selesai)->toBe(1);
    $this->actingAs($this->pegawai)->get('/tiket')->assertOk()->assertSee('Lihat hasil panggilan');
    $this->get('/tiket/'.$item->id.'/kontak')->assertOk()->assertSee('Terhubung');
    $unduhan = $this->get('/tiket/'.$item->id.'/kontak?unduh=1')->assertDownload('hasil-'.$item->kode.'.xlsx');
    expect($unduhan->streamedContent())->toStartWith('PK');
    $this->actingAs(User::role('super_admin')->firstOrFail())->get('/tiket/'.$item->id.'/kontak?unduh=1')->assertNotFound();
});

it('menghitung tenggat tiket menurut WITA dan mengelompokkan permintaan untuk menghubungi kontak', function () {
    $this->travelTo(now()->setTimezone('UTC')->setDate(2026, 12, 18)->setTime(16, 5));
    $this->actingAs($this->pegawai);
    foreach (['hubungi_camaba' => 'hari_ini', 'hubungi_mahasiswa' => 'besok', 'hubungi_alumni' => 'minggu_ini', 'scan' => 'hari_ini'] as $jenis => $tenggat) {
        $this->post('/tiket', ['jenis' => $jenis, 'tenggat' => $tenggat, 'rincian' => 'Uji '.$jenis])->assertSessionHasNoErrors();
    }
    $daftar = Tiket::get()->keyBy('jenis');
    expect($daftar['hubungi_camaba']->tenggat->toDateString())->toBe('2026-12-19')
        ->and($daftar['hubungi_mahasiswa']->tenggat->toDateString())->toBe('2026-12-20')
        ->and($daftar['hubungi_alumni']->tenggat->toDateString())->toBe('2026-12-20');
    $this->actingAs($this->staf)->get('/panel/tiket?jenis=kontak')->assertOk()
        ->assertSee('Uji hubungi_camaba')->assertSee('Uji hubungi_mahasiswa')->assertSee('Uji hubungi_alumni')->assertDontSee('Uji scan');
    $this->get('/panel/tiket?prioritas=hari_ini')->assertOk()->assertSee('Uji hubungi_camaba')->assertDontSee('Uji hubungi_mahasiswa');
});

it('membagi kontak per halaman dan menolak formulir lama tanpa menimpa catatan', function () {
    $this->actingAs($this->pegawai)->post('/tiket', [
        'jenis' => 'hubungi_alumni', 'rincian' => 'Konfirmasi undangan', 'tenggat' => 'hari_ini', 'mendesak' => 1, 'progres_total' => 26,
    ])->assertSessionHasNoErrors();
    $item = Tiket::firstOrFail();
    $item->kontak()->createMany(array_map(fn (int $i): array => ['nama' => "Alumni $i", 'no_wa' => '081234567890'], range(1, 26)));
    $url = '/panel/tiket/'.$item->id;
    $this->actingAs($this->staf)->post($url.'/ambil')->assertRedirect();
    $this->get('/panel/tiket?prioritas=mendesak&q=undangan')->assertSee($item->kode)->assertDontSee('Alumni 26');
    $this->get('/panel/tiket?prioritas=terlambat')->assertDontSee($item->kode);
    $this->get($url.'/kontak')->assertOk()->assertSee('Alumni 25')->assertDontSee('Alumni 26');
    $this->get($url.'/kontak?page=2')->assertOk()->assertSee('Alumni 26')->assertDontSee('Alumni 25');
    $halaman = $item->kontak()->orderBy('id')->skip(25)->take(25)->get();
    $orang = $halaman->first();
    $form = ['versi' => $item->fresh()->versi($halaman), 'kontak' => [$orang->id => ['status' => 'terhubung', 'catatan' => 'Sudah hadir']]];
    $this->post($url.'/progres', $form + ['selesai' => 1])->assertSessionHasErrors('kontak');
    $this->post($url.'/progres', $form)->assertSessionHasNoErrors();
    $form['kontak'][$orang->id]['catatan'] = 'Catatan dari halaman lama';
    $this->post($url.'/progres', $form)->assertSessionHasErrors('versi');
    expect($orang->fresh()->catatan)->toBe('Sudah hadir')
        ->and($item->fresh()->progres_selesai)->toBe(1);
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
        'nama_petugas' => 'Penjaga uji',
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
    $this->actingAs($this->staf)->post('/panel/paket', ['lokasi' => 'Kampus Malalayang', 'diterima_sebagai' => 'resepsionis', 'diterima_oleh' => 'Resepsionis Uji'] + [
        'foto' => UploadedFile::fake()->image('label.jpg'), 'nama' => DB::table('pegawai')->where('id', $this->pegawai->pegawai_id)->value('nama'),
    ])->assertSessionHasNoErrors();
    $this->get('/panel/paket')->assertDontSee('Ingatkan lagi');
    $item = Paket::firstOrFail();
    $this->get(route('paket.ingatkan', $item))->assertConflict();
    $item->update(['tiba_pada' => now()->subDays(4)]);
    $this->get('/panel/paket')->assertSee('Ingatkan lagi');
    $this->get('/panel/paket?status=lewat&q=PK-')->assertOk()->assertSee('Ingatkan lagi');
    $this->get('/panel/paket?status=lewat&q=tidakada')->assertDontSee('Ingatkan lagi');
    $link = $this->get(route('paket.ingatkan', $item))->assertRedirect()->headers->get('Location');
    DB::table('pegawai')->where('id', $this->pegawai->pegawai_id)->update(['no_wa' => '081234567899']);
    $this->get($link)->assertConflict();
    expect($item->fresh()->wa_pengingat_terakhir)->toBeNull();
    DB::table('pegawai')->where('id', $this->pegawai->pegawai_id)->update(['no_wa' => '081234567890']);
    $response = $this->get($link);
    expect($response->headers->get('Location'))->toStartWith('https://web.whatsapp.com/send?phone=6281234567890');
    expect($item->fresh()->wa_pengingat_terakhir)->not->toBeNull();
    $this->actingAs($this->pegawai)->get($link)->assertForbidden();
    $this->actingAs($this->staf)->post(route('paket.serah', $item), [
        'foto_serah' => UploadedFile::fake()->image('serah.jpg'), 'diambil_oleh' => 'Penerima',
    ])->assertSessionHasNoErrors();
    $this->get($link)->assertConflict();
    $this->get(route('paket.ingatkan', $item))->assertConflict();
    expect(DB::table('notifikasi')->where('terkait_type', 'pengingat')->count())->toBe(1);
});

it('mengalihkan atau melepas tiket tanpa menghilangkan progres', function (): void {
    $rekan = User::factory()->create(['aktif' => true])->assignRole('admin_layanan');
    $this->actingAs($this->pegawai)->post('/tiket', ['jenis' => 'scan', 'rincian' => 'Pindai arsip', 'progres_total' => 12, 'tenggat' => 'hari_ini'])->assertSessionHasNoErrors();
    $item = Tiket::firstOrFail();
    $url = '/panel/tiket/'.$item->id;
    $this->actingAs($this->staf)->post($url.'/alih')->assertForbidden();
    $this->post($url.'/ambil')->assertSessionHasNoErrors();
    $this->post($url.'/progres', ['progres_selesai' => 5])->assertSessionHasNoErrors();
    $this->actingAs($rekan)->post($url.'/alih', ['petugas_id' => $rekan->id])->assertForbidden();

    $this->actingAs($this->staf)->get('/panel/tiket')->assertSee('Lepas atau alihkan tiket')->assertSee($rekan->name);
    $this->post($url.'/alih', ['petugas_id' => $this->pegawai->id])->assertSessionHasErrors('petugas_id');
    $this->post($url.'/alih', ['petugas_id' => $rekan->id])->assertSessionHasNoErrors();
    expect($item->fresh())->petugas_id->toBe($rekan->id)->status->toBe('proses')->progres_selesai->toBe(5);

    $this->actingAs(User::role('super_admin')->firstOrFail())->post($url.'/alih')->assertSessionHasNoErrors();
    expect($item->fresh())->petugas_id->toBeNull()->status->toBe('belum')->progres_selesai->toBe(5);
    $this->actingAs($this->pegawai)->post('/tiket/'.$item->id.'/batal')->assertSessionHasErrors('tiket');
});

it('membatalkan tiket milik sendiri sebelum dikerjakan', function (): void {
    $this->actingAs($this->pegawai)->post('/tiket', ['jenis' => 'lainnya', 'rincian' => 'Salah kirim', 'tenggat' => 'besok'])->assertSessionHasNoErrors();
    $item = Tiket::firstOrFail();
    $this->get('/tiket')->assertSee('Batalkan permintaan');
    $this->actingAs(User::role('super_admin')->firstOrFail())->post('/tiket/'.$item->id.'/batal')->assertNotFound();

    $this->actingAs($this->pegawai)->post('/tiket/'.$item->id.'/batal')->assertSessionHasNoErrors();

    $this->assertSoftDeleted($item);
    $this->actingAs($this->staf)->get('/panel/tiket')->assertOk()->assertDontSee('Salah kirim');
});

it('membatasi tiket selesai di papan kerja tanpa mengubah jumlahnya', function (): void {
    foreach (range(1, 32) as $i) {
        Tiket::create(['kode' => 'TK-S'.$i, 'jenis' => 'lainnya', 'pemohon_id' => $this->pegawai->id, 'rincian' => 'Arsip', 'tenggat' => now(), 'status' => 'selesai']);
    }

    $this->actingAs($this->staf)->get('/panel/tiket')->assertOk()->assertViewHas('jumlahSelesai', 32)
        ->assertViewHas('daftar', fn ($daftar): bool => $daftar['selesai']->count() === 30)->assertSee('Menampilkan 30 tiket terbaru');
});

it('memperbaiki, membatalkan dan mengecek legalisir tanpa membuka data pribadi', function (): void {
    $this->actingAs($this->staf)->post('/panel/legalisir', ['nim' => '2020001', 'terbit' => 1, 'jenis_dokumen' => 'ijazah', 'jumlah_lembar' => 1, 'nomor_ijazah' => 'IJZ-77'])->assertSessionHasNoErrors();
    $r = Legalisir::firstOrFail();
    $this->post('/panel/legalisir/'.$r->id.'/koreksi', ['jenis_dokumen' => 'transkrip', 'jumlah_lembar' => 4])->assertSessionHasNoErrors();
    expect($r->fresh())->jenis_dokumen->toBe('transkrip')->jumlah_lembar->toBe(4);

    $this->post('/legalisir/cek', ['nomor' => '999/LGL/PKK/I/2020'])->assertSessionHasErrors('nomor');
    $this->post('/legalisir/cek', ['nomor' => strtolower($r->nomor)])->assertRedirect(route('legalisir.cek'));
    $this->get('/legalisir/cek')->assertOk()->assertSee($r->nomor)->assertSee('4 lembar')->assertDontSee('IJZ-77')->assertDontSee('Mamahit');

    $this->post('/panel/legalisir/'.$r->id, ['status' => 'diterima'])->assertSessionHasNoErrors();
    $this->post('/panel/legalisir/'.$r->id.'/batal')->assertStatus(409);
    $this->post('/panel/legalisir', ['nim' => '2020001', 'terbit' => 1, 'jenis_dokumen' => 'ijazah', 'jumlah_lembar' => 1])->assertSessionHasNoErrors();
    $lain = Legalisir::latest('id')->firstOrFail();
    $this->post('/panel/legalisir/'.$lain->id.'/batal')->assertSessionHasNoErrors();
    $this->assertSoftDeleted($lain);
});

it('mengecek legalisir cukup dengan nomor antrian', function (): void {
    $tamu = ['nama' => 'Alumni Antri', 'kategori' => 'alumni', 'keperluan' => 'Legalisir', 'jenis_layanan_id' => 1];
    $data = ['nim' => '2020001', 'terbit' => 1, 'jenis_dokumen' => 'ijazah', 'nomor_ijazah' => 'IJZ-77'];
    $kode = fn (int $kunjungan): string => DB::table('antrian')->where('kunjungan_id', $kunjungan)->value('kode_tampil');
    $this->travelTo('2027-01-04 02:00:00');
    $lama = $kode(Layanan::kunjungi($tamu)->id);
    $this->actingAs($this->staf)->post('/panel/legalisir', ['jumlah_lembar' => 2, 'kunjungan' => $lama] + $data)->assertSessionHasNoErrors();
    $this->get('/panel/legalisir?q='.$lama)->assertOk()->assertSee('Antrian '.$lama);

    $this->travelTo('2027-01-05 02:00:00');
    $this->post('/panel/legalisir', ['jumlah_lembar' => 5, 'kunjungan' => $lama] + $data)->assertSessionHasErrors('kunjungan');
    $baru = $kode(Layanan::kunjungi(['nim' => '2020001'] + $tamu)->id);
    expect($baru)->toBe($lama);
    $this->get('/panel/legalisir?nim=2020001')->assertOk()->assertSee('value="'.$baru.'"', false);
    $this->post('/panel/legalisir', ['jumlah_lembar' => 5, 'kunjungan' => $baru] + $data)->assertSessionHasNoErrors();
    $lain = $kode(Layanan::kunjungi(['nim' => '2024001'] + $tamu)->id);
    $this->post('/panel/legalisir', ['jumlah_lembar' => 1, 'kunjungan' => $lain] + $data)->assertSessionHasErrors('kunjungan');

    auth()->logout();
    $this->post('/legalisir/cek', ['nomor' => $lain])->assertSessionHasErrors('nomor');
    $this->post('/legalisir/cek', ['nomor' => strtolower(str_replace('-00', ' ', $baru))])->assertRedirect(route('legalisir.cek'));
    $this->get('/legalisir/cek')->assertOk()->assertSeeInOrder(['Selasa, 5 Januari 2027', '5 lembar', 'Senin, 4 Januari 2027', '2 lembar'])
        ->assertDontSee('/LGL/')->assertDontSee('2020001')->assertDontSee('IJZ-77')->assertDontSee('Mamahit');

    Legalisir::query()->update(['status' => 'diambil', 'diambil_pada' => now()]);
    $this->travel(31)->days();
    $this->post('/legalisir/cek', ['nomor' => $baru])->assertSessionHasErrors('nomor');
});

it('memperbaiki pemilik paket dan mengulang penanda pemberitahuan', function (): void {
    $lama = DB::table('pegawai')->where('aktif', true)->orderBy('id')->first();
    $paket = Paket::create(['kode' => 'PK-UJI', 'nama_penerima' => $lama->nama, 'no_hp' => '081200000001', 'pemilik_pegawai_id' => $lama->id, 'foto_path' => 'paket/x.jpg', 'tiba_pada' => now(), 'wa_dikirim_pada' => now(), 'status' => 'belum_diambil']);
    $url = route('paket.koreksi', $paket->id);
    $this->actingAs($this->staf)->post($url, ['nama' => 'Orang Luar', 'no_hp' => '123'])->assertSessionHasErrors('no_hp');
    $this->post($url, ['nama' => 'Orang Luar', 'no_hp' => '0813-0000-0002'])->assertSessionHasNoErrors();
    expect($paket->fresh())->pemilik_pegawai_id->toBeNull()->nama_penerima->toBe('Orang Luar')->no_hp->toBe('081300000002')->wa_dikirim_pada->toBeNull();
    $paket->fresh()->update(['status' => 'diambil']);
    $this->post($url, ['nama' => 'Orang Lain', 'no_hp' => '081300000003'])->assertStatus(409);
});

it('melampirkan surat susulan tanpa mengubah nomor agenda', function (): void {
    $isi = ['perihal' => 'Undangan', 'tanggal_surat' => '2026-12-10', 'nomor_surat' => 'A-1', 'asal' => 'Dinas', 'kepada' => 'Direktur', 'tanggal_terima' => '2026-12-11'];
    $this->actingAs($this->staf)->post('/panel/surat/masuk', $isi)->assertSessionHasNoErrors();
    $surat = SuratMasuk::firstOrFail();
    $pdf = UploadedFile::fake()->createWithContent('surat.pdf', "%PDF-1.4\n%%EOF");
    $this->post(route('surat.masuk.ubah', $surat->id), ['asal' => 'Dinas Kesehatan', 'nomor_agenda' => 'PALSU', 'file' => $pdf] + $isi)->assertSessionHasNoErrors();
    $ubah = $surat->fresh();
    expect($ubah)->asal->toBe('Dinas Kesehatan')->nomor_agenda->toBe($surat->nomor_agenda)->file_path->not->toBeNull();
    Storage::disk('local')->assertExists($ubah->file_path);
    $this->actingAs($this->pegawai)->post(route('surat.masuk.ubah', $surat->id), $isi)->assertForbidden();
});

it('mencatat perkembangan, menyaring dan membuat berita acara untuk kejadian ringan', function (): void {
    $item = Laporan::create(['pos_jaga_id' => DB::table('pos_jaga')->value('id'), 'nama_petugas' => 'Penjaga', 'kategori' => 'fasilitas', 'tingkat' => 'ringan',
        'lokasi' => 'Gedung Uji', 'waktu_kejadian' => '2026-12-20 16:30:00', 'kronologi' => 'Lampu padam', 'ip_hash' => 'x', 'status' => 'baru']);
    $this->actingAs(User::role('kepala_keamanan')->firstOrFail());
    $url = '/panel/laporan-kejadian/'.$item->id;
    $this->post($url.'/tindak', ['status' => 'baru', 'catatan' => 'Diperiksa'])->assertSessionHasNoErrors();
    $this->post($url.'/tindak', ['status' => 'ditindaklanjuti', 'catatan' => 'Menunggu suku cadang', 'catat' => 1])->assertSessionHasNoErrors();
    expect($item->fresh()->status)->toBe('ditindaklanjuti')->and($item->tindakan()->count())->toBe(2);
    $this->get('/panel/laporan-kejadian?mulai=2026-12-21&sampai=2026-12-21&q=lampu')->assertOk()->assertSee('Gedung Uji')->assertSee('Perkembangan');
    $this->get('/panel/laporan-kejadian?sampai=2026-12-20')->assertOk()->assertDontSee('Gedung Uji');
    $this->post($url.'/berita')->assertSessionHasNoErrors();
    Storage::disk('local')->assertExists($item->berita()->firstOrFail()->file_pdf_path);
    $this->post($url.'/berita')->assertStatus(409);
});

it('mencatat paket cukup dengan nama, nomor HP dan foto lalu mengisi jam datang sendiri', function (): void {
    $this->travelTo(now('Asia/Makassar')->setDate(2026, 12, 28)->setTime(9, 15));
    $foto = fn (): UploadedFile => UploadedFile::fake()->image('paket.jpg');
    $this->actingAs($this->staf)->post('/panel/paket', ['lokasi' => 'Kampus Malalayang', 'diterima_sebagai' => 'resepsionis', 'diterima_oleh' => 'Resepsionis Uji'] + ['nama' => 'Mahasiswa Uji', 'no_hp' => '+62 812-3456-7890'])->assertSessionHasErrors('foto');
    $this->post('/panel/paket', ['lokasi' => 'Kampus Malalayang', 'diterima_sebagai' => 'resepsionis', 'diterima_oleh' => 'Resepsionis Uji'] + ['nama' => 'Mahasiswa Uji', 'foto' => $foto()])->assertSessionHasErrors('no_hp');
    $this->assertDatabaseCount('paket', 0);

    $this->post('/panel/paket', ['lokasi' => 'Kampus Malalayang', 'diterima_sebagai' => 'resepsionis', 'diterima_oleh' => 'Resepsionis Uji'] + ['nama' => 'Mahasiswa Uji', 'no_hp' => '+62 812-3456-7890', 'foto' => $foto(), 'tiba_pada' => '2020-01-01 00:00'])
        ->assertRedirect('/panel/terima-paket');
    expect(Paket::firstOrFail())->no_hp->toBe('081234567890')->pemilik_pegawai_id->toBeNull()
        ->waktuTiba()->toBe('28 Desember 2026 09.15 WITA');
    $this->get('/panel/terima-paket')->assertOk()->assertSee('Mahasiswa Uji')->assertSee('09.15')->assertSee('Kabari lewat WhatsApp');
    $this->get('/panel/paket?q=081234567890')->assertOk()->assertSee('Mahasiswa Uji');
});

it('menampilkan paket hanya kepada pegawai yang nomor HP-nya cocok', function (): void {
    $pegawai = DB::table('pegawai')->where('id', $this->pegawai->pegawai_id);
    $pegawai->update(['no_wa' => '081234567890']);
    $foto = fn (): UploadedFile => UploadedFile::fake()->image('paket.jpg');
    $this->actingAs($this->staf)->post('/panel/paket', ['lokasi' => 'Kampus Malalayang', 'diterima_sebagai' => 'resepsionis', 'diterima_oleh' => 'Resepsionis Uji'] + ['nama' => 'Panggilan Akrab', 'no_hp' => '081234567890', 'foto' => $foto()])->assertSessionHasNoErrors();
    $this->post('/panel/paket', ['lokasi' => 'Kampus Malalayang', 'diterima_sebagai' => 'resepsionis', 'diterima_oleh' => 'Resepsionis Uji'] + ['nama' => $pegawai->value('nama'), 'no_hp' => '081299999999', 'foto' => $foto()])->assertSessionHasNoErrors();

    expect(Paket::orderBy('id')->pluck('pemilik_pegawai_id')->all())->toBe([$this->pegawai->pegawai_id, null]);
    $this->get('/panel/terima-paket')->assertOk();
    $this->actingAs($this->pegawai)->get('/paket')->assertOk()->assertSee(Paket::first()->kode)->assertDontSee(Paket::latest('id')->first()->kode);
    $this->get('/panel/terima-paket')->assertForbidden();
});

it('menerima paket tanpa login beserta lokasi dan penerimanya tanpa membuka data penerima lain', function (): void {
    $lama = DB::table('pegawai')->where('aktif', true)->value('nama');
    $this->get('/terima-paket')->assertOk()->assertSee('Kampus Parigi 7')->assertSee('Resepsionis')->assertDontSee($lama);
    $data = fn (): array => ['nama' => 'Mahasiswa Uji', 'no_hp' => '081234567890', 'foto' => UploadedFile::fake()->image('paket.jpg'),
        'lokasi' => 'Kampus Perkamil', 'diterima_sebagai' => 'security', 'diterima_oleh' => 'Budi Jaga'];
    $this->post('/terima-paket', ['lokasi' => 'Kampus Lain'] + $data())->assertSessionHasErrors('lokasi');
    $this->post('/terima-paket', ['diterima_sebagai' => ''] + $data())->assertSessionHasErrors('diterima_sebagai');
    $this->post('/terima-paket', ['diterima_oleh' => ''] + $data())->assertSessionHasErrors('diterima_oleh');
    $this->post('/terima-paket', ['nama' => $lama, 'no_hp' => ''] + $data())->assertSessionHasErrors('no_hp');
    $this->assertDatabaseCount('paket', 0);

    $this->post('/terima-paket', $data())->assertSessionHasNoErrors()->assertRedirect('/terima-paket');

    $paket = Paket::sole();
    expect($paket)->lokasi->toBe('Kampus Perkamil')->diterima_sebagai->toBe('security')->dibuat_oleh->toBeNull();
    $this->get('/terima-paket')->assertOk()->assertSee($paket->kode)->assertDontSee('Kabari lewat WhatsApp');
    $this->get('/terima-paket')->assertOk()->assertDontSee($paket->kode)->assertDontSee('Mahasiswa Uji');
    $this->get('/panel/paket')->assertRedirect('/login');
    $this->actingAs($this->staf)->get('/panel/paket')->assertOk()->assertSee('Kampus Perkamil, diterima security Budi Jaga');
});

it('membuat tanda terima surat dan mencatat penyerahan ke arsiparis', function (): void {
    $isi = ['perihal' => 'Undangan', 'tanggal_surat' => '2026-12-10', 'nomor_surat' => 'A-1', 'asal' => 'Dinas Kesehatan', 'tanggal_terima' => '2026-12-11'];
    $this->actingAs($this->staf)->post('/panel/surat/masuk', $isi)->assertSessionHasErrors('kepada');
    $this->post('/panel/surat/masuk', $isi + ['kepada' => 'Direktur', 'pengantar' => 'Kurir Uji'])->assertSessionHasNoErrors();
    $surat = SuratMasuk::sole();
    $tanda = route('surat.tanda-terima', $surat);
    $this->get('/panel/surat')->assertOk()->assertSee('Cetak tanda terima')->assertSee('Dari Dinas Kesehatan kepada Direktur');
    $this->get($tanda)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->view('layanan.tanda-terima', ['surat' => $surat->load('penerima')])
        ->assertSeeInOrder(['Dinas Kesehatan', 'Direktur', 'Yang menyerahkan', 'Kurir Uji', 'Yang menerima', $this->staf->name]);

    $arsip = route('surat.arsip', $surat);
    $this->get('/panel/surat?arsip=belum')->assertSee('A-1');
    $this->post($arsip, ['diserahkan' => 1])->assertSessionHasNoErrors();
    expect($surat->fresh())->diarsipkan_pada->not->toBeNull()->diarsipkan_oleh->toBe($this->staf->id);
    $this->get('/panel/surat?arsip=belum')->assertDontSee('A-1');
    $this->get('/panel/surat?arsip=sudah')->assertSee('A-1')->assertSee('dicatat '.$this->staf->name);
    $this->post($arsip, ['diserahkan' => 0])->assertSessionHasNoErrors();
    expect($surat->fresh())->diarsipkan_pada->toBeNull()->diarsipkan_oleh->toBeNull();
    $this->actingAs($this->pegawai)->post($arsip, ['diserahkan' => 1])->assertForbidden();
    $this->get($tanda)->assertForbidden();
});

it('menyarankan nama petugas penerima paket dan mengisi nama petugas yang sedang masuk', function (): void {
    DB::table('petugas_jaga')->insert(['pos_jaga_id' => 1, 'nama' => 'Jaga Sebelas', 'aktif' => true]);
    $resepsionis = User::role('resepsionis')->firstOrFail();

    $this->actingAs($resepsionis)->get('/panel/terima-paket')->assertOk()->assertSee('Jaga Sebelas')->assertSee('value="'.$resepsionis->name.'"', false)
        ->assertViewHas('sendiri', ['diterima_sebagai' => 'resepsionis', 'diterima_oleh' => $resepsionis->name]);
    auth()->logout();
    $this->get('/terima-paket')->assertOk()->assertSee('Paket milik siapa?')->assertDontSee('Jaga Sebelas');
});
