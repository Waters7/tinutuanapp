<?php

use App\Domain\Kunjungan\Janji;
use App\Domain\Kunjungan\Layanan;
use App\Domain\Paket\Paket;
use App\Domain\Surat\SuratMasuk;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed();
    $this->travelTo(CarbonImmutable::parse('2027-01-11 08:30', 'Asia/Makassar'));
    $this->janji = function (string $nama, string $jadwal, string $status = 'disetujui'): int {
        $kode = Janji::buat(['nama' => $nama, 'kategori' => 'mitra', 'no_wa' => '081234567890', 'keperluan' => 'Rapat', 'instansi' => 'PT Uji', 'jadwal_usulan' => $jadwal, 'tujuan_lain' => 'Direktur']);
        DB::table('booking')->where('kode', $kode)->update(['status' => $status, 'jadwal_final' => $status === 'menunggu' ? null : DB::raw('jadwal_usulan')]);

        return DB::table('booking')->where('kode', $kode)->value('id');
    };
    $this->actingAs(User::role('resepsionis')->firstOrFail());
});

it('menjadi halaman pertama resepsionis dan tertutup bagi peran lain', function (): void {
    ($this->janji)('Ferry Wenas', '2027-01-11T09:00');
    ($this->janji)('Nita Rompas', '2027-01-12T09:00');

    $this->get('/panel')->assertOk()->assertSee('Cari tamu, nomor antrian, paket, surat atau pegawai')->assertSee('Ferry Wenas')->assertDontSee('Nita Rompas');
    $this->get(route('informasi'))->assertOk();
    foreach (['security', 'admin_layanan'] as $peran) {
        $this->actingAs(User::role($peran)->firstOrFail())->get(route('informasi'))->assertForbidden();
    }
});

it('menemukan tamu, antrian, paket, surat dan pegawai dari satu kotak pencarian', function (): void {
    ($this->janji)('Rina Sumual', '2027-01-13T09:00');
    Layanan::kunjungi(['nama' => 'Rina Tamu Loket', 'kategori' => 'tamu', 'keperluan' => 'Legalisir', 'jenis_layanan_id' => 1]);
    Paket::create(['kode' => 'PKT-900', 'nama_penerima' => 'Rina Paket', 'no_hp' => '081277770000', 'foto_path' => 'paket/rina.jpg', 'status' => 'belum_diambil', 'tiba_pada' => now()]);
    SuratMasuk::create(['nomor_agenda' => 'SM-900', 'nomor_surat' => '9/RINA/2027', 'asal' => 'Dinas Rina', 'perihal' => 'Undangan', 'kepada' => 'Direktur', 'tanggal_surat' => '2027-01-10', 'tanggal_terima' => '2027-01-11']);
    $pegawai = User::role('pegawai')->firstOrFail()->pegawai;

    $this->get('/panel?cari=rina')->assertOk()->assertSee('Rina Sumual')->assertSee('Rina Tamu Loket')->assertSee('Rina Paket')->assertSee('Dinas Rina');
    $this->get('/panel?cari=L-001')->assertOk()->assertSee('Rina Tamu Loket')->assertDontSee('Rina Paket');
    $this->get('/panel?cari='.urlencode('+62 812-7777'))->assertOk()->assertSee('Rina Paket')->assertDontSee('Rina Tamu Loket');
    $this->get('/panel?cari='.urlencode($pegawai->nama))->assertOk()->assertSee($pegawai->jabatan);
    $this->get('/panel?cari=tidakadanama')->assertOk()->assertSee('tidakadanama')->assertDontSee('Rina');
});

it('mencatat kedatangan tamu yang jadwalnya hari ini satu kali saja', function (): void {
    $hariIni = ($this->janji)('Ferry Wenas', '2027-01-11T09:00');
    $menunggu = ($this->janji)('Tamu Menunggu', '2027-01-11T10:00', 'menunggu');
    $besok = ($this->janji)('Nita Rompas', '2027-01-12T09:00');

    $this->from('/panel')->post(route('informasi.datang', $hariIni))->assertSessionHasNoErrors()->assertRedirect('/panel');
    foreach ([$hariIni, $menunggu, $besok] as $id) {
        $this->post(route('informasi.datang', $id))->assertSessionHasErrors('kode');
    }

    $this->assertDatabaseCount('kunjungan', 1);
    $this->get('/panel')->assertOk()->assertSee('Sudah datang');
});
