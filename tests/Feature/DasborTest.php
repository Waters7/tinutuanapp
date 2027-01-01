<?php

use App\Domain\Kunjungan\Janji;
use App\Domain\Kunjungan\Layanan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed();
    $this->travelTo(now('Asia/Makassar')->next('Monday')->setTime(8, 0));
});

it('membatasi pemanggil, menolak nomor yang sudah berubah dan mempertahankan pengaturan suara', function () {
    $tamu = ['nama' => 'Tamu loket', 'kategori' => 'tamu', 'keperluan' => 'Informasi'];
    foreach ([1, 1, 2] as $layanan) {
        Layanan::kunjungi($tamu + ['jenis_layanan_id' => $layanan]);
    }
    $suara = ['bel' => false, 'dua' => true, 'kecepatan' => 1.15];
    Layanan::loket(1, 'simpan', null, $suara);
    $this->actingAs(User::role('resepsionis')->firstOrFail())->post(route('panel.panggil'), ['loket' => 1, 'berikut' => 1])->assertForbidden();
    $this->actingAs(User::where('email', 'admin_layanan1@tinutuan.test')->firstOrFail());

    $this->get(route('panel'))->assertOk()->assertSee('Panggil berikutnya')->assertSee('2 menunggu')->assertSee('Loket 2');
    $this->post(route('panel.panggil'), ['loket' => 1, 'berikut' => 2])->assertSessionHasErrors('aksi');
    $this->assertDatabaseCount('panggilan', 0);
    $this->post(route('panel.panggil'), ['loket' => 1, 'berikut' => 1])->assertRedirectToRoute('panel')->assertSessionHasNoErrors();
    $this->post(route('panel.panggil'), ['loket' => 1, 'berikut' => 1])->assertSessionHasErrors('aksi');
    $this->assertDatabaseCount('panggilan', 1);
    expect(json_decode(DB::table('panggilan')->value('pesan'), true))->toMatchArray($suara + ['kode' => 'L-001']);
    $this->assertDatabaseHas('suara_loket', $suara + ['loket_id' => 1]);
    $this->get(route('panel'))->assertOk()->assertSee('L-001')->assertSee('1 menunggu')->assertDontSee('Tamu loket');
});

it('memperlihatkan dasbor kepada admin layanan saat memanggil antrian dan mengizinkannya memanggil dari dasbor', function () {
    foreach ([1, 2] as $layanan) {
        Layanan::kunjungi(['nama' => 'Tamu loket', 'kategori' => 'tamu', 'keperluan' => 'Informasi', 'jenis_layanan_id' => $layanan]);
    }
    Janji::buat(['jadwal_usulan' => now('Asia/Makassar')->addDay()->format('Y-m-d\TH:00'), 'kategori' => 'mitra', 'no_wa' => '081234567890', 'keperluan' => 'Rapat', 'tujuan_lain' => 'Direktur', 'nama' => 'Mitra kampus']);
    $this->actingAs(User::where('email', 'admin_layanan@tinutuan.test')->firstOrFail());

    $this->get(route('loket', ['id' => 2]))->assertOk()->assertSee('Buka dasbor')->assertViewHas('kartu', function (array $kartu): bool {
        $angka = array_column($kartu, 1, 0);

        return $angka['Kunjungan hari ini'] === 2 && $angka['Antrian menunggu'] === 2 && $angka['Booking perlu konfirmasi'] === 1;
    });
    $this->get(route('loket', ['id' => 2, 'ringkas' => 1]))->assertOk()->assertDontSee('Buka dasbor');

    $this->post(route('panel.panggil'), ['loket' => 2, 'berikut' => 2])->assertRedirectToRoute('panel')->assertSessionHasNoErrors();
    $this->assertDatabaseHas('antrian', ['id' => 2, 'status' => 'dipanggil']);

    $this->actingAs(User::where('email', 'admin_layanan2@tinutuan.test')->firstOrFail())->get(route('loket'))->assertOk()
        ->assertViewHas('loket', fn (object $loket): bool => $loket->id === 2);
});

it('memisahkan booking pegawai dan memberi admin tindakan langsung serta tautan pemberitahuan', function () {
    $pegawai = User::where('email', 'pegawai@tinutuan.test')->firstOrFail();
    $admin = User::where('email', 'admin_layanan@tinutuan.test')->firstOrFail();
    $jadwal = now('Asia/Makassar')->addDay()->format('Y-m-d\T10:00');
    $data = ['jadwal_usulan' => $jadwal, 'kategori' => 'mitra', 'no_wa' => '081234567890', 'keperluan' => 'Rapat'];
    $kode = Janji::buat($data + ['pegawai_tujuan_id' => $pegawai->pegawai_id, 'nama' => 'Mitra kampus']);
    Janji::buat($data + ['pegawai_tujuan_id' => $admin->pegawai_id, 'nama' => 'Tamu admin']);
    $id = DB::table('booking')->where('kode', $kode)->value('id');

    $this->actingAs($pegawai)->get(route('panel'))->assertOk()->assertSee('Mitra kampus')->assertDontSee('Tamu admin')
        ->assertDontSee('Setujui')->assertSee('1 untuk besok pagi')->assertDontSee('Antrian loket');
    $this->actingAs($admin)->get(route('panel'))->assertOk()->assertSee('2 untuk besok pagi')->assertSee('Setujui')
        ->assertSee(route('booking.panel', ['pilih' => $id]).'#janji-'.$id);
    $this->from(route('panel'))->post(route('booking.keputusan', $id), [
        'status' => 'disetujui', 'status_awal' => 'menunggu', 'jadwal_awal' => $jadwal,
    ])->assertRedirectToRoute('panel')->assertSessionHasNoErrors();
    $this->get(route('panel'))->assertOk()->assertSee($kode)->assertSee('Kirim WhatsApp')->assertSee('1 untuk besok pagi');
});

it('tidak membuka ringkasan nomor loket kepada pimpinan', function () {
    $this->actingAs(User::where('email', 'pimpinan@tinutuan.test')->firstOrFail());
    $this->get(route('panel'))->assertOk()->assertDontSee('Antrian loket')->assertSee('< 5');
});
