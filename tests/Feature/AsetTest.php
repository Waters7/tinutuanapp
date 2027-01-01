<?php

use App\Domain\Aset\Aset;
use App\Domain\Aset\KelolaPinjaman;
use App\Domain\Aset\Peminjaman;
use App\Domain\Aset\Status;
use App\Domain\Kalender\Agenda;
use App\Models\User;
use Database\Seeders\KampusSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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

it('membatasi peminjaman dan sewa berdasarkan jumlah unit yang dipakai bersamaan', function (): void {
    $this->aset->update(['unit_jumlah' => 2]);
    $this->post('/sewa', ($this->data)())->assertSessionHasNoErrors();
    $this->post('/sewa', ['sesi' => 'siang'] + ($this->data)())->assertSessionHasNoErrors();
    $this->get('/sewa')->assertOk()->assertViewHas('isi', function ($isi): bool {
        return $isi[$this->aset->id.'-'.$this->tanggal] === ['pagi' => 1, 'siang' => 1, 'seharian' => 1];
    });
    $kalender = route('kalender', ['tanggal' => $this->tanggal]);
    $this->get($kalender)->assertOk()->assertSee('Pagi · Sisa 1 unit')->assertSee('Siang · Sisa 1 unit');
    $pegawai = User::role('pegawai')->firstOrFail();
    $this->actingAs($pegawai)->post('/pinjam', ['sesi' => 'seharian'] + ($this->data)())->assertSessionHasNoErrors();
    $p = Peminjaman::where('pemohon_id', $pegawai->id)->firstOrFail();
    $this->post('/pinjam', ($this->data)())->assertSessionHasErrors('status');
    $this->post('/sewa', ['sesi' => 'siang'] + ($this->data)())->assertSessionHasErrors('status');
    $this->get($kalender)->assertDontSee('Pagi · Sisa 1 unit')->assertDontSee('Siang · Sisa 1 unit');
    $this->actingAs(User::role('super_admin')->firstOrFail())->get('/panel/peminjaman')->assertOk()->assertDontSee('Bentrok dengan');
    $this->post('/panel/peminjaman/'.$p->id, ['aksi' => 'verifikasi'])->assertSessionHasNoErrors();
    $this->post('/panel/peminjaman/'.$p->id, ['aksi' => 'setujui'])->assertSessionHasNoErrors();
    expect($p->fresh()->status)->toBe(Status::Disetujui);
});

it('menunggu unit kembali dan menandai kerusakan tanpa mengurangi inventaris', function (): void {
    $this->actingAs(User::role('super_admin')->firstOrFail());
    foreach (['pagi', 'siang'] as $sesi) {
        $this->post('/pinjam', ['sesi' => $sesi] + ($this->data)())->assertSessionHasNoErrors();
        $item = Peminjaman::latest('id')->firstOrFail();
        $url[$sesi] = '/panel/peminjaman/'.$item->id;
        $this->post($url[$sesi], ['aksi' => 'verifikasi'])->assertSessionHasNoErrors();
        $this->post($url[$sesi], ['aksi' => 'setujui'])->assertSessionHasNoErrors();
    }
    $this->post($url['pagi'], ['aksi' => 'pakai'])->assertSessionHasNoErrors();
    $this->get('/panel/peminjaman?kode='.$item->kode)->assertSee('Belum ada unit yang bisa diserahkan')->assertDontSee('Serahkan aset');
    $this->post($url['siang'], ['aksi' => 'pakai'])->assertSessionHasErrors('status');
    $this->post($url['pagi'], [
        'aksi' => 'kembali', 'kondisi' => 'rusak', 'catatan' => 'Pintu perlu diperiksa',
        'foto' => UploadedFile::fake()->image('kerusakan.jpg'),
    ])->assertSessionHasNoErrors();
    $this->get('/panel/peminjaman?tab=Selesai')->assertOk()->assertSee('Pintu perlu diperiksa')
        ->assertSee('Lihat foto kondisi')->assertSee('Periksa katalog aset');
    expect($this->aset->fresh()->unit_jumlah)->toBe(1)
        ->and($item->fresh()->status)->toBe(Status::Disetujui);
});

it('menghitung sewa per jam dan menjaga bukti tepat waktu selama pemeriksaan setelah tiga hari kerja', function (): void {
    $this->travelTo(now('Asia/Makassar')->setDate(2027, 1, 8)->setTime(10, 0));
    $this->tanggal = '2027-01-20';
    $this->aset->tarif->update(['harga' => 75000, 'satuan' => 'jam']);
    Agenda::create(['judul' => 'Tutup layanan', 'jenis' => 'libur', 'mulai' => '2027-01-11', 'selesai' => '2027-01-11', 'memblokir_layanan' => true]);
    $this->get('/sewa')->assertOk()->assertSee('data-biaya=', false)->assertSee('225000');
    $this->post('/sewa', ['sesi' => 'siang'] + ($this->data)())->assertSessionHasNoErrors();
    $p = Peminjaman::where('pemohon', 'Nama Privat')->firstOrFail();
    $url = '/panel/peminjaman/'.$p->id;
    $this->actingAs(User::role('super_admin')->firstOrFail());
    $this->post($url, ['aksi' => 'verifikasi'])->assertSessionHasNoErrors();
    $this->post($url, ['aksi' => 'setujui'])->assertSessionHasNoErrors();
    expect((int) $p->tagihan->jumlah)->toBe(225000)
        ->and($p->tagihan->jatuh_tempo->setTimezone('Asia/Makassar')->format('Y-m-d H:i'))->toBe('2027-01-14 23:59');
    $tautan = KelolaPinjaman::tautan($p);
    $this->travelTo(now('Asia/Makassar')->setDate(2027, 1, 14)->setTime(23, 58));
    $this->post($tautan, ['bukti' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
    $this->travel(5)->minutes();
    KelolaPinjaman::batalkanKedaluwarsa();
    expect($p->fresh()->status)->toBe(Status::Disetujui);
    $this->get($tautan)->assertSee('Menunggu verifikasi keuangan')->assertDontSee('Kirim bukti');
    $this->post($url, ['aksi' => 'tolak_bukti', 'alasan' => 'Nominal berbeda'])->assertSessionHasNoErrors();
    $this->get($tautan)->assertSee('Batas pembayaran telah lewat')->assertDontSee('Kirim bukti');
    $this->post($tautan, ['bukti' => UploadedFile::fake()->create('baru.pdf', 10, 'application/pdf')])->assertSessionHasErrors('bukti');
    KelolaPinjaman::batalkanKedaluwarsa();
    expect($p->fresh()->status)->toBe(Status::Batal)
        ->and(KelolaPinjaman::cek($this->aset, $this->tanggal, 'siang'))->toBeNull();
});

it('mengubah jadwal sewa hanya setelah penyewa mengonfirmasi tawaran yang berlaku', function () {
    $this->post('/sewa', ($this->data)())->assertSessionHasNoErrors();
    $p = Peminjaman::where('pemohon', 'Nama Privat')->firstOrFail();
    $panel = '/panel/peminjaman/'.$p->id;
    $tawaran = ['aksi' => 'tawarkan', 'tanggal' => $this->tanggal, 'sesi' => 'siang', 'alasan' => 'Persiapan ruangan'];
    $this->actingAs(User::role('keuangan')->firstOrFail())->post($panel, $tawaran)->assertForbidden();
    $admin = User::role('ketua_tim')->firstOrFail();
    $this->actingAs($admin)->post($panel, ['sesi' => 'pagi'] + $tawaran)->assertSessionHasErrors('status');
    $this->post($panel, $tawaran)->assertSessionHasNoErrors();
    $this->get('/panel/peminjaman?pilih='.$p->id)->assertOk()->assertSee('Menunggu jawaban pemohon')->assertDontSee('Verifikasi permohonan');
    $this->post($panel, ['aksi' => 'verifikasi'])->assertSessionHasErrors('status');
    $this->get(KelolaPinjaman::tautan($p))->assertOk()->assertSee('Persiapan ruangan')->assertSee('13:00–16:00 WITA');
    $jawaban = ['tawaran_id' => $p->fresh()->tawaran['id'], 'jawaban' => 'terima'];
    $url = route('permohonan.jadwal', ['kode' => $p->kode]);
    $this->post($url, $jawaban)->assertForbidden();
    auth()->logout();
    $url .= '?akses='.KelolaPinjaman::akses($p->kode);
    $this->post($url, $jawaban)->assertRedirect(KelolaPinjaman::tautan($p))->assertSessionHasNoErrors();
    $this->post($url, $jawaban)->assertSessionHasErrors('status');
    expect($p->refresh()->status)->toBe(Status::Diajukan)
        ->and($p->tawaran)->toBeNull()
        ->and(KelolaPinjaman::cek($this->aset, $this->tanggal, 'pagi'))->toBeNull()
        ->and(KelolaPinjaman::cek($this->aset, $this->tanggal, 'siang'))->toContain($p->kode);
    $this->actingAs($admin)->post($panel, ['aksi' => 'verifikasi'])->assertSessionHasNoErrors();
    expect($p->fresh()->status)->toBe(Status::Diverifikasi);
});

it('melindungi jadwal asal jika tawaran diganti, bentrok atau ditolak pegawai', function () {
    $pegawai = User::role('pegawai')->firstOrFail();
    $this->actingAs($pegawai)->post('/pinjam', ($this->data)())->assertSessionHasNoErrors();
    $p = Peminjaman::where('pemohon_id', $pegawai->id)->firstOrFail();
    $panel = '/panel/peminjaman/'.$p->id;
    $url = route('permohonan.jadwal', ['kode' => $p->kode]);
    $tawaran = ['aksi' => 'tawarkan', 'tanggal' => $this->tanggal, 'sesi' => 'siang', 'alasan' => 'Perawatan rutin'];
    $admin = User::role('admin_layanan')->firstOrFail();
    $this->actingAs($admin)->post($panel, ['sesi' => 'seharian'] + $tawaran)->assertSessionHasNoErrors();
    $lama = $p->fresh()->tawaran['id'];
    $this->post($panel, $tawaran)->assertSessionHasNoErrors();
    $baru = $p->fresh()->tawaran['id'];
    $this->post($url, ['tawaran_id' => $baru, 'jawaban' => 'terima'])->assertForbidden();
    $this->actingAs($pegawai)->get('/pinjam')->assertOk()->assertSee('Konfirmasi jadwal');
    $this->post($url, ['tawaran_id' => $lama, 'jawaban' => 'terima'])->assertSessionHasErrors('status');
    $this->post('/sewa', ['sesi' => 'siang'] + ($this->data)())->assertSessionHasNoErrors();
    $this->post($url, ['tawaran_id' => $baru, 'jawaban' => 'terima'])->assertSessionHasErrors('status');
    $this->post($url, ['tawaran_id' => $baru, 'jawaban' => 'tolak'])->assertSessionHasNoErrors();
    expect($p->refresh()->status)->toBe(Status::Diajukan)
        ->and($p->tawaran)->toBeNull()
        ->and(KelolaPinjaman::cek($this->aset, $this->tanggal, 'pagi'))->toContain($p->kode);
    $this->actingAs($admin)->post($panel, $tawaran)->assertSessionHasErrors('status');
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
    $this->actingAs(User::role('admin_layanan')->firstOrFail());
    $this->get('/panel/aset')->assertOk();
    $this->get('/panel/peminjaman')->assertOk()->assertSee($p->kode)->assertSee('diperiksa Ketua Tim Umum');
    $this->post($url, ['aksi' => 'verifikasi'])->assertForbidden();
    $this->actingAs(User::role('ketua_tim')->firstOrFail());
    $this->post($url, ['aksi' => 'verifikasi'])->assertSessionHasNoErrors();
    $this->actingAs(User::role('admin_layanan')->firstOrFail())->post($url, ['aksi' => 'setujui'])->assertForbidden();
    $this->actingAs(User::role('ketua_tim')->firstOrFail());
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
    $this->actingAs(User::role('admin_layanan')->firstOrFail());
    $this->post($url, ['aksi' => 'tolak'])->assertSessionHasErrors('status');
    $this->post($url, ['aksi' => 'verifikasi'])->assertSessionDoesntHaveErrors();
    $this->actingAs(User::role('ketua_tim')->firstOrFail());
    $this->post($url, ['aksi' => 'setujui'])->assertSessionDoesntHaveErrors();
    $this->actingAs($pegawai)->get('/permohonan/'.$p->kode)->assertOk()->assertSee('Tunjukkan kode')->assertSee('Kode QR');
    $pindai = '/panel/peminjaman?kode='.$p->kode;
    $this->actingAs(User::role('keuangan')->firstOrFail())->get($pindai)->assertForbidden();
    $this->actingAs(User::role('admin_layanan')->firstOrFail());
    $this->get('/panel/peminjaman?kode='.substr($p->kode, 0, -1))->assertOk()
        ->assertSee('Kode tidak ditemukan')->assertDontSee('Serahkan aset');
    $this->get(strtolower($pindai))->assertOk()->assertSee($p->kode)->assertSee('Serahkan aset');
    expect($p->fresh()->status)->toBe(Status::Disetujui);
    $this->post($url, ['aksi' => 'pakai'])->assertSessionDoesntHaveErrors();
    $this->get($pindai)->assertOk()->assertSee('Catat pengembalian')->assertDontSee('Serahkan aset');
    $this->travelTo($p->selesai->addDay());
    $this->get(route('panel'))->assertOk()->assertSee('Belum kembali')->assertSee('/panel/peminjaman?q='.$p->kode);
    $this->actingAs($pegawai)->get(route('panel'))->assertOk()->assertSee('/permohonan/'.$p->kode);
    $this->actingAs(User::role('keuangan')->firstOrFail())->get(route('panel'))->assertOk()->assertDontSee($p->kode);
    $this->actingAs(User::role('admin_layanan')->firstOrFail());
    $this->post($url, ['aksi' => 'kembali', 'kondisi' => 'baik', 'foto' => UploadedFile::fake()->image('kondisi.jpg')])->assertSessionDoesntHaveErrors();
    expect($p->fresh()->status)->toBe(Status::Dikembalikan);
    $this->assertDatabaseHas('pengembalian', ['peminjaman_id' => $p->id, 'kondisi' => 'baik']);
    $this->get(route('panel'))->assertOk()->assertDontSee('Belum kembali');
    $this->get($pindai)->assertOk()->assertSee('Kode tidak ditemukan')->assertDontSee('Catat pengembalian');
});

it('memerlukan verifikasi keuangan sebelum sewa bisa digunakan', function () {
    $this->post('/sewa', ($this->data)())->assertSessionHasNoErrors();
    $p = Peminjaman::where('pemohon', 'Nama Privat')->firstOrFail();
    $url = '/panel/peminjaman/'.$p->id;
    $this->actingAs(User::role('super_admin')->firstOrFail());
    $this->post($url, ['aksi' => 'verifikasi'])->assertSessionDoesntHaveErrors();
    $this->post($url, ['aksi' => 'setujui'])->assertSessionDoesntHaveErrors();
    $this->post($url, ['aksi' => 'pakai'])->assertSessionHasErrors('status');
    $this->get('/panel/peminjaman?kode='.$p->kode)->assertOk()->assertSee('Kode tidak ditemukan')->assertDontSee('Serahkan aset');
    $this->post(KelolaPinjaman::tautan($p), ['bukti' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf')])->assertSessionDoesntHaveErrors();
    $this->actingAs(User::role('keuangan')->firstOrFail())->post($url, ['aksi' => 'bayar'])->assertSessionDoesntHaveErrors();
    expect($p->fresh()->tagihan->status)->toBe('terverifikasi');
    $this->actingAs(User::role('admin_layanan')->firstOrFail())->get('/panel/peminjaman?kode='.$p->kode)->assertOk()->assertSee('Serahkan aset');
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

it('membuka jadwal saat pemohon membatalkan dan menjaga tautan pribadi', function (): void {
    $this->post('/sewa', ($this->data)())->assertSessionHasNoErrors();
    $p = Peminjaman::where('pemohon', 'Nama Privat')->firstOrFail();
    $this->get(KelolaPinjaman::tautan($p))->assertSee('Batalkan permohonan');
    $this->post('/permohonan/'.$p->kode.'/batal')->assertForbidden();
    expect($p->fresh()->status)->toBe(Status::Diajukan);

    $this->post('/permohonan/'.$p->kode.'/batal?akses='.KelolaPinjaman::akses($p->kode))
        ->assertRedirect(KelolaPinjaman::tautan($p))->assertSessionHasNoErrors();

    expect($p->fresh()->status)->toBe(Status::Batal)
        ->and(KelolaPinjaman::cek($this->aset, $this->tanggal, 'pagi'))->toBeNull();
    $this->get(KelolaPinjaman::tautan($p))->assertSee('Dibatalkan pemohon.')->assertDontSee('Ya, batalkan');
});

it('menahan pembatalan sewa setelah bukti bayar dikirim', function (): void {
    $this->post('/sewa', ($this->data)())->assertSessionHasNoErrors();
    $p = Peminjaman::where('pemohon', 'Nama Privat')->firstOrFail();
    $this->actingAs(User::role('super_admin')->firstOrFail());
    foreach (['verifikasi', 'setujui'] as $aksi) {
        $this->post('/panel/peminjaman/'.$p->id, compact('aksi'))->assertSessionHasNoErrors();
    }
    $this->post(KelolaPinjaman::tautan($p), ['bukti' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();

    $this->post('/permohonan/'.$p->kode.'/batal?akses='.KelolaPinjaman::akses($p->kode))->assertSessionHasErrors('status');
    $this->post('/panel/peminjaman/'.$p->id, ['aksi' => 'batalkan', 'alasan' => 'Ruang diperbaiki'])->assertSessionHasErrors('status');

    expect($p->fresh()->status)->toBe(Status::Disetujui);
    $this->get('/panel/peminjaman?q='.$p->kode)->assertOk()->assertDontSee('Alasan pembatalan');
});

it('mewajibkan alasan saat petugas aset membatalkan peminjaman yang disetujui', function (): void {
    $this->actingAs(User::role('super_admin')->firstOrFail())->post('/pinjam', ($this->data)())->assertSessionHasNoErrors();
    $p = Peminjaman::firstOrFail();
    $url = '/panel/peminjaman/'.$p->id;
    foreach (['verifikasi', 'setujui'] as $aksi) {
        $this->post($url, compact('aksi'))->assertSessionHasNoErrors();
    }
    $batal = ['aksi' => 'batalkan', 'alasan' => 'Ruang diperbaiki'];
    $this->actingAs(User::role('keuangan')->firstOrFail())->post($url, $batal)->assertForbidden();
    $this->actingAs(User::role('admin_layanan')->firstOrFail())->post($url, ['aksi' => 'batalkan'])->assertSessionHasErrors('status');
    $this->get('/panel/peminjaman?q='.$p->kode)->assertSee('Alasan pembatalan');

    $this->post($url, $batal)->assertSessionHasNoErrors();

    expect($p->fresh())->status->toBe(Status::Batal)->alasan->toBe('Ruang diperbaiki')
        ->and(KelolaPinjaman::cek($this->aset, $this->tanggal, 'pagi'))->toBeNull();
});

it('membagi daftar permintaan per halaman dan tetap membuka permintaan yang dipilih', function (): void {
    foreach (range(1, 27) as $i) {
        $mulai = now()->addDays($i);
        $item[$i] = Peminjaman::create(['kode' => 'PJ-UJI-'.$i, 'aset_id' => $this->aset->id, 'jenis' => 'pinjam', 'pemohon' => 'Pemohon '.$i,
            'instansi' => 'HIMA', 'keperluan' => 'Rapat', 'jumlah_peserta' => 5, 'mulai' => $mulai, 'selesai' => $mulai->copy()->addHours(2),
            'status' => Status::Diajukan, 'akses_hash' => hash('sha256', (string) $i)]);
    }
    $this->actingAs(User::role('admin_layanan')->firstOrFail());

    $this->get('/panel/peminjaman?pilih='.$item[1]->id)->assertOk()->assertSee('Menunggu 27')
        ->assertViewHas('daftar', fn ($daftar): bool => $daftar->count() === 25)
        ->assertViewHas('p', fn (Peminjaman $p): bool => $p->is($item[1]));
    $this->get('/panel/peminjaman?tab=Menunggu&page=2')->assertOk()->assertSee('Pemohon 2')->assertViewHas('daftar', fn ($daftar): bool => $daftar->count() === 2);
});

it('menyaring katalog dan menampilkan riwayat kondisi aset', function (): void {
    $p = Peminjaman::create(['kode' => 'PJ-RIWAYAT', 'aset_id' => $this->aset->id, 'jenis' => 'pinjam', 'pemohon' => 'Pemakai Lama', 'instansi' => 'HIMA', 'keperluan' => 'Rapat',
        'jumlah_peserta' => 5, 'mulai' => now()->subDays(3), 'selesai' => now()->subDays(3)->addHours(2), 'status' => Status::Dikembalikan, 'akses_hash' => hash('sha256', 'r')]);
    DB::table('pengembalian')->insert(['peminjaman_id' => $p->id, 'kondisi' => 'rusak', 'catatan' => 'Kursi patah', 'dikembalikan_pada' => now()]);
    $this->actingAs(User::role('admin_layanan')->firstOrFail());
    $this->get('/panel/aset?q=AULA&id='.$this->aset->id)->assertOk()->assertSee('Pemakai Lama')->assertSee('Kursi patah');
    $this->get('/panel/aset?jenis=kendaraan')->assertOk()->assertViewHas('daftar', fn ($daftar): bool => $daftar->every('jenis', 'kendaraan'));
});

it('meneruskan sewa ruangan kampus ke ketua tim yang menetapkan tarifnya', function (): void {
    $kelas = Aset::where('kode', 'KELAS')->firstOrFail();
    $this->get('/sewa')->assertOk()->assertSeeInOrder(['Lab CBT', 'Ruang Bunaken', 'Ruang Siladen', 'Ruang Lihaga', 'Kelas'])->assertSee('Tarif ditetapkan Ketua Tim Umum');
    $this->post('/sewa', ['aset_id' => $kelas->id, 'jumlah_peserta' => ''] + ($this->data)())->assertSessionHasErrors('jumlah_peserta');
    $this->post('/sewa', ['aset_id' => $kelas->id, 'jumlah_peserta' => 45] + ($this->data)())->assertSessionHasNoErrors();
    $p = Peminjaman::sole();
    $this->get(KelolaPinjaman::tautan($p))->assertOk()->assertSee('ditangani Ketua Tim Umum')->assertSee('Butuh kapasitas 45 orang');
    $pegawai = User::role('pegawai')->firstOrFail();
    $this->actingAs($pegawai)->post('/pinjam', ($this->data)())->assertSessionHasNoErrors();
    $internal = Peminjaman::where('jenis', 'pinjam')->sole();

    $url = '/panel/peminjaman/'.$p->id;
    $this->actingAs(User::role('ketua_tim')->firstOrFail())->get('/panel/peminjaman?pilih='.$p->id)->assertOk()
        ->assertSee($p->kode)->assertSee($internal->kode)->assertSee('Dasar penetapan');
    $this->get('/panel')->assertOk();
    $this->get('/panel/aset')->assertForbidden();
    $this->post('/panel/peminjaman/'.$internal->id, ['aksi' => 'verifikasi'])->assertForbidden();
    $this->post($url, ['aksi' => 'verifikasi'])->assertSessionHasErrors('status');
    expect($p->fresh()->status)->toBe(Status::Diajukan);
    $this->post($url, ['aksi' => 'verifikasi', 'harga' => 300000, 'satuan' => 'hari', 'dasar_penetapan' => 'SK uji'])->assertSessionHasNoErrors();

    expect($p->fresh()->status)->toBe(Status::Diverifikasi)->and((int) $kelas->tarif->harga)->toBe(300000);
    $this->actingAs(User::role('ketua_tim')->firstOrFail())->post($url, ['aksi' => 'setujui'])->assertSessionHasNoErrors();
    expect((int) $p->tagihan->jumlah)->toBe(300000);
});

it('membatasi persetujuan hanya pada jenis aset yang sudah ditugaskan', function (): void {
    [$satu, $dua] = [User::role('ketua_tim')->firstOrFail(), User::role('pimpinan')->firstOrFail()->syncRoles('ketua_tim')];
    expect(KelolaPinjaman::jenisDisetujui($satu))->toBe(Aset::JENIS)->and(KelolaPinjaman::jenisDisetujui($dua))->toBe(Aset::JENIS);

    $this->actingAs(User::role('super_admin')->firstOrFail())->post('/panel/aset', ['penugasan' => 1, 'ruangan' => [$satu->id]])->assertSessionHasNoErrors();

    expect(KelolaPinjaman::jenisDisetujui($satu))->toContain('ruangan')
        ->and(KelolaPinjaman::jenisDisetujui($dua))->not->toContain('ruangan')->toContain('kendaraan')
        ->and(KelolaPinjaman::jenisDisetujui(User::role('admin_layanan')->firstOrFail()))->toBe([]);
});

it('menjaga data ruangan dan PIN pos saat data kampus dipasang ulang', function (): void {
    Aset::where('kode', 'CBT')->update(['kapasitas' => 40]);
    DB::table('pos_jaga')->where('nama', 'Kampus Perkamil')->update(['pin_hash' => 'tersimpan']);

    $this->seed(KampusSeeder::class);

    expect(Aset::where('kode', 'CBT')->sole()->kapasitas)->toBe(40)
        ->and(DB::table('pos_jaga')->where('nama', 'like', 'Kampus%')->count())->toBe(3)
        ->and(DB::table('pos_jaga')->where('nama', 'Kampus Perkamil')->value('pin_hash'))->toBe('tersimpan');
});
