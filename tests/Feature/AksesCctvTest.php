<?php

use App\Domain\Keamanan\AksesCctv;
use App\Domain\Keamanan\PeringatanCctv;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->seed();
    $this->travelTo(now('Asia/Makassar')->setDate(2026, 12, 28)->setTime(10, 0));
    $this->isian = [
        'nama' => 'Mitra Kampus', 'instansi' => 'Dinas Kesehatan', 'no_wa' => '081234567890', 'lokasi' => 'Kampus Malalayang', 'titik' => 'Parkiran depan',
        'bentuk' => 'salinan', 'mulai' => '2026-12-27T19:00', 'selesai' => '2026-12-27T21:00', 'keperluan' => 'Kendaraan tergores di parkiran', 'setuju' => 1,
    ];
});

it('mengajukan tanpa login, dikonfirmasi ketua tim lalu diberikan security', function (): void {
    Notification::fake();
    $this->get('/cctv')->assertOk();
    $this->post('/cctv', $this->isian)->assertRedirect('/cctv')->assertSessionHas('terkirim', 'CC-261228-001');
    $item = AksesCctv::sole();
    [$ketua, $security] = [User::role('ketua_tim')->firstOrFail(), User::role('security')->firstOrFail()];
    Notification::assertSentTo($ketua, PeringatanCctv::class);
    expect($item->mulai->toDateTimeString())->toBe('2026-12-27 11:00:00');

    $this->actingAs($security)->get('/panel/cctv')->assertOk()->assertDontSee('Mitra Kampus');
    $this->post(route('cctv.serah', $item->id))->assertSessionHasErrors('status');
    $this->actingAs($ketua)->get('/panel')->assertOk()->assertSee('Akses CCTV perlu konfirmasi');
    $this->get('/panel/cctv')->assertOk()->assertSee('Mitra Kampus')->assertSee('Setujui');
    $this->post(route('cctv.putuskan', $item->id), ['status' => 'disetujui'])->assertSessionHasNoErrors();
    $this->post(route('cctv.putuskan', $item->id), ['status' => 'ditolak', 'catatan' => 'Berubah'])->assertSessionHasErrors('status');
    $this->actingAs($security)->get('/panel/cctv')->assertOk()->assertSee('Mitra Kampus')->assertSee('Catat akses diberikan');
    $this->post(route('cctv.serah', $item->id), ['catatan' => 'Satu berkas'])->assertSessionHasNoErrors();

    expect($item->fresh())->status->toBe('diserahkan')->diputuskan_oleh->toBe($ketua->id)->diserahkan_oleh->toBe($security->id);
});

it('hanya menerima keputusan dari ketua tim', function (string $peran): void {
    $this->post('/cctv', $this->isian);
    $item = AksesCctv::sole();

    $this->actingAs(User::role($peran)->firstOrFail())->post(route('cctv.putuskan', $item->id), ['status' => 'disetujui'])->assertForbidden();

    expect($item->fresh()->status)->toBe('diajukan');
})->with(['super_admin', 'security', 'kepala_keamanan', 'admin_layanan']);

it('mewajibkan alasan penolakan dan menampilkannya pada pemeriksaan status', function (): void {
    $this->post('/cctv', $this->isian);
    $item = AksesCctv::sole();
    $this->actingAs(User::role('ketua_tim')->firstOrFail());
    $this->post(route('cctv.putuskan', $item->id), ['status' => 'ditolak'])->assertSessionHasErrors('catatan');
    $this->post(route('cctv.putuskan', $item->id), ['status' => 'ditolak', 'catatan' => 'Lampirkan surat polisi'])->assertSessionHasNoErrors();
    auth()->logout();

    $this->post('/cctv/cek', ['kode' => $item->kode, 'no_wa' => '081299999999'])->assertSessionHasErrors('kode');
    $this->followingRedirects()->post('/cctv/cek', ['kode' => strtolower($item->kode), 'no_wa' => '+6281234567890'])
        ->assertOk()->assertSee('Ditolak')->assertSee('Lampirkan surat polisi')->assertDontSee('Mitra Kampus');
});

it('menolak rentang waktu yang tidak masuk akal', function (array $ubah, string $kolom): void {
    $this->post('/cctv', $ubah + $this->isian)->assertSessionHasErrors($kolom);

    $this->assertDatabaseCount('akses_cctv', 0);
})->with([
    'selesai sebelum mulai' => [['selesai' => '2026-12-27T18:00'], 'selesai'],
    'rekaman yang belum terjadi' => [['selesai' => '2026-12-28T12:00'], 'selesai'],
    'tanpa persetujuan' => [['setuju' => 0], 'setuju'],
]);

it('menerima pemantauan langsung untuk waktu mendatang', function (): void {
    $this->post('/cctv', ['bentuk' => 'langsung', 'mulai' => '2026-12-29T08:00', 'selesai' => '2026-12-29T12:00'] + $this->isian)->assertSessionHasNoErrors();

    $this->assertDatabaseCount('akses_cctv', 1);
});
