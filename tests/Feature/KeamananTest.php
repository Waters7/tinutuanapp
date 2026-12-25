<?php

use App\Domain\Keamanan\Laporan;
use App\Domain\Keamanan\PeringatanKejadian;
use App\Domain\Master\Notifikasi;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed();
    $this->freezeTime();
    config(['mail.default' => 'array']);
    $this->laporkan = function (string $tingkat): Laporan {
        $this->post(route('lapor.pin'), ['pos_jaga_id' => DB::table('pos_jaga')->value('id'), 'pin' => '1234'])->assertRedirect('/lapor');
        $this->post(route('lapor.baru'), [
            'petugas_id' => DB::table('pegawai')->where('is_security', true)->value('id'),
            'kategori' => 'keamanan', 'tingkat' => $tingkat,
            'waktu_kejadian' => now('Asia/Makassar')->subHour()->format('Y-m-d\TH:i'),
            'foto' => [UploadedFile::fake()->image('laporan.jpg')], 'lokasi' => 'Posisi '.$tingkat,
            'kronologi' => 'Kronologi rahasia', 'pihak_terlibat' => 'Saksi pribadi',
        ])->assertSessionHasNoErrors()->assertRedirect('/lapor');

        return Laporan::latest('id')->firstOrFail();
    };
});

it('memberi tahu kepala aktif hanya untuk kejadian berat tanpa menyertakan data pelapor atau foto', function () {
    Storage::fake('local');
    $kepala = User::role('kepala_keamanan')->firstOrFail();
    User::factory()->create(['aktif' => false])->assignRole('kepala_keamanan');
    $ringan = ($this->laporkan)('ringan');
    $berat = ($this->laporkan)('berat');
    $pesan = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
    $tautan = route('lapor.panel', ['laporan' => $berat->id]);
    expect($pesan->getTo()[0]->getAddress())->toBe($kepala->email)
        ->and($pesan->getHtmlBody())->toContain($tautan)->not->toContain('Kronologi rahasia', 'Saksi pribadi', $berat->nama_petugas)
        ->and($pesan->getAttachments())->toBeEmpty();
    $this->assertDatabaseHas('notifikasi', ['terkait_id' => $berat->id, 'tujuan' => $kepala->email, 'status' => 'simulasi']);
    $this->get($tautan)->assertRedirect();
    $this->actingAs($kepala)->get($tautan)->assertOk()->assertSee($berat->lokasi)->assertDontSee($ringan->lokasi);
    $this->get(route('lapor.pdf', $ringan))->assertNotFound();
    $this->get(route('panel'))->assertOk()->assertSee('1 kejadian berat')->assertSee($tautan)
        ->assertSee('Draf berita acara siap')->assertDontSee('Kronologi rahasia')->assertDontSee('Saksi pribadi');
    $prioritas = route('lapor.panel', ['status' => 'baru', 'berat' => 1]);
    $this->get($prioritas)->assertOk()->assertSee($berat->lokasi)->assertDontSee($ringan->lokasi);
    $this->post(route('lapor.tindak', $berat->id), ['status' => 'baru', 'catatan' => 'Petugas sudah di lokasi'])->assertRedirect();
    $this->get($prioritas)->assertDontSee($berat->lokasi);
    $this->get(route('panel'))->assertOk()->assertDontSee($berat->lokasi)->assertSee($ringan->lokasi);
    $this->get(route('lapor.panel', ['status' => 'ditindaklanjuti']))->assertSee('Tindak lanjut · '.$kepala->name)->assertSee('Petugas sudah di lokasi');
});

it('membatalkan peringatan yang masih di antrean setelah peran kepala dicabut', function () {
    Storage::fake('local');
    $kepala = User::role('kepala_keamanan')->firstOrFail();
    config(['queue.default' => 'database']);
    $item = ($this->laporkan)('berat');
    $catatan = Notifikasi::where('terkait_id', $item->id)->where('tujuan', $kepala->email)->firstOrFail();
    expect($catatan->status)->toBe('menunggu');
    $kepala->removeRole('kepala_keamanan');
    $kepala->notifyNow(new PeringatanKejadian($catatan));
    expect($catatan->fresh()->status)->toBe('batal')
        ->and(Mail::mailer('array')->getSymfonyTransport()->messages())->toBeEmpty();
});

it('membatasi cetak berita acara dan membuka PDF tersimpan tanpa mengubah draf', function () {
    Storage::fake('local');
    $item = ($this->laporkan)('berat');
    $pdf = route('lapor.pdf', $item);
    $draf = route('lapor.draf', $item);
    $isi = 'Kronologi yang telah dikoreksi kepala keamanan.';
    $this->get($pdf)->assertRedirect();
    $this->actingAs(User::role('pegawai')->firstOrFail())->get($pdf)->assertForbidden();
    $this->post($draf, ['isi' => $isi])->assertForbidden();
    $this->actingAs(User::role('kepala_keamanan')->firstOrFail())->get($pdf)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->post($draf, ['isi' => ''])->assertSessionHasErrors('isi');
    $cetak = $this->post($draf, ['isi' => $isi])->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $tersimpan = $this->get($pdf)->assertOk()->streamedContent();
    expect($tersimpan)->toStartWith('%PDF-')->toBe($cetak->getContent())
        ->and($item->berita->isi)->toBe($isi);
    Storage::disk('local')->delete($item->berita->file_pdf_path);
    $this->get($pdf)->assertNotFound();
});

it('mencatat jaga malam beserta tamu eksternal di pos kampus setelah PIN diisi', function (): void {
    Storage::fake('local');
    $pos = DB::table('pos_jaga')->where('nama', 'Kampus Parigi 7')->value('id');
    $this->get('/lapor')->assertOk()->assertSee('Kampus Malalayang')->assertSee('Kampus Perkamil');
    $this->post('/lapor/pin', ['pos_jaga_id' => $pos, 'pin' => '1234'])->assertSessionHasErrors(['pin' => 'PIN Kampus Parigi 7 belum diisi. Minta super admin mengisinya di Pengaturan, bagian Pos jaga.']);
    $this->actingAs(User::role('super_admin')->firstOrFail())->post('/panel/pengaturan/pos', ['id' => $pos, 'nama' => 'Kampus Parigi 7', 'pin' => '7731', 'aktif' => 1])->assertSessionHasNoErrors();
    auth()->logout();
    $this->post('/lapor/pin', ['pos_jaga_id' => $pos, 'pin' => '7731'])->assertSessionHasNoErrors();
    $this->get('/lapor')->assertOk()->assertSee('Apakah ada tamu atau orang eksternal yang datang?');
    $data = ['petugas_id' => DB::table('pegawai')->where('is_security', true)->value('id'), 'kategori' => 'jaga_malam', 'tingkat' => 'ringan',
        'waktu_kejadian' => now('Asia/Makassar')->subHour()->format('Y-m-d\TH:i'), 'lokasi' => 'Gerbang', 'kronologi' => 'Aman'];
    $tamu = [['nama' => 'Budi', 'asal' => 'Tomohon', 'identitas' => '1'], ['nama' => 'Sari', 'asal' => 'Bitung', 'identitas' => '0']];

    $this->post('/lapor', $data)->assertSessionHasErrors('ada_tamu');
    $this->post('/lapor', $data + ['ada_tamu' => '1', 'tamu' => [['nama' => 'Budi', 'asal' => '', 'identitas' => '1']]])->assertSessionHasErrors('tamu.0.asal');
    $this->post('/lapor', ['kategori' => 'keamanan'] + $data)->assertSessionHasErrors('foto')->assertSessionDoesntHaveErrors('ada_tamu');
    $this->post('/lapor', $data + ['ada_tamu' => '1', 'tamu' => $tamu])->assertSessionHasNoErrors();

    $ringkas = 'Budi dari Tomohon (identitas sudah dicek); Sari dari Bitung (identitas belum dicek)';
    expect(Laporan::sole()->ringkasanTamu())->toBe($ringkas);
    $this->post('/lapor/pin', ['pos_jaga_id' => $pos, 'pin' => '7731']);
    $this->post('/lapor', $data + ['ada_tamu' => '0', 'tamu' => $tamu])->assertSessionHasNoErrors();
    expect(Laporan::latest('id')->first())->tamu->toBeNull()->ringkasanTamu()->toBe('Tidak ada tamu');
    $this->actingAs(User::role('kepala_keamanan')->firstOrFail())->get('/panel/laporan-kejadian?kategori=jaga_malam')->assertOk()
        ->assertSee('Jaga malam di Gerbang')->assertSee($ringkas)->assertSee('Tidak ada tamu');
});
