<?php

use App\Domain\Kalender\Agenda;
use App\Domain\Kunjungan\Janji;
use App\Domain\Kunjungan\Layanan;
use App\Domain\Master\Pegawai;
use App\Domain\Paket\Paket;
use App\Domain\Surat\SuratMasuk;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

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

    $this->get('/panel')->assertOk()->assertSee('Cari tamu, nomor antrian, paket, surat, pegawai atau NIM')->assertSee('Ferry Wenas')->assertDontSee('Nita Rompas');
    $this->get(route('informasi'))->assertOk();
    foreach (['security', 'admin_layanan'] as $peran) {
        $this->actingAs(User::role($peran)->firstOrFail())->get(route('informasi'))->assertForbidden();
        $this->get(route('informasi.pegawai'))->assertForbidden();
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

it('memeriksa NIM mahasiswa dan lulusan dari kotak pencarian', function (array $alumni, array $terlihat): void {
    DB::table('mahasiswa_alumni')->insert($alumni + ['nim' => '711430126901', 'nama' => 'Orang Contoh', 'prodi_kode' => 'D3GZ', 'status' => 'lulus', 'tahun_lulus' => null, 'tahap_ijazah' => null]);

    $this->get('/panel?cari='.urlencode('7114 3012 6901'))->assertOk()->assertSeeInOrder(['Orang Contoh', 'D-III Gizi', 'NIM 711430126901', ...$terlihat]);
    $this->get('/panel?cari=711430126902')->assertOk()->assertSee('NIM ini belum ditemukan')->assertDontSee('Orang Contoh');
})->with([
    'ijazah siap diambil' => [['tahun_lulus' => 2026, 'tahap_ijazah' => 'siap_diambil'], ['Lulus 2026', 'Ijazah siap diambil']],
    'ijazah masih diproses' => [['tahun_lulus' => 2026, 'tahap_ijazah' => 'proses'], ['Lulus 2026', 'Ijazah masih diproses']],
    'mahasiswa aktif' => [['status' => 'aktif'], ['Mahasiswa aktif']],
]);

it('tidak mengirim nomor HP yang dicari ke PANADA dan BRUDEL', function (): void {
    config(['tinutuan.panada' => 'https://panada.test', 'tinutuan.token' => 'uji', 'tinutuan.brudel' => ['url' => 'https://brudel.test', 'token' => 'uji']]);
    Http::fake(['*' => Http::response([], 404)]);

    foreach (['081277770000', '6281277770000', '+62 812 7777 0000', '1234'] as $cari) {
        $this->get('/panel?cari='.urlencode($cari))->assertOk();
    }
    Http::assertNothingSent();
    $this->get('/panel?cari=711430126901')->assertOk();

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $r): bool => str_ends_with($r->url(), '/711430126901'));
});

it('memisahkan jadwal penerimaan mahasiswa dari agenda kampus', function (): void {
    $buat = fn (string $judul, string $jenis, string $mulai, string $selesai) => Agenda::create(compact('judul', 'jenis', 'mulai', 'selesai'));
    $buat('Verifikasi dokumen, SPMB Lama 2026/2027', 'spmb', '2026-12-07', '2026-12-11');
    $buat('Pendaftaran, SPMB Prestasi 2027/2028', 'spmb', '2027-01-08', '2027-02-06');
    $buat('Pengumuman akhir, SPMB Prestasi 2027/2028', 'spmb', '2027-03-30', '2027-03-30');
    $buat('Pelaksanaan tes CBT, SPMB Bersama 2027/2028', 'spmb', '2027-01-20', '2027-01-29');
    $buat('Pengumuman akhir, SPMB Bersama 2027/2028', 'spmb', '2027-02-01', '2027-02-01');
    $buat('Wisuda Contoh', 'wisuda', '2027-06-10', '2027-06-10');

    $this->get('/panel')->assertOk()->assertSee('Wisuda Contoh')->assertDontSee('SPMB Lama')
        ->assertSeeInOrder(['Penerimaan mahasiswa baru', 'SPMB Prestasi 2027/2028', 'Pendaftaran, 8 Januari–6 Februari', 'Sedang berjalan', 'SPMB Bersama 2027/2028', 'Pelaksanaan tes CBT, 20–29 Januari', '9 hari lagi', 'Agenda kampus', 'Wisuda Contoh']);
});

it('menampilkan pimpinan tiap unit lebih dulu dan semua pegawai menurut unitnya', function (): void {
    $gizi = DB::table('unit_kerja')->where('kode', 'GZ')->value('id');
    foreach (['Ketua Jurusan Gizi' => 'Ani Ketua', 'Dosen Lektor (JFT)' => 'Aan Dosen', 'Kepala Prodi DIII Gizi' => 'Budi Kaprodi'] as $jabatan => $nama) {
        Pegawai::create(['nip' => crc32($nama), 'nama' => $nama, 'jabatan' => $jabatan, 'unit_kerja_id' => $gizi]);
    }
    Pegawai::create(['nip' => '9', 'nama' => 'Sudah Pensiun', 'jabatan' => 'Kepala Prodi DIII Gizi', 'unit_kerja_id' => $gizi, 'aktif' => false]);

    $this->get(route('informasi.pegawai'))->assertOk()->assertSee('Ani Ketua')->assertSee('Budi Kaprodi')->assertDontSee('Aan Dosen')->assertDontSee('Sudah Pensiun');
    $this->get(route('informasi.pegawai', ['unit' => 'Jurusan Gizi']))->assertOk()->assertSeeInOrder(['Ani Ketua', 'Budi Kaprodi', 'Aan Dosen'])->assertSee('Dosen Lektor')->assertDontSee('(JFT)');
    $this->get(route('informasi.pegawai', ['cari' => 'kaprodi gizi']))->assertOk()->assertSee('Budi Kaprodi')->assertDontSee('Ani Ketua');
    $this->get(route('informasi.pegawai', ['cari' => '%%%']))->assertOk()->assertSee('0 pegawai cocok');
});

it('menemukan jabatan yang diketik dengan singkatan', function (string $cari, array $jabatan): void {
    foreach (['Wakil Direktur I', 'Wakil Direktur II', 'Wakil Direktur III', 'Kepala Prodi DIII Gizi', 'Kepala Prodi Sarjana Terapan Gizi dan Dietetika', 'Ketua Jurusan Teknologi Laboratorium Medis'] as $i => $isi) {
        Pegawai::create(['nip' => "90$i", 'nama' => 'Orang Contoh', 'jabatan' => $isi]);
    }
    Pegawai::create(['nip' => '907', 'nama' => 'I Made Contoh', 'jabatan' => 'Dosen Lektor']);

    expect(Pegawai::cari($cari)->whereLike('nip', '90%')->orderBy('nip')->pluck('jabatan')->all())->toBe($jabatan);
})->with([
    ['wadir', ['Wakil Direktur I', 'Wakil Direktur II', 'Wakil Direktur III']], ['wadir 1', ['Wakil Direktur I']], ['Wadir2', ['Wakil Direktur II']],
    ['wakil direktur iii', ['Wakil Direktur III']], ['kaprodi d3 gizi', ['Kepala Prodi DIII Gizi']], ['Kaprodi D-III Gizi', ['Kepala Prodi DIII Gizi']],
    ['kaprodi D-IV gizi', ['Kepala Prodi Sarjana Terapan Gizi dan Dietetika']], ['kajur TLM', ['Ketua Jurusan Teknologi Laboratorium Medis']],
    ['i made', ['Dosen Lektor']], ['%', []],
]);

it('menawarkan nama pegawai pada tujuan tamu tanpa data pribadinya', function (): void {
    $gizi = DB::table('unit_kerja')->where('kode', 'GZ')->value('id');
    Pegawai::create(['nip' => '199001012020011009', 'nama' => 'Zefanya Contoh', 'jabatan' => 'Dosen Lektor (JFT)', 'unit_kerja_id' => $gizi, 'no_wa' => '081299990000']);
    Pegawai::create(['nip' => '199001012020011010', 'nama' => 'Zefanya Pensiun', 'unit_kerja_id' => $gizi, 'aktif' => false]);
    auth()->logout();

    $this->getJson(route('saran.pegawai', ['q' => 'zefanya gizi']))->assertOk()->assertExactJson([['nama' => 'Zefanya Contoh', 'keterangan' => 'Dosen Lektor, Jurusan Gizi']]);
    $this->getJson(route('saran.pegawai', ['q' => 'ze']))->assertUnprocessable();
    $this->get(route('booking.form'))->assertOk()->assertSee('data-saran="'.route('saran.pegawai').'"', false)->assertDontSee('Zefanya');
});
