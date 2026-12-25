<?php

use App\Domain\Kalender\Agenda;
use App\Domain\Kunjungan\Layanan;
use App\Domain\Master\JamOperasional;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed();
    DB::table('kalender_akademik')->delete();
    $this->travelTo(now('Asia/Makassar')->setDate(2027, 1, 4)->setTime(7, 0));
    $this->admin = User::role('super_admin')->firstOrFail();
});

it('menawarkan jadwal booking di luar jam istirahat Senin sampai Kamis dan Jumat', function (): void {
    $slot = fn (string $tanggal): array => array_keys(array_filter($this->getJson('/booking/jadwal/layanan/1?tanggal='.$tanggal)->assertOk()->json('0.jam')));

    expect($slot('2027-01-05'))->toContain('08:00', '11:30', '13:00', '15:30')->not->toContain('12:00', '12:30', '16:00')
        ->and($slot('2027-01-08'))->toContain('11:00', '13:00')->not->toContain('11:30', '12:00', '12:30')
        ->and($slot('2027-01-09'))->toBe([]);

    $data = ['nama' => 'Alumni Uji', 'kategori' => 'alumni', 'nim' => '2020001', 'keperluan' => 'Legalisir', 'no_wa' => '081234567890', 'jenis_layanan_id' => 1];
    $this->post('/booking', $data + ['jadwal_usulan' => '2027-01-08T11:30'])->assertSessionHasErrors('jadwal_usulan');
    $this->post('/booking', $data + ['jadwal_usulan' => '2027-01-05T11:30'])->assertSessionHasNoErrors();
});

it('menerapkan jam baru dan memberi tahu booking yang berada di luarnya', function (): void {
    $this->post('/booking', ['nama' => 'Alumni Uji', 'kategori' => 'alumni', 'nim' => '2020001', 'keperluan' => 'Legalisir', 'no_wa' => '081234567890',
        'jenis_layanan_id' => 1, 'jadwal_usulan' => '2027-01-05T15:30'])->assertSessionHasNoErrors();
    $hari = array_map(fn (array $jam): array => ['aktif' => (int) $jam['aktif']] + $jam, JamOperasional::semua());
    $hari[2] = ['aktif' => 1, 'buka' => '09:00', 'tutup' => '14:00', 'istirahat_mulai' => null, 'istirahat_selesai' => null];
    $hari[6]['aktif'] = 1;

    $this->actingAs($this->admin)->post('/panel/pengaturan/jam', compact('hari'))->assertSessionHasNoErrors()
        ->assertSessionHas('sukses', fn (string $pesan): bool => str_contains($pesan, '1 booking mendatang'));

    $jam = $this->getJson('/booking/jadwal/layanan/1?tanggal=2027-01-05')->json('0.jam');
    expect(array_key_first($jam))->toBe('09:00')->and(array_key_last($jam))->toBe('13:30')->and($jam)->toHaveKey('12:00')
        ->and($this->getJson('/booking/jadwal/layanan/1?tanggal=2027-01-09')->json('0.jam')['08:00'])->toBeTrue();
    $this->get('/panel/pengaturan')->assertOk()->assertSee('Jam operasional loket');
    $this->assertDatabaseHas('activity_log', ['description' => 'Perubahan jam operasional', 'causer_id' => $this->admin->id]);
});

it('menolak jam yang tidak berurutan dan pengguna tanpa izin', function (array $ubah): void {
    $hari = JamOperasional::semua();
    $hari[1] = $ubah + $hari[1];
    $this->actingAs($this->admin)->post('/panel/pengaturan/jam', compact('hari'))->assertSessionHasErrors('hari.1');
    $this->actingAs(User::role('petugas_loket')->firstOrFail())->post('/panel/pengaturan/jam', compact('hari'))->assertForbidden();
    $this->assertDatabaseCount('jam_operasional', 0);
})->with([
    'tutup sebelum buka' => [['tutup' => '07:00']],
    'istirahat tidak lengkap' => [['istirahat_selesai' => null]],
    'istirahat terbalik' => [['istirahat_mulai' => '13:00', 'istirahat_selesai' => '12:00']],
    'istirahat setelah tutup' => [['istirahat_selesai' => '17:00']],
]);

it('menampilkan keadaan loket menurut hari dan jam', function (string $saat, string $status, string $pesan): void {
    DB::table('kalender_akademik')->insert(['judul' => 'Libur uji', 'jenis' => 'libur', 'mulai' => '2027-01-11', 'selesai' => '2027-01-11', 'memblokir_layanan' => true, 'sumber' => 'manual', 'warna' => '#112233']);
    $this->travelTo(now('Asia/Makassar')->parse($saat, 'Asia/Makassar'));

    expect(Layanan::status()['operasional'])->toBe(['buka' => $status === 'buka', 'status' => $status, 'pesan' => $pesan]);
    $this->get('/')->assertOk()->assertSee($pesan)->assertSee('class="keadaan '.$status.'">'.ucfirst($status), false);
})->with([
    'belum buka' => ['2027-01-04 07:30', 'tutup', 'Loket belum buka. Buka pukul 08.00'],
    'pagi' => ['2027-01-04 08:00', 'buka', 'Loket buka sampai pukul 12.00'],
    'istirahat Senin' => ['2027-01-04 12:00', 'istirahat', 'Loket istirahat. Buka lagi pukul 13.00'],
    'istirahat Jumat' => ['2027-01-08 11:30', 'istirahat', 'Loket istirahat. Buka lagi pukul 13.00'],
    'sore hari kerja' => ['2027-01-04 16:00', 'tutup', 'Loket tutup. Buka lagi besok pukul 08.00'],
    'melewati akhir pekan dan libur' => ['2027-01-08 16:30', 'tutup', 'Loket tutup. Buka lagi Selasa, 12 Januari pukul 08.00'],
]);

it('memasang tanggal merah sekali dan menutup booking pada tanggalnya', function (): void {
    $this->post('/booking', ['nama' => 'Alumni Uji', 'kategori' => 'alumni', 'nim' => '2020001', 'keperluan' => 'Legalisir', 'no_wa' => '081234567890',
        'jenis_layanan_id' => 1, 'jadwal_usulan' => '2027-01-05T10:00'])->assertSessionHasNoErrors();
    $this->actingAs(User::role('pegawai')->firstOrFail())->post(route('kalender.libur'))->assertForbidden();

    $this->actingAs($this->admin)->get('/panel/kalender')->assertOk()->assertSee('Pasang 26 tanggal merah');
    $this->post(route('kalender.libur'))->assertSessionHas('pesan', fn (string $pesan): bool => str_contains($pesan, '26 tanggal merah') && str_contains($pesan, '1 booking mendatang'));
    expect(array_filter($this->getJson('/booking/jadwal/layanan/1?tanggal=2027-01-05')->json('0.jam')))->toBe([]);

    Agenda::where('judul', 'Idulfitri 1448 Hijriah')->firstOrFail()->delete();
    $this->post(route('kalender.libur'));
    expect(Agenda::where('jenis', 'libur')->count())->toBe(25);
});

it('menampilkan satu bagian pengaturan sesuai tombol yang dipilih', function (string $bagian, string $terlihat): void {
    $this->actingAs($this->admin)->get('/panel/pengaturan?bagian='.$bagian)->assertOk()->assertSee('<h2>'.$terlihat.'</h2>', false);
    expect(substr_count($this->get('/panel/pengaturan?bagian='.$bagian)->getContent(), '<section class="card stack"'))->toBe(1);
})->with([
    ['jam', 'Jam operasional loket'], ['perangkat', 'Perangkat buku tamu'], ['pos', 'Pos jaga'],
    ['nomor', 'Format penomoran'], ['impor', 'Impor Excel'], ['aktivitas', 'Aktivitas terbaru'],
]);

it('menyimpan PIN pos jaga lalu kembali ke bagian yang sama', function (): void {
    $this->actingAs($this->admin)->from('/panel/pengaturan?bagian=pos')
        ->post('/panel/pengaturan/pos', ['id' => 1, 'nama' => 'Pos Utama', 'aktif' => 1, 'pin' => '4821'])->assertRedirect('/panel/pengaturan?bagian=pos');
    $this->get('/panel/pengaturan?bagian=pos')->assertOk()->assertSee('Pengaturan berhasil disimpan.');
    $this->post('/lapor/pin', ['pos_jaga_id' => 1, 'pin' => '4821'])->assertSessionHasNoErrors()->assertRedirect('/lapor');
});
