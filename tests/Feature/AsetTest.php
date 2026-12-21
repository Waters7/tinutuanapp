<?php

use App\Domain\Aset\Aset;
use App\Domain\Aset\KelolaPinjaman;
use App\Domain\Aset\Peminjaman;
use App\Domain\Aset\Status;
use App\Domain\Kalender\Agenda;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed();
    Storage::fake('local');
    $this->aset = Aset::where('kode', 'AULA')->firstOrFail();
    $this->tanggal = now('Asia/Makassar')->addWeeks(2)->toDateString();
    $this->data = fn () => [
        'aset_id' => $this->aset->id, 'tanggal' => $this->tanggal, 'sesi' => 'pagi',
        'pemohon' => 'Nama Privat', 'instansi' => 'HIMA', 'keperluan' => 'Seminar Kesehatan',
        'jumlah_peserta' => 10, 'no_wa' => '081234567890',
        'surat' => UploadedFile::fake()->create('surat.pdf', 10, 'application/pdf'),
    ];
});

it('memisahkan sesi, menjaga data pribadi di kalender, dan menolak bentrok', function () {
    $this->get('/sewa')->assertOk();
    $this->post('/sewa', ($this->data)())->assertSessionHasNoErrors()->assertRedirect();
    $p = Peminjaman::where('pemohon', 'Nama Privat')->firstOrFail();
    expect(KelolaPinjaman::cek($this->aset, $this->tanggal, 'siang'))->toBeNull()
        ->and(KelolaPinjaman::cek($this->aset, $this->tanggal, 'seharian'))->toContain($p->kode);
    $this->post('/sewa', ($this->data)())->assertSessionHasErrors('status');
    $this->get('/permohonan/'.$p->kode)->assertForbidden();
    $this->get(KelolaPinjaman::tautan($p))->assertOk();
    foreach (['/kalender?tanggal='.$this->tanggal, '/kalender/ruangan/AULA.ics'] as $url) {
        $this->get($url)->assertOk()->assertSee('Seminar Kesehatan')->assertDontSee('Nama Privat')->assertDontSee('081234567890');
    }
});

it('memblokir semua sesi pada hari libur akademik', function () {
    Agenda::create(['judul' => 'Cuti bersama', 'jenis' => 'libur', 'mulai' => $this->tanggal, 'selesai' => $this->tanggal, 'memblokir_layanan' => true]);
    $this->get('/kalender?tab=akademik&tanggal='.$this->tanggal)->assertOk()->assertSee('Cuti bersama');
    $this->get('/kalender/akademik.ics')->assertOk()->assertSee('Cuti bersama');
    $this->post('/sewa', ($this->data)())->assertSessionHasErrors('status');
    expect(Peminjaman::where('pemohon', 'Nama Privat')->exists())->toBeFalse();
});

it('membatasi keputusan dan membatalkan tagihan jatuh tempo tanpa bukti', function () {
    $this->post('/sewa', ($this->data)())->assertSessionHasNoErrors();
    $p = Peminjaman::where('pemohon', 'Nama Privat')->firstOrFail();
    $url = '/panel/peminjaman/'.$p->id;
    $this->actingAs(User::role('admin_umum')->firstOrFail());
    $this->get('/panel/aset')->assertOk();
    $this->get('/panel/peminjaman')->assertOk()->assertSee($p->kode);
    $this->post($url, ['aksi' => 'verifikasi'])->assertSessionHasNoErrors();
    $this->post($url, ['aksi' => 'setujui'])->assertForbidden();
    $this->actingAs(User::role('pejabat_penyetuju')->firstOrFail());
    $this->post($url, ['aksi' => 'setujui'])->assertSessionHasNoErrors();
    expect($p->fresh()->status)->toBe(Status::Disetujui)
        ->and((int) $p->tagihan->jumlah)->toBe((int) $this->aset->tarif->harga);
    $p->tagihan->update(['jatuh_tempo' => now()->subDay()]);
    KelolaPinjaman::batalkanKedaluwarsa();
    expect($p->fresh()->status)->toBe(Status::Batal)
        ->and(KelolaPinjaman::cek($this->aset, $this->tanggal, 'pagi'))->toBeNull();
});

it('mengikat identitas pegawai lalu memproses serah terima dan pengembalian', function () {
    $pegawai = User::role('pegawai')->firstOrFail();
    $this->actingAs($pegawai);
    $this->get('/pinjam')->assertOk()->assertSee($pegawai->name);
    $this->post('/pinjam', ($this->data)())->assertSessionHasNoErrors();
    $p = Peminjaman::where('pemohon_id', $pegawai->id)->firstOrFail();
    expect($p->pemohon)->toBe($pegawai->name);
    $url = '/panel/peminjaman/'.$p->id;
    $this->post($url, ['aksi' => 'verifikasi'])->assertForbidden();
    $this->actingAs(User::role('admin_umum')->firstOrFail());
    $this->post($url, ['aksi' => 'tolak'])->assertSessionHasErrors('status');
    $this->post($url, ['aksi' => 'verifikasi'])->assertSessionDoesntHaveErrors();
    $this->actingAs(User::role('pejabat_penyetuju')->firstOrFail());
    $this->post($url, ['aksi' => 'setujui'])->assertSessionDoesntHaveErrors();
    $this->actingAs($pegawai)->get('/permohonan/'.$p->kode)->assertOk()->assertSee('Tunjukkan kode');
    $this->actingAs(User::role('admin_umum')->firstOrFail());
    $this->post($url, ['aksi' => 'pakai'])->assertSessionDoesntHaveErrors();
    $this->post($url, ['aksi' => 'kembali', 'kondisi' => 'baik', 'foto' => UploadedFile::fake()->image('kondisi.jpg')])->assertSessionDoesntHaveErrors();
    expect($p->fresh()->status)->toBe(Status::Dikembalikan);
    $this->assertDatabaseHas('pengembalian', ['peminjaman_id' => $p->id, 'kondisi' => 'baik']);
});

it('memerlukan verifikasi keuangan sebelum sewa bisa digunakan', function () {
    $this->post('/sewa', ($this->data)())->assertSessionHasNoErrors();
    $p = Peminjaman::where('pemohon', 'Nama Privat')->firstOrFail();
    $url = '/panel/peminjaman/'.$p->id;
    $this->actingAs(User::role('super_admin')->firstOrFail());
    $this->post($url, ['aksi' => 'verifikasi'])->assertSessionDoesntHaveErrors();
    $this->post($url, ['aksi' => 'setujui'])->assertSessionDoesntHaveErrors();
    $this->post($url, ['aksi' => 'pakai'])->assertSessionHasErrors('status');
    $this->post(KelolaPinjaman::tautan($p), ['bukti' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf')])->assertSessionDoesntHaveErrors();
    $this->actingAs(User::role('keuangan')->firstOrFail())->post($url, ['aksi' => 'bayar'])->assertSessionDoesntHaveErrors();
    expect($p->fresh()->tagihan->status)->toBe('terverifikasi');
    $this->get(KelolaPinjaman::tautan($p).'&pdf=1')->assertOk()->assertHeader('content-type', 'application/pdf');
});

it('menyimpan agenda manual dan menolak penyuntingan agenda sinkron', function () {
    $this->actingAs(User::role('admin_layanan')->firstOrFail());
    $this->get('/panel/kalender')->assertOk();
    $data = ['judul' => 'Libur kampus', 'jenis' => 'libur', 'mulai' => $this->tanggal, 'selesai' => $this->tanggal, 'memblokir_layanan' => 1];
    $this->post('/panel/kalender', $data)->assertSessionHasNoErrors();
    expect(Agenda::libur($this->tanggal))->toBeTrue();
    $agenda = Agenda::where('judul', 'Libur kampus')->firstOrFail();
    $agenda->update(['sumber' => 'panada']);
    $this->post('/panel/kalender', $data + ['id' => $agenda->id])->assertForbidden();
});
