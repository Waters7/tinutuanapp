<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed();
    $this->actingAs(User::role('super_admin')->firstOrFail());
});

it('membuka tujuh resource data master dan membatasi akses', function () {
    $this->get('/panel/master')->assertRedirect();
    foreach (['pegawai', 'unit-kerja', 'prodi', 'mahasiswa', 'pengguna', 'jenis-layanan', 'loket'] as $url) {
        $this->get('/panel/master/'.$url)->assertOk()->assertSee('Tambah ');
    }
    $this->actingAs(User::role('pegawai')->firstOrFail());
    $this->get('/panel/master/pegawai')->assertForbidden();
    $this->get('/panel/pengaturan')->assertForbidden();
});

it('memperbarui nomor dan PIN tanpa mencatat PIN mentah', function () {
    $this->get('/panel/pengaturan')->assertOk();
    $this->post('/panel/pengaturan/nomor', ['jenis' => 'legalisir', 'prefix' => 'SAH', 'format' => '{no}/{prefix}/{tahun}'])->assertSessionHasNoErrors();
    expect(nomor('legalisir'))->toStartWith('001/SAH/');
    $this->post('/panel/pengaturan/nomor', ['jenis' => 'legalisir', 'prefix' => 'SAH', 'format' => '{prefix}'])->assertSessionHasErrors('format');
    $this->post('/panel/pengaturan/pos', ['id' => 1, 'nama' => 'Pos B', 'aktif' => 1, 'pin' => '39508'])->assertSessionHasNoErrors();
    expect(Hash::check('39508', DB::table('pos_jaga')->value('pin_hash')))->toBeTrue();
    $this->assertDatabaseHas('activity_log', ['description' => 'Perubahan format penomoran']);
});

it('membatasi data sinkron dan melindungi nomor ijazah manual', function () {
    config(['tinutuan.panada' => 'https://panada.test', 'tinutuan.token' => 'uji']);
    Http::fake(['panada.test/*' => Http::response(['data' => ['nim' => '2020001', 'nama' => 'Sinta', 'nomor_ijazah' => 'API', 'nik' => '9999', 'tahap' => ['kode' => 0]]])]);
    expect(lulusan('2020001')->nama)->toBe('Sinta');
    expect(lulusan('2020001')->nomor_ijazah)->toBe('DEMO/2023/001')
        ->and(lulusan('2020001')->tahap_ijazah)->toBe('terbit');
    Http::assertSentCount(1);
});

it('menyiapkan satu tautan WhatsApp sesuai perangkat tanpa otomatis mengirim', function () {
    $url = whatsapp('tiket', 1, '081234567890', ['nama' => 'Rani', 'kode' => 'TK-0001']);
    expect(whatsapp('tiket', 1, 'abc', []))->toBeNull();
    $response = $this->get($url)->assertRedirect();
    expect($response->headers->get('Location'))->toStartWith('https://web.whatsapp.com/send?phone=6281234567890');
    $mobile = $this->withHeader('User-Agent', 'Android Mobile')->get($url)->assertRedirect();
    expect($mobile->headers->get('Location'))->toStartWith('https://wa.me/6281234567890');
    $this->assertDatabaseCount('notifikasi', 2);
});
