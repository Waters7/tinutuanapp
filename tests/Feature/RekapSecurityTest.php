<?php

use App\Domain\Keamanan\Laporan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed();
    $this->travelTo('2027-01-13 04:00:00');
    $this->lapor = fn (string $waktu, array $isi = []): Laporan => Laporan::create($isi + [
        'pos_jaga_id' => 1, 'nama_petugas' => 'Penjaga', 'kategori' => 'fasilitas', 'tingkat' => 'ringan', 'lokasi' => 'Gedung A',
        'waktu_kejadian' => $waktu, 'kronologi' => 'Lampu padam', 'ip_hash' => 'x', 'status' => 'baru',
    ]);
    $this->actingAs(User::role('kepala_keamanan')->firstOrFail());
});

it('merangkum laporan security per minggu dan per bulan menurut waktu WITA', function (): void {
    ($this->lapor)('2027-01-10 15:59:00', ['lokasi' => 'Minggu lalu']);
    ($this->lapor)('2027-01-10 16:00:00', ['lokasi' => 'Senin dini hari', 'tingkat' => 'berat']);
    ($this->lapor)('2027-01-12 15:00:00', ['lokasi' => 'Gerbang', 'kategori' => 'jaga_malam', 'status' => 'selesai', 'ada_tamu' => true,
        'tamu' => [['nama' => 'A', 'asal' => 'B', 'identitas' => true], ['nama' => 'C', 'asal' => 'D', 'identitas' => false]]]);
    ($this->lapor)('2026-12-31 15:59:00', ['lokasi' => 'Bulan lalu']);

    $this->get('/panel/rekap-security')->assertOk()->assertSee('11 Januari sampai 17 Januari 2027')->assertSee('Senin dini hari')->assertDontSee('Minggu lalu')
        ->assertViewHas('jumlahLalu', 1)->assertViewHas('belumSelesai', 1)->assertViewHas('berikut', null)
        ->assertViewHas('perPos', fn ($pos): bool => $pos->firstWhere('jumlah', 2) == ['nama' => DB::table('pos_jaga')->value('nama'), 'jumlah' => 2, 'berat' => 1, 'jaga_malam' => 1, 'tamu' => 2, 'belum' => 1]);
    $this->get('/panel/rekap-security?periode=bulan')->assertOk()->assertSee('Januari 2027')->assertSee('Minggu lalu')->assertDontSee('Bulan lalu')
        ->assertViewHas('laporan', fn ($laporan): bool => $laporan->count() === 3);
    $this->get('/panel/rekap-security?periode=bulan&tanggal=2026-12-15')->assertOk()->assertSee('Bulan lalu')->assertSee('Bulan berikutnya');
    $this->get('/panel/security')->assertOk()->assertSee(route('security.rekap'));
});

it('mencetak laporan security sebagai PDF dan menolak petugas biasa', function (): void {
    ($this->lapor)('2027-01-12 15:00:00');
    $pdf = $this->get('/panel/rekap-security/laporan.pdf?periode=bulan')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($pdf->getContent())->toStartWith('%PDF');

    $this->actingAs(User::role('security')->firstOrFail())->get('/panel/rekap-security/laporan.pdf')->assertForbidden();
});
