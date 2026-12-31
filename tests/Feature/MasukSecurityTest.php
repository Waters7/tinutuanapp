<?php

use App\Domain\Keamanan\JadwalJaga;
use App\Domain\Keamanan\Laporan;
use App\Domain\Keamanan\MasukSecurity;
use App\Domain\Keamanan\PetugasJaga;
use App\Domain\Master\PosJaga;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

beforeEach(function (): void {
    $this->seed();
    $this->travelTo(CarbonImmutable::parse('2027-01-11 09:00', 'Asia/Makassar'));
    $this->pos = PosJaga::where('nama', 'Kampus Malalayang')->firstOrFail();
    $this->petugas = PetugasJaga::create(['pos_jaga_id' => $this->pos->id, 'nama' => 'Budi Tular', 'no_wa' => '081200000001', 'aktif' => true]);
    $this->masuk = function (string $nomor = '081200000001'): TestResponse {
        $this->get($this->pos->fresh()->tautanQr())->assertRedirect('/security');

        return $this->post('/security', ['no_hp' => $nomor]);
    };
    /** Petugas yang fotonya sudah ada, sehingga semua halaman security terbuka. */
    $this->bertugas = function (): User {
        ($this->masuk)()->assertSessionHasNoErrors();
        auth()->user()->forceFill(['foto_path' => 'akun/budi.png'])->save();

        return auth()->user();
    };
});

it('membuka akun petugas dengan QR pos dan nomor HP, lalu hanya meminta fotonya', function (): void {
    ($this->masuk)('+62 812-0000-0001')->assertSessionHasNoErrors()->assertRedirect('/panel')->assertCookie(MasukSecurity::KUKI, 'security');

    $akun = $this->petugas->fresh()->user;
    $this->assertAuthenticatedAs($akun);
    expect($akun->getRoleNames()->all())->toBe(['security'])->and($this->petugas->fresh()->terakhir_masuk)->not->toBeNull();
    $this->get('/panel')->assertRedirect('/panel/akun');
    $this->get('/panel/akun')->assertOk()->assertSee('Unggah foto diri')->assertDontSee('Ganti kata sandi');
    auth()->user()->forceFill(['foto_path' => 'akun/budi.png'])->save();
    $this->get('/panel')->assertOk()->assertSee('Dasbor security')->assertSee('Kampus Malalayang');
});

it('menolak masuk tanpa QR yang berlaku', function (): void {
    $this->post('/security', ['no_hp' => '081200000001'])->assertSessionHasErrors('no_hp');
    $this->get(route('security.pos', [$this->pos->id, str_repeat('0', 32)]))->assertRedirect('/security')->assertSessionHasErrors('no_hp');
    $this->post('/security', ['no_hp' => '081200000001'])->assertSessionHasErrors('no_hp');

    $this->get($this->pos->tautanQr())->assertSessionHasNoErrors();
    $this->travel(11)->minutes();
    $this->post('/security', ['no_hp' => '081200000001'])->assertSessionHasErrors('no_hp');
    $this->assertGuest();
});

it('menolak nomor yang tidak menunjuk satu petugas aktif', function (Closure $ubah): void {
    $ubah($this->petugas);

    ($this->masuk)()->assertSessionHasErrors('no_hp');

    $this->assertGuest();
})->with([
    'nomor tidak terdaftar' => fn (PetugasJaga $petugas) => $petugas->update(['no_wa' => '081200000099']),
    'tidak bertugas lagi' => fn (PetugasJaga $petugas) => $petugas->update(['aktif' => false]),
    'dipakai dua petugas' => fn (PetugasJaga $petugas) => PetugasJaga::create(['nama' => 'Andi Wowor'] + $petugas->only('pos_jaga_id', 'no_wa', 'aktif')),
    'akunnya berperan lain' => fn (PetugasJaga $petugas) => $petugas->update(['user_id' => User::role('super_admin')->value('id')]),
    'akunnya nonaktif' => fn (PetugasJaga $petugas) => $petugas->update(['user_id' => tap(User::role('security')->firstOrFail())->update(['aktif' => false])->id]),
]);

it('mengakhiri sesi petugas setelah QR posnya diganti atau waktunya habis', function (Closure $akhiri): void {
    ($this->bertugas)();
    $this->get('/panel')->assertOk();

    $akhiri($this->pos);

    $this->get('/panel')->assertRedirect('/security')->assertSessionHasErrors('no_hp');
    $this->assertGuest();
})->with([
    'QR diganti' => fn (PosJaga $pos) => $pos->increment('versi_qr'),
    'lewat dua belas jam' => fn (PosJaga $pos) => test()->travel(13)->hours(),
]);

it('membatasi pencetakan dan penggantian QR kepada kepala keamanan dan super admin', function (): void {
    foreach (['security', 'resepsionis'] as $peran) {
        $this->actingAs(User::role($peran)->firstOrFail())->get(route('jaga.qr'))->assertForbidden();
        $this->post(route('jaga.qr.ganti'), ['pos' => $this->pos->id])->assertForbidden();
    }
    $lama = $this->pos->tautanQr();

    $this->actingAs(User::role('kepala_keamanan')->firstOrFail())->get(route('jaga.qr', ['pos' => $this->pos->id]))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->post(route('jaga.qr.ganti'), ['pos' => $this->pos->id])->assertSessionHasNoErrors()->assertRedirect(route('jaga.petugas'));

    expect($this->pos->fresh()->tautanQr())->not->toBe($lama);
    $this->get($lama)->assertSessionHasErrors('no_hp');
});

it('menolak nomor HP yang sudah dipakai petugas lain', function (): void {
    $this->actingAs(User::role('kepala_keamanan')->firstOrFail());
    $data = ['nama' => 'Andi Wowor', 'pos_jaga_id' => $this->pos->id, 'aktif' => 1];

    $this->post(route('jaga.petugas.simpan'), $data + ['no_wa' => '+62 812 0000 0001'])->assertSessionHasErrors('no_wa');
    $this->post(route('jaga.petugas.simpan'), $data + ['no_wa' => '081200000002'])->assertSessionHasNoErrors();
    $this->post(route('jaga.petugas.simpan'), ['id' => $this->petugas->id, 'nama' => 'Budi Tular', 'no_wa' => '081200000001'] + $data)->assertSessionHasNoErrors();
});

it('menerima kata sandi sebagai cadangan hanya untuk akun security', function (): void {
    $this->post('/security/sandi', ['email' => 'resepsionis@tinutuan.test', 'password' => 'password'])->assertSessionHasErrors('email');
    $this->post('/security/sandi', ['email' => 'security@tinutuan.test', 'password' => 'keliru'])->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->post('/security/sandi', ['email' => 'security@tinutuan.test', 'password' => 'password'])->assertSessionHasNoErrors()->assertRedirect('/panel');
    $this->assertAuthenticated();
});

it('mengembalikan perangkat security ke halaman masuk security', function (): void {
    ($this->bertugas)();

    $this->post('/keluar')->assertRedirect('/security');
    $this->withCookie(MasukSecurity::KUKI, 'security')->get('/panel')->assertRedirect('/security');
    $this->withCookie(MasukSecurity::KUKI, '')->get('/panel')->assertRedirect('/login');
});

it('membedakan dasbor petugas dari dasbor kepala keamanan', function (): void {
    foreach (['Budi Tular' => 'S', 'Andi Wowor' => 'P'] as $nama => $kode) {
        JadwalJaga::create(['pos_jaga_id' => $this->pos->id, 'bulan' => '2027-01', 'urutan' => ord($kode), 'nama' => $nama, 'pola' => str_repeat($kode, 31)]);
    }
    ($this->bertugas)();

    $this->get('/panel')->assertOk()->assertSee('Jaga berikutnya hari ini pukul 15.00')->assertSee('Andi Wowor')->assertSee('Buat laporan')->assertDontSee('Jadwal yang perlu diisi')->assertDontSee('Antrian');
    $this->actingAs(User::role('kepala_keamanan')->firstOrFail())->get('/panel')->assertOk()->assertSee('pos terjaga sekarang')->assertSee('Jadwal yang perlu diisi')->assertSee('Petugas dan QR');
    $this->actingAs(User::role('resepsionis')->firstOrFail())->get(route('security.dasbor'))->assertForbidden();
});

it('mencatat laporan atas nama petugas yang masuk tanpa menanyakan PIN', function (): void {
    Storage::fake('local');
    ($this->bertugas)();

    $this->get('/lapor')->assertOk()->assertSee('Dicatat atas nama Budi Tular')->assertDontSee('PIN');
    $this->post('/lapor', [
        'nama_petugas' => 'Orang Lain', 'kategori' => 'fasilitas', 'tingkat' => 'ringan', 'lokasi' => 'Gedung B', 'kronologi' => 'Lampu parkir padam',
        'waktu_kejadian' => '2027-01-11T08:30', 'foto' => [UploadedFile::fake()->image('lampu.jpg')],
    ])->assertSessionHasNoErrors()->assertRedirect('/panel');

    expect(Laporan::sole()->only('nama_petugas', 'pos_jaga_id'))->toBe(['nama_petugas' => 'Budi Tular', 'pos_jaga_id' => $this->pos->id]);
});
