<?php

use App\Domain\Master\Perangkat;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed();
});

function buatKodeKiosk(array $data = ['nama' => 'Komputer resepsionis']): string
{
    test()->actingAs(User::role('super_admin')->firstOrFail())
        ->post('/panel/pengaturan/perangkat', $data)->assertSessionHasNoErrors();

    return session('kode_perangkat')['kode'];
}

it('menolak buku tamu di perangkat yang tidak terdaftar, termasuk untuk staf', function (): void {
    $tamu = ['nama' => 'Tamu Uji', 'kategori' => 'tamu', 'keperluan' => 'Pertemuan'];
    foreach (['/kiosk', '/kiosk/daftar/tamu', '/kiosk/booking'] as $url) {
        $this->get($url)->assertForbidden()->assertSee('Buku tamu ada di resepsionis');
    }
    $this->getJson('/kiosk/nim?nim=2020001')->assertForbidden()->assertDontSee('Sinta');
    $this->post('/kiosk/kunjungan', $tamu)->assertForbidden();
    $this->post('/kiosk/booking', ['kode' => 'BK-1'])->assertForbidden();
    $this->assertDatabaseCount('kunjungan', 0);
    $this->get('/')->assertOk()->assertDontSee('href="/kiosk"', false);

    $this->actingAs(User::role('super_admin')->firstOrFail());
    $this->get('/kiosk')->assertForbidden();
    $this->get('/panel/kunjungan')->assertOk()->assertDontSee('Buka buku tamu');
});

it('menyediakan jalan kembali ke buku tamu dari setiap halaman yang dibuka di perangkatnya', function (): void {
    daftarkanKiosk();
    $this->get('/booking')->assertOk()->assertDontSee('Kembali ke buku tamu');

    $this->get('/kiosk')->assertOk()->assertDontSee('Kembali ke dasbor');
    foreach (['/booking', '/booking/status', '/bantuan', '/survei', '/kalender?tab=akademik&kiosk=1'] as $url) {
        expect(substr_count($this->get($url)->assertOk()->getContent(), 'Kembali ke buku tamu'))->toBe(1, $url);
    }

    $this->actingAs(User::role('resepsionis')->firstOrFail())->get('/kiosk')->assertOk()->assertSee('Kembali ke Pusat informasi');
    $this->get('/panel/kunjungan')->assertOk()->assertSee('Buka buku tamu')->assertDontSee('Kembali ke buku tamu');
});

it('mendaftarkan satu perangkat dengan kode sekali pakai', function (): void {
    $kode = buatKodeKiosk();
    $this->get('/panel/pengaturan?bagian=perangkat')->assertOk()->assertSee('Menunggu kode dimasukkan');

    $respons = $this->post('/perangkat/kiosk', ['kode' => strtolower($kode)])->assertRedirect('/kiosk');
    $token = $respons->getCookie(Perangkat::KUKI)->getValue();
    $this->post('/perangkat/kiosk', ['kode' => $kode])->assertSessionHasErrors('kode');

    $this->withCookie(Perangkat::KUKI, $token);
    $this->get('/kiosk')->assertOk()->assertCookie(Perangkat::KUKI, $token);
    $this->get('/')->assertSee('href="/kiosk"', false);
    $this->get('/panel/pengaturan?bagian=perangkat')->assertSee('Terdaftar')->assertDontSee($kode);
    expect(DB::table('activity_log')->pluck('properties')->implode(' '))->not->toContain($kode)->not->toContain($token);
});

it('menolak kode kedaluwarsa dan mencabut akses perangkat lama', function (): void {
    $kode = buatKodeKiosk();
    $this->travel(31)->minutes();
    $this->post('/perangkat/kiosk', compact('kode'))->assertSessionHasErrors('kode');

    $id = Perangkat::where('jenis', 'kiosk')->value('id');
    $kode = buatKodeKiosk(['id' => $id, 'nama' => 'Resepsionis', 'kode_baru' => 1]);
    $token = $this->post('/perangkat/kiosk', compact('kode'))->getCookie(Perangkat::KUKI)->getValue();
    $this->withCookie(Perangkat::KUKI, $token)->get('/kiosk')->assertOk();

    $this->post('/panel/pengaturan/perangkat', ['id' => $id, 'nama' => 'Resepsionis'])->assertSessionHasNoErrors();
    $this->get('/kiosk')->assertForbidden();
    $this->post('/panel/pengaturan/perangkat', ['id' => $id, 'nama' => 'Resepsionis', 'aktif' => 1]);
    $this->get('/kiosk')->assertOk();
    buatKodeKiosk(['id' => $id, 'nama' => 'Resepsionis', 'kode_baru' => 1]);
    $this->get('/kiosk')->assertForbidden();
});

it('hanya mengizinkan super admin mengatur perangkat', function (): void {
    $this->actingAs(User::role('resepsionis')->firstOrFail())
        ->post('/panel/pengaturan/perangkat', ['nama' => 'Ponsel sendiri'])->assertForbidden();
    $this->assertDatabaseMissing('perangkat', ['jenis' => 'kiosk']);
});
