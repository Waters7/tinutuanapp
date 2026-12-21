<?php

use App\Models\User;

it('menampilkan beranda layanan dan jam WITA tanpa identitas pengunjung', function () {
    $this->seed();
    $this->get('/')->assertOk()->assertSee('Layanan Terpadu')->assertSee('WITA')->assertSee('Loket 1')->assertDontSee('Anita Wuisan');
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
