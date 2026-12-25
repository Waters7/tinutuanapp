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
