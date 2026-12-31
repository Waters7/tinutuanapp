<?php

use App\Domain\Kunjungan\Janji;
use App\Domain\Kunjungan\Layanan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed();
    $this->travelTo(CarbonImmutable::parse('2027-01-11 08:30', 'Asia/Makassar'));
    $this->janji = function (string $nama, string $jadwal, array $tujuan, string $status = 'disetujui'): string {
        $kode = Janji::buat(['nama' => $nama, 'kategori' => 'mitra', 'no_wa' => '081234567890', 'keperluan' => 'Rapat tertutup', 'instansi' => 'PT Uji', 'jadwal_usulan' => $jadwal] + $tujuan);
        DB::table('booking')->where('kode', $kode)->update(['status' => $status, 'jadwal_final' => $status === 'menunggu' ? null : DB::raw('jadwal_usulan')]);

        return $kode;
    };
});

it('menampilkan jadwal bertemu orang atau unit yang disetujui tanpa membuka data pribadi tamu', function (): void {
    $kode = ($this->janji)('dr. Rina Maria Sumual, M.Kes', '2027-01-11T10:00', ['tujuan_lain' => 'Direktur']);
    ($this->janji)('Tamu Menunggu', '2027-01-11T10:30', ['tujuan_lain' => 'Direktur'], 'menunggu');
    ($this->janji)('Tamu Loket', '2027-01-11T10:30', ['jenis_layanan_id' => 1]);

    $this->getJson('/display/status')->assertOk()->assertJsonCount(1, 'janji')
        ->assertJsonPath('janji.0', ['tanggal' => null, 'jam' => '10.00', 'nama' => 'dr. Rina M. S.', 'tujuan' => 'Direktur', 'keadaan' => 'disetujui'])
        ->assertDontSee($kode)->assertDontSee('081234567890')->assertDontSee('Rapat tertutup');

    daftarkanKiosk();
    $this->getJson('/display/status')->assertJsonPath('janji.0.nama', 'dr. Rina Maria Sumual, M.Kes');
});

it('menandai tamu yang ditunggu dan sudah datang, lalu beralih ke hari berikutnya', function (): void {
    $kode = ($this->janji)('Yanto', '2027-01-11T09:00', ['tujuan_lain' => 'Unit Bisnis']);
    ($this->janji)('Nita', '2027-01-12T09:00', ['tujuan_lain' => 'Jurusan Keperawatan']);
    $this->travelTo(CarbonImmutable::parse('2027-01-11 09:05', 'Asia/Makassar'));
    $this->getJson('/display/status')->assertJsonCount(1, 'janji')->assertJsonPath('janji.0.keadaan', 'ditunggu');

    Janji::hadir($kode);
    $this->getJson('/display/status')->assertJsonPath('janji.0.keadaan', 'datang');

    $this->travelTo(CarbonImmutable::parse('2027-01-11 10:30', 'Asia/Makassar'));
    $this->getJson('/display/status')->assertJsonCount(1, 'janji')->assertJsonPath('janji.0.nama', 'Nita')->assertJsonPath('janji.0.tanggal', 'Sel, 12 Jan');
});

it('hanya memberi nomor antrian kepada pengunjung layanan loket', function (): void {
    daftarkanKiosk();
    $data = ['nama' => 'Tamu Uji', 'kategori' => 'tamu', 'keperluan' => 'Koordinasi', 'tujuan_lain' => 'Wakil Direktur I'];
    $this->post('/kiosk/kunjungan', $data + ['jenis_layanan_id' => 1])->assertSessionHasErrors('tujuan_lain');

    $this->post('/kiosk/kunjungan', $data)->assertSessionHasNoErrors();

    $kode = DB::table('kunjungan')->value('kode');
    $this->get('/kiosk/kunjungan/'.$kode)->assertOk()->assertSee('Wakil Direktur I')->assertSee('Tidak perlu nomor antrian')->assertDontSee('Cek posisi antrian');
    $this->assertDatabaseCount('antrian', 0);
});

it('menampilkan kunjungan yang disetujui di buku tamu tanpa kode dan nomor telepon', function (): void {
    $this->get(route('kiosk.disetujui'))->assertForbidden();
    daftarkanKiosk();
    $kode = ($this->janji)('Ferry Wenas', '2027-01-11T10:00', ['tujuan_lain' => 'Direktur']);
    ($this->janji)('Tamu Loket', '2027-01-11T10:30', ['jenis_layanan_id' => 1]);
    ($this->janji)('Tamu Esok', '2027-01-12T10:00', ['tujuan_lain' => 'Direktur']);
    ($this->janji)('Tamu Menunggu', '2027-01-11T11:00', ['tujuan_lain' => 'Direktur'], 'menunggu');

    $this->get(route('kiosk.disetujui'))->assertOk()->assertSeeInOrder(['Ferry Wenas', 'Tamu Loket'])
        ->assertDontSee('Tamu Esok')->assertDontSee('Tamu Menunggu')->assertDontSee($kode)->assertDontSee('081234567890');
    $this->get(route('kiosk.disetujui', ['waktu' => 'mendatang']))->assertOk()->assertSee('Tamu Esok')->assertDontSee('Ferry Wenas');
});

it('merangkum semua modul pada dasbor sesuai peran', function (): void {
    ($this->janji)('Ferry Wenas', '2027-01-11T10:00', ['tujuan_lain' => 'Direktur']);
    $kunjungan = Layanan::kunjungi(['nama' => 'Tamu', 'kategori' => 'tamu', 'keperluan' => 'Rapat', 'tujuan_lain' => 'Direktur']);
    DB::table('survei_kepuasan')->insert(['kunjungan_id' => $kunjungan->id, 'nilai' => 4, 'created_at' => now(), 'updated_at' => now()]);

    $this->actingAs(User::role('super_admin')->firstOrFail())->get(route('panel'))->assertOk()
        ->assertSeeInOrder(['<!doctype html>', '<main', 'Dasbor hari ini', '</main>'], false)->assertSeeInOrder(['Nilai survei hari ini', '4,0 / 5', '1 penilaian', 'Paket belum diambil'])
        ->assertSee('Ferry Wenas')->assertSee('0 dari 1 tamu yang disetujui sudah datang.')->assertSee('Petugas jaga sekarang')->assertSee('Data dari aplikasi lain');
    $this->actingAs(User::role('security')->firstOrFail())->get(route('panel'))->assertOk()
        ->assertSee('Petugas di pos ini')->assertSee('Paket belum diambil')->assertDontSee('Ferry Wenas')->assertDontSee('Data dari aplikasi lain');
    $this->actingAs(User::role('pimpinan')->firstOrFail())->get(route('panel'))->assertOk()
        ->assertSee('Kurang dari lima penilaian')->assertDontSee('4,0 / 5')->assertDontSee('Ferry Wenas');
});
