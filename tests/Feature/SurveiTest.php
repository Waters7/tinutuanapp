<?php

use App\Domain\Kunjungan\Layanan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed();
    $this->travelTo(now('Asia/Makassar')->next('Monday')->setTime(9, 0));
    $this->kunjungan = Layanan::kunjungi(['nama' => 'Tamu', 'kategori' => 'tamu', 'keperluan' => 'Legalisir', 'jenis_layanan_id' => 1]);
    $this->nilai = ['keramahan' => 5, 'kebersihan' => 4, 'informasi' => 3, 'nilai' => 4];
});

it('menerima satu penilaian per nomor antrian setelah layanan selesai', function (): void {
    $isi = $this->nilai + ['nomor' => 'l 001'];
    $this->post(route('survei.kirim'), $isi)->assertSessionHasErrors(['nomor' => 'Layanan untuk nomor ini belum selesai. Isi survei setelah Anda dilayani.']);
    DB::table('antrian')->update(['status' => 'selesai']);

    $this->post(route('survei.kirim'), $isi)->assertSessionHasNoErrors()->assertRedirectToRoute('survei');
    $this->get(route('survei'))->assertOk()->assertSee('Terima kasih atas penilaian Anda');
    $this->post(route('survei.kirim'), $isi)->assertSessionHasErrors(['nomor' => 'Nomor antrian ini sudah dinilai.']);

    $this->assertDatabaseCount('survei_kepuasan', 1);
    $this->assertDatabaseHas('survei_kepuasan', $this->nilai + ['kunjungan_id' => $this->kunjungan->id]);
});

it('menolak nilai di luar 1 sampai 5 dan nomor yang bukan dari hari ini', function (): void {
    DB::table('antrian')->update(['status' => 'selesai']);
    $this->post(route('survei.kirim'), ['nomor' => 'L-001', 'kebersihan' => 6] + $this->nilai)->assertSessionHasErrors('kebersihan');
    $this->post(route('survei.kirim'), ['nomor' => 'L-001'] + array_slice($this->nilai, 0, 3))->assertSessionHasErrors('nilai');

    $this->travel(1)->day();
    $this->post(route('survei.kirim'), ['nomor' => 'L-001'] + $this->nilai)->assertSessionHasErrors('nomor');

    $this->assertDatabaseCount('survei_kepuasan', 0);
});

it('menerima kode kunjungan dari tamu yang tidak memiliki nomor antrian', function (): void {
    $tamu = Layanan::kunjungi(['nama' => 'Tamu', 'kategori' => 'tamu', 'keperluan' => 'Rapat', 'tujuan_lain' => 'Direktur']);

    $lain = Layanan::kunjungi(['nama' => 'Tamu lain', 'kategori' => 'tamu', 'keperluan' => 'Rapat', 'tujuan_lain' => 'Direktur']);

    $this->post(route('survei.kirim'), ['nomor' => mb_strtolower($tamu->kode)] + $this->nilai)->assertSessionHasNoErrors();
    $this->travel(1)->day();
    $this->post(route('survei.kirim'), ['nomor' => $lain->kode] + $this->nilai)->assertSessionHasErrors('nomor');

    expect(DB::table('survei_kepuasan')->pluck('kunjungan_id')->all())->toBe([$tamu->id]);
});

it('menyediakan QR survei untuk dicetak staf dan menghitung rata-rata tiap aspek', function (): void {
    DB::table('antrian')->update(['status' => 'selesai']);
    $this->post(route('survei.kirim'), ['nomor' => 'L-001'] + $this->nilai)->assertSessionHasNoErrors();
    $this->get(route('survei.poster'))->assertRedirect('/login');

    $this->actingAs(User::role('admin_layanan')->firstOrFail());
    $this->get(route('survei.poster'))->assertOk()->assertSee('<svg', false);
    $this->get(route('laporan'))->assertOk()->assertSeeInOrder(['Keramahan', '5,0', 'Kebersihan', '4,0', 'Informasi jelas', '3,0', 'Kepuasan', '4,0']);
});
