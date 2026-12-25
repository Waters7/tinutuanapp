<?php

use App\Domain\Keamanan\Laporan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('email', 'admin@tinutuan.test')->firstOrFail();
});

it('membatasi akses riwayat dan menolak rentang atau kanal yang tidak valid', function () {
    $this->get(route('riwayat'))->assertRedirectToRoute('login');
    $this->actingAs(User::where('email', 'admin_layanan@tinutuan.test')->firstOrFail())
        ->get(route('riwayat'))->assertForbidden();
    $this->actingAs($this->admin)->get(route('riwayat', [
        'mulai' => '2026-03-03', 'sampai' => '2026-03-02', 'kanal' => 'lain',
    ]))->assertSessionHasErrors(['sampai', 'kanal']);
});

it('menyaring perubahan dan pelaku pada batas hari WITA tanpa membuka properti sensitif', function () {
    $this->actingAs($this->admin);
    $this->travelTo(now('Asia/Makassar')->setDateTime(2026, 3, 2, 23, 59, 59));
    audit('paket.hapus');
    $this->travel(1)->second();
    audit('paket.status', ['id' => 42, 'status' => 'belum_diambil', 'baru' => 'diambil', 'pin' => 'private-pin']);
    $this->travel(1)->day();
    audit('tiket.hapus');
    $hari = ['mulai' => '2026-03-03', 'sampai' => '2026-03-03'];

    $this->get(route('riwayat', $hari + ['cari' => $this->admin->name]))->assertOk()
        ->assertSee('Paket · status')->assertSee('Data #42')->assertSee('Belum diambil → Diambil')
        ->assertSee('00.00.00')->assertDontSee('private-pin')->assertDontSee('Paket · hapus')->assertDontSee('Tiket · hapus');
    $this->get(route('riwayat', ['cari' => 'tiket']))->assertOk()->assertSee('Tiket · hapus')->assertDontSee('Paket · status');
});

it('menampilkan notifikasi sesuai filter dengan tujuan tersamar dan tanpa isi pesan', function () {
    $data = ['isi' => 'tautan-rahasia', 'created_at' => now(), 'updated_at' => now()];
    DB::table('notifikasi')->insert([
        $data + ['kanal' => 'wa', 'status' => 'dibuka', 'tujuan' => '6289876543210', 'terkait_type' => 'booking', 'terkait_id' => 76],
        $data + ['kanal' => 'email', 'status' => 'gagal', 'tujuan' => 'namaprivat@example.org', 'terkait_type' => Laporan::class, 'terkait_id' => 89],
    ]);
    $this->actingAs($this->admin);
    $tab = ['tab' => 'notifikasi'];

    $this->get(route('riwayat', $tab + ['kanal' => 'wa', 'cari' => '76']))->assertOk()
        ->assertSee('Booking #76')->assertSee('•••• 3210')->assertSee('Tautan dibuka')
        ->assertDontSee('6289876543210')->assertDontSee('tautan-rahasia')->assertDontSee('Laporan keamanan #89');
    $this->get(route('riwayat', $tab + ['status' => 'gagal']))->assertOk()->assertSee('Laporan keamanan #89')
        ->assertSee('n•••@•••')->assertDontSee('namaprivat')->assertDontSee('tautan-rahasia')->assertDontSee('Booking #76');
    $this->get(route('riwayat', $tab + ['status' => 'gagal', 'cari' => 'booking']))->assertOk()->assertSee('Tidak ada catatan');
});
