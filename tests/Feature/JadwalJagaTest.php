<?php

use App\Domain\Keamanan\JadwalJaga;
use App\Domain\Keamanan\Laporan;
use App\Domain\Master\PosJaga;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function (): void {
    $this->seed();
    $this->travelTo(CarbonImmutable::parse('2027-01-10 09:00', 'Asia/Makassar'));
    [$this->malalayang, $this->parigi] = PosJaga::where('aktif', true)->orderBy('id')->get()->all();
    $this->pola = fn (string $awal, int $hari = 31): string => str_pad($awal, $hari, '-');
    $this->versi = function (int $pos, string $bulan = '2027-01'): string {
        preg_match('/name="versi" value="([0-9a-f]{64})"/', $this->get(route('jaga.index', compact('pos', 'bulan')))->assertOk()->getContent(), $cocok);

        return $cocok[1];
    };
    $this->simpan = fn (int $pos, array $baris, string $bulan = '2027-01') => $this->post(route('jaga.simpan'), compact('pos', 'bulan', 'baris') + ['versi' => ($this->versi)($pos, $bulan)]);
    $this->actingAs(User::role('kepala_keamanan')->firstOrFail());
});

it('menyimpan jadwal dengan nama yang ditulis manual dan menampilkannya kepada security tanpa hak mengubah', function (): void {
    ($this->simpan)($this->malalayang->id, [['nama' => 'Budi Tular', 'pola' => ($this->pola)('PPSSMMLL')], ['nama' => 'Andi', 'pola' => ($this->pola)('LLPPSSMM')]])
        ->assertSessionHasNoErrors()->assertRedirect();
    expect(JadwalJaga::daftar($this->malalayang->id, '2027-01')->pluck('nama')->all())->toBe(['Budi Tular', 'Andi']);

    $this->actingAs(User::role('security')->firstOrFail());
    $this->get(route('jaga.index', ['pos' => $this->malalayang->id]))->assertOk()->assertSee('Budi Tular')->assertDontSee('Simpan jadwal');
    $this->post(route('jaga.simpan'))->assertForbidden();
    $this->post(route('jaga.impor'))->assertForbidden();
    $this->post(route('jaga.shift'))->assertForbidden();
    $this->actingAs(User::role('resepsionis')->firstOrFail())->get(route('jaga.index'))->assertForbidden();
});

it('menolak isian yang tidak sah dan mempertahankan jadwal yang tersimpan', function (array $baris, string $kolom): void {
    ($this->simpan)($this->malalayang->id, [['nama' => 'Budi', 'pola' => ($this->pola)('P')]])->assertSessionHasNoErrors();

    ($this->simpan)($this->malalayang->id, $baris)->assertSessionHasErrors($kolom);

    expect(JadwalJaga::sole()->nama)->toBe('Budi');
})->with([
    'kode tidak dikenal' => [[['nama' => 'Andi', 'pola' => str_repeat('X', 31)]], 'baris.0.pola'],
    'jumlah tanggal salah' => [[['nama' => 'Andi', 'pola' => str_repeat('P', 30)]], 'baris'],
    'nama kosong' => [[['nama' => '', 'pola' => str_repeat('P', 31)]], 'baris.0.nama'],
    'nama berulang' => [[['nama' => 'Andi', 'pola' => str_repeat('P', 31)], ['nama' => 'andi', 'pola' => str_repeat('S', 31)]], 'baris.0.nama'],
]);

it('menolak petugas yang berjaga di dua kampus pada tanggal yang sama', function (): void {
    ($this->simpan)($this->malalayang->id, [['nama' => 'Budi', 'pola' => ($this->pola)('PL')]])->assertSessionHasNoErrors();

    ($this->simpan)($this->parigi->id, [['nama' => 'BUDI', 'pola' => ($this->pola)('M')]])->assertSessionHasErrors('baris');
    ($this->simpan)($this->parigi->id, [['nama' => 'BUDI', 'pola' => ($this->pola)('LM')]])->assertSessionHasNoErrors();
});

it('tidak menimpa perubahan pengguna lain tanpa pemberitahuan', function (): void {
    $versi = ($this->versi)($this->malalayang->id);
    ($this->simpan)($this->malalayang->id, [['nama' => 'Budi', 'pola' => ($this->pola)('P')]])->assertSessionHasNoErrors();

    $this->post(route('jaga.simpan'), ['pos' => $this->malalayang->id, 'bulan' => '2027-01', 'versi' => $versi, 'baris' => [['nama' => 'Andi', 'pola' => ($this->pola)('S')]]])
        ->assertSessionHasErrors('versi');

    expect(JadwalJaga::sole()->nama)->toBe('Budi');
});

it('menawarkan nama petugas dari jadwal terakhir untuk bulan yang masih kosong', function (): void {
    ($this->simpan)($this->malalayang->id, [['nama' => 'Budi', 'pola' => ($this->pola)('P')]])->assertSessionHasNoErrors();

    $this->get(route('jaga.index', ['pos' => $this->malalayang->id, 'bulan' => '2027-03']))->assertOk()->assertSee('Nama petugas diambil dari Januari 2027')->assertSee('value="Budi"', false);
    expect(JadwalJaga::where('bulan', '2027-03')->exists())->toBeFalse();
});

it('menentukan petugas yang bertugas termasuk shift malam yang melewati pergantian bulan', function (string $waktu, array $nama): void {
    foreach (['2027-01' => str_repeat('-', 30).'M', '2027-02' => 'M'.str_repeat('-', 27)] as $bulan => $pola) {
        JadwalJaga::create(['pos_jaga_id' => $this->malalayang->id, 'bulan' => $bulan, 'nama' => 'Malam '.$bulan, 'pola' => $pola, 'urutan' => 0]);
    }
    JadwalJaga::create(['pos_jaga_id' => $this->malalayang->id, 'bulan' => '2027-02', 'nama' => 'Pagi', 'pola' => str_pad('P', 28, '-'), 'urutan' => 1]);

    expect(JadwalJaga::bertugas(CarbonImmutable::parse($waktu, 'Asia/Makassar'))->get($this->malalayang->id, collect())->all())->toBe($nama);
})->with([
    'dini hari tanggal 1' => ['2027-02-01 02:00', ['Malam 2027-01']],
    'tepat pergantian ke pagi' => ['2027-02-01 07:00', ['Pagi']],
    'siang tanpa petugas' => ['2027-02-01 16:00', []],
    'malam tanggal 1' => ['2027-02-01 23:30', ['Malam 2027-02']],
]);

it('mengikuti jam shift yang diubah dan menolak bila semua shift dimatikan', function (): void {
    JadwalJaga::create(['pos_jaga_id' => $this->malalayang->id, 'bulan' => '2027-01', 'nama' => 'Budi', 'pola' => ($this->pola)(str_repeat('P', 31)), 'urutan' => 0]);
    $jam = ['P' => ['aktif' => 1, 'mulai' => '07:00', 'selesai' => '19:00'], 'S' => ['aktif' => 0, 'mulai' => '15:00', 'selesai' => '23:00'], 'M' => ['aktif' => 1, 'mulai' => '19:00', 'selesai' => '07:00']];

    $this->post(route('jaga.shift'), ['shift' => $jam])->assertSessionHasNoErrors();
    expect(JadwalJaga::bertugas(CarbonImmutable::parse('2027-01-10 18:00', 'Asia/Makassar'))->get($this->malalayang->id)->all())->toBe(['Budi']);

    $this->post(route('jaga.shift'), ['shift' => array_map(fn (array $s): array => ['aktif' => 0] + $s, $jam)])->assertSessionHasErrors('shift');
});

it('membaca kembali format Excel yang diunduh lalu diisi', function (): void {
    ($this->simpan)($this->malalayang->id, [['nama' => '=Budi', 'pola' => ($this->pola)('PSM')]])->assertSessionHasNoErrors();
    $berkas = function (?Closure $ubah = null): UploadedFile {
        $jalur = tempnam(sys_get_temp_dir(), 'jaga');
        file_put_contents($jalur, $this->get(route('jaga.excel', ['pos' => $this->malalayang->id, 'bulan' => '2027-01']))->assertOk()->streamedContent());
        $buku = IOFactory::load($jalur, 0, ['Xlsx']);
        if ($ubah) {
            $ubah($buku->getActiveSheet());
            (new Xlsx($buku))->save($jalur);
        }

        return new UploadedFile($jalur, 'jadwal.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    };
    $tujuan = ['pos' => $this->malalayang->id, 'bulan' => '2027-01'];

    $this->post(route('jaga.impor'), $tujuan + ['file' => $berkas(fn ($lembar) => $lembar->setCellValue('B7', 'Andi')->setCellValue('C7', 'm')->setCellValue('AG7', 'L'))])
        ->assertSessionHasNoErrors()->assertSessionHasInput('baris', [
            ['nama' => '=Budi', 'pola' => ($this->pola)('PSM')], ['nama' => 'Andi', 'pola' => 'M'.str_repeat('-', 29).'L'],
        ]);
    expect(JadwalJaga::count())->toBe(1);
    $this->get(route('jaga.index', $tujuan))->assertOk()->assertSee('value="Andi"', false);

    $this->post(route('jaga.impor'), $tujuan + ['file' => $berkas(fn ($lembar) => $lembar->setCellValue('C6', 'Q'))])->assertSessionHasErrors('file');
    $this->post(route('jaga.impor'), ['bulan' => '2027-02'] + $tujuan + ['file' => $berkas()])->assertSessionHasErrors('file');
    $this->post(route('jaga.impor'), ['pos' => $this->parigi->id] + $tujuan + ['file' => $berkas()])->assertSessionHasErrors('file');
});

it('mencetak jadwal terisi dan formulir kosong sebagai PDF', function (): void {
    ($this->simpan)($this->malalayang->id, [['nama' => 'Budi', 'pola' => ($this->pola)('P')]])->assertSessionHasNoErrors();

    foreach ([$this->malalayang, $this->parigi] as $pos) {
        $this->get(route('jaga.pdf', ['pos' => $pos->id]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }
});

it('menerima laporan kejadian dengan nama petugas yang ditulis dan menawarkan petugas yang sedang berjaga', function (): void {
    $this->malalayang->update(['pin_hash' => Hash::make('4321')]);
    foreach (['Budi', 'Andi'] as $urutan => $nama) {
        JadwalJaga::create(['pos_jaga_id' => $this->malalayang->id, 'bulan' => '2027-01', 'nama' => $nama, 'pola' => str_repeat('P', 31), 'urutan' => $urutan]);
    }
    auth()->logout();
    $this->get('/lapor')->assertOk()->assertDontSee('Budi');
    $this->post(route('lapor.pin'), ['pos_jaga_id' => $this->malalayang->id, 'pin' => '4321'])->assertRedirect('/lapor');
    $this->get('/lapor')->assertOk()->assertSee('Budi')->assertSee('Andi');

    $data = ['kategori' => 'jaga_malam', 'tingkat' => 'ringan', 'ada_tamu' => '0', 'waktu_kejadian' => '2027-01-10T08:00', 'lokasi' => 'Gerbang', 'kronologi' => 'Aman'];
    $this->post(route('lapor.baru'), $data)->assertSessionHasErrors('nama_petugas');
    $this->post(route('lapor.baru'), $data + ['nama_petugas' => 'Petugas pengganti'])->assertSessionHasNoErrors();
    expect(Laporan::sole()->nama_petugas)->toBe('Petugas pengganti');
});
