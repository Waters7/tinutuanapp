<?php

use App\Domain\Tiket\Tiket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed();
    Storage::fake('local');
    $this->staf = User::role('admin_layanan')->firstOrFail();
    $this->isian = [
        'jenis' => 'scan', 'rincian' => 'SK yudisium', 'progres_total' => 12, 'tenggat' => 'besok',
        'nama_pemohon' => 'Maya Sondakh', 'unit_pemohon' => 'Jurusan Gizi', 'no_wa' => '0813 0000 0009',
    ];
});

it('menerima permintaan pegawai tanpa login dan memperlihatkannya kepada admin layanan terpadu', function (): void {
    $this->get('/bantuan')->assertOk()->assertSee('Unit atau jurusan')->assertSee('Nomor WhatsApp');
    $this->post('/bantuan', ['no_wa' => '123', 'nama_pemohon' => ''] + $this->isian)->assertSessionHasErrors(['no_wa', 'nama_pemohon']);
    $this->post('/bantuan', $this->isian)->assertSessionHasNoErrors()->assertRedirect('/bantuan');

    $tiket = Tiket::sole();
    expect($tiket->pemohon_id)->toBeNull()->and($tiket->no_wa)->toBe('6281300000009');
    $this->get('/bantuan')->assertOk()->assertSee('Permintaan '.$tiket->kode.' terkirim');
    $this->actingAs($this->staf)->get('/panel/tiket')->assertOk()->assertSee('Maya Sondakh · Jurusan Gizi')->assertSee('Diajukan tanpa login');
});

it('mengarahkan pegawai yang sudah login ke tiketnya sendiri', function (): void {
    $this->actingAs(User::role('pegawai')->firstOrFail())->get('/bantuan')->assertRedirect(route('tiket.saya', ['baru' => 1]));
});

it('memberi tahu kemajuan hanya bila kode dan nomor cocok, tanpa membuka isi permintaannya', function (): void {
    $this->post('/bantuan', $this->isian)->assertSessionHasNoErrors();
    $kode = Tiket::sole()->kode;

    $this->post('/bantuan/cek', ['kode' => $kode, 'no_wa' => '081300000008'])->assertSessionHasErrors('kode');
    $this->post('/bantuan/cek', ['kode' => $kode.'9', 'no_wa' => '081300000009'])->assertSessionHasErrors('kode');
    $this->post('/bantuan/cek', ['kode' => strtolower(str_replace(['-', '0'], [' ', ''], $kode)), 'no_wa' => '+62 813-0000-0009'])->assertSessionHasNoErrors()->assertRedirect('/bantuan/cek');

    $this->get('/bantuan/cek')->assertOk()->assertSee($kode)->assertSee('Menunggu petugas')->assertDontSee('SK yudisium')->assertDontSee('Maya Sondakh');
});

it('membuka hasil hanya lewat tautan yang dikirim petugas selama tujuh hari', function (): void {
    $this->post('/bantuan', $this->isian)->assertSessionHasNoErrors();
    $tiket = Tiket::sole();
    $this->get($tiket->tautanHasil())->assertNotFound();

    $this->actingAs($this->staf)->post(route('tiket.ambil', $tiket->id))->assertSessionHasNoErrors();
    $this->post('/panel/tiket/'.$tiket->id.'/progres', [
        'progres_selesai' => 12, 'catatan_hasil' => 'Halaman 3 dipindai ulang', 'hasil' => UploadedFile::fake()->create('hasil.pdf', 20, 'application/pdf'), 'selesai' => 1,
    ])->assertSessionHasNoErrors();
    $this->get('/panel/tiket')->assertOk()->assertSee('Maya Sondakh')->assertSee('Kirim hasil lewat WhatsApp');
    $this->post('/keluar');

    $tautan = $tiket->tautanHasil();
    $this->get(route('bantuan.hasil', $tiket))->assertForbidden();
    $this->get($tautan)->assertOk()->assertSee('Halaman 3 dipindai ulang');
    $this->get($tiket->tautanHasil('pdf'))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->travel(8)->days();
    $this->get($tautan)->assertForbidden();
});

it('membiarkan petugas menghapus permintaan tanpa login selama belum dikerjakan', function (): void {
    $this->post('/bantuan', $this->isian)->assertSessionHasNoErrors();
    $this->post('/bantuan', $this->isian)->assertSessionHasNoErrors();
    $this->actingAs(User::role('pegawai')->firstOrFail())->post('/tiket', array_slice($this->isian, 0, 4))->assertSessionHasNoErrors();
    [$ganda, $dikerjakan, $berakun] = Tiket::orderBy('id')->pluck('id')->all();
    $this->post(route('tiket.hapus', $ganda))->assertForbidden();

    $this->actingAs($this->staf)->post(route('tiket.hapus', $ganda))->assertSessionHasNoErrors()->assertRedirect(route('tiket.panel'));
    $this->post(route('tiket.ambil', $dikerjakan))->assertSessionHasNoErrors();
    $this->post(route('tiket.hapus', $dikerjakan))->assertSessionHasErrors('tiket');
    $this->post(route('tiket.hapus', $berakun))->assertNotFound();

    expect(Tiket::orderBy('id')->pluck('id')->all())->toBe([$dikerjakan, $berakun]);
});
