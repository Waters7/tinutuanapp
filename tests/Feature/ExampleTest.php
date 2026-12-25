<?php

use App\Models\User;

it('menampilkan beranda layanan dan jam WITA tanpa identitas pengunjung', function () {
    $this->seed();
    $this->get('/')->assertOk()->assertSee('Layanan Terpadu')->assertSee('WITA')->assertSee('Loket 1')->assertDontSee('Anita Wuisan');
});

it('menampilkan halaman awal dalam bahasa Inggris hanya setelah dipilih', function (): void {
    $this->seed();
    $this->travelTo(now()->parse('2027-01-08 16:30', 'Asia/Makassar'));
    $this->get('/')->assertOk()->assertSee('<html lang="id">', false)->assertSee('Booking antrian')->assertSee('Jumat, 8 Januari 2027');
    $this->get('/?bahasa=en')->assertRedirect('/')->assertCookie('bahasa', 'en');

    $halaman = $this->withCookie('bahasa', 'en')->get('/')->assertOk()->assertSee('<html lang="en">', false)
        ->assertSee('Book a queue slot')->assertSee('Counter 1')->assertSee('Friday, 8 January 2027')->assertSee('Reopening on Monday, 11 January at 08:00');
    preg_match_all('/__\(\'([^\']+)\'\)/', file_get_contents(resource_path('views/akses/beranda.blade.php')).file_get_contents(resource_path('views/livewire/antrian-lobi.blade.php')), $teks);
    expect(array_diff($teks[1], array_keys(json_decode(file_get_contents(lang_path('en.json')), true))))->toBe([]);
    $halaman->assertDontSee('Cek status')->assertDontSee('Sedang dilayani');

    $this->withCookie('bahasa', 'en')->get('/booking')->assertOk()->assertSee('Datang untuk urusan apa?');
    $this->withCookie('bahasa', 'xx')->get('/')->assertOk()->assertSee('Booking antrian');
    $this->withCookie('bahasa', 'id')->get('/?bahasa=xx')->assertOk()->assertSee('Booking antrian');
});

it('memeriksa akun staf dan mencatat login di log aktivitas', function () {
    $this->seed();
    $this->post('/login', ['email' => 'admin@tinutuan.test', 'password' => 'password'])->assertRedirect('/panel');
    $this->get('/panel')->assertOk()->assertSee('Dasbor hari ini');
    $this->assertDatabaseHas('activity_log', ['description' => 'Login staf']);
    $this->post('/keluar')->assertRedirect('/');
    $this->get('/panel')->assertRedirect('/login');
});

it('memuat dasbor untuk semua peran', function () {
    $this->seed();
    foreach (User::all() as $user) {
        $this->actingAs($user)->get('/panel')->assertOk();
    }
});
